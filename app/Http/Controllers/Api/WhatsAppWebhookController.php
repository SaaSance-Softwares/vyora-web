<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ThemeSetting;
use App\Services\OrderPaymentService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppWebhookController extends Controller
{
    /**
     * Handle Meta's Webhook Verification Challenge
     */
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $savedTokenStr = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_webhook_verify_token')->value('value');
        $savedToken = OrderPaymentService::decryptSetting($savedTokenStr);

        if ($mode && $token) {
            if ($mode === 'subscribe' && $savedToken !== '' && hash_equals($savedToken, (string) $token)) {
                return response($challenge, 200);
            }

            return response('Forbidden', 403);
        }

        return response('Bad Request', 400);
    }

    /**
     * Handle Incoming Messages and Events
     */
    public function handle(Request $request)
    {
        $appSecretRow = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_app_secret')->value('value');
        $appSecret = OrderPaymentService::decryptSetting($appSecretRow);

        if ($appSecret === '') {
            \Illuminate\Support\Facades\Log::warning('WhatsApp Webhook rejected: whatsapp_app_secret is not configured.');

            return response('Forbidden', 403);
        }

        $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
        if ($signatureHeader === '' || ! hash_equals($expected, $signatureHeader)) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp Webhook rejected: invalid X-Hub-Signature-256.');

            return response('Forbidden', 403);
        }

        $payload = $request->all();
        \Illuminate\Support\Facades\Log::info('WhatsApp Webhook Payload:', $payload);

        try {
            if (isset($payload['object']) && $payload['object'] === 'whatsapp_business_account') {

                foreach (($payload['entry'] ?? []) as $entry) {
                    foreach (($entry['changes'] ?? []) as $change) {
                        if (! isset($change['value']['messaging_product']) || strtolower($change['value']['messaging_product']) === 'whatsapp') {

                            // Check if it's an incoming message
                            if (isset($change['value']['messages'])) {
                                $messages = $change['value']['messages'];
                                $contacts = $change['value']['contacts'] ?? [];

                                $customerName = 'Unknown';
                                if (is_array($contacts) && count($contacts) > 0) {
                                    $customerName = $contacts[0]['profile']['name'] ?? 'Unknown';
                                }

                                foreach ($messages as $message) {
                                    $customerPhone = $message['from'];
                                    app(WhatsAppService::class)->processIncomingMessage($message, $customerPhone, $customerName);

                                    // DPDP Opt-Out Handling: if user replies STOP or UNSUBSCRIBE, revoke WhatsApp marketing consent
                                    $incomingText = strtoupper(trim($message['text']['body'] ?? $message['button']['text'] ?? ''));
                                    if (in_array($incomingText, ['STOP', 'UNSUBSCRIBE', 'STOP PROMOTIONS', 'OPTOUT', 'OPT OUT'], true)) {
                                        $digits = preg_replace('/[^0-9]/', '', $customerPhone);
                                        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
                                        if ($last10) {
                                            $users = \App\Models\User::where('phone', 'like', "%{$last10}")->get();
                                            foreach ($users as $u) {
                                                $prefs = is_array($u->marketing_preferences) ? $u->marketing_preferences : [];
                                                $prefs['whatsapp'] = false;
                                                $prefs['whatsapp_revoked_at'] = now()->toIso8601String();
                                                $u->marketing_preferences = $prefs;
                                                $u->save();
                                            }
                                        }
                                    }
                                }
                            }

                            // Check if it's a message delivery/read status update
                            if (isset($change['value']['statuses']) && is_array($change['value']['statuses'])) {
                                foreach ($change['value']['statuses'] as $statusObj) {
                                    $wamid = $statusObj['id'] ?? null;
                                    $statusVal = strtolower($statusObj['status'] ?? ''); // sent, delivered, read, failed
                                    if (! $wamid || ! $statusVal) {
                                        continue;
                                    }

                                    if ($statusVal === 'failed') {
                                        \Illuminate\Support\Facades\Log::warning('WhatsApp Delivery Failed', [
                                            'wamid' => $wamid,
                                            'recipient' => $statusObj['recipient_id'] ?? null,
                                            'errors' => $statusObj['errors'] ?? [],
                                        ]);
                                    }

                                    // 1. Update WhatsappMessage status in chat log
                                    \App\Models\WhatsappMessage::where('message_id', $wamid)->update([
                                        'status' => $statusVal,
                                    ]);

                                    // 2. Update Campaign Recipient status & counters (prevent out-of-order downgrades)
                                    $recipient = \App\Models\WhatsappCampaignRecipient::where('meta_message_id', $wamid)->first();
                                    if ($recipient) {
                                        $rank = [
                                            'pending' => 0,
                                            'sending' => 1,
                                            'sent' => 2,
                                            'delivered' => 3,
                                            'read' => 4,
                                        ];
                                        $currentRank = $rank[$recipient->status] ?? 0;
                                        $incomingRank = $rank[$statusVal] ?? null;

                                        $updates = [];
                                        if ($statusVal === 'failed') {
                                            if ($currentRank < 3) {
                                                $updates['status'] = 'failed';
                                            }
                                            $errObj = $statusObj['errors'][0] ?? [];
                                            $errTitle = $errObj['title'] ?? ($errObj['message'] ?? 'Delivery failed');
                                            $errDetails = $errObj['error_data']['details'] ?? '';
                                            $errCode = $errObj['code'] ?? '';
                                            $msg = trim(($errCode ? "(#{$errCode}) " : '') . $errTitle . ($errDetails ? " — {$errDetails}" : ''));
                                            $updates['error_message'] = $msg;
                                        } elseif ($incomingRank !== null && $incomingRank >= $currentRank) {
                                            $updates['status'] = $statusVal;
                                            if ($statusVal === 'sent' && ! $recipient->sent_at) {
                                                $updates['sent_at'] = now();
                                            } elseif ($statusVal === 'delivered' && ! $recipient->delivered_at) {
                                                $updates['delivered_at'] = now();
                                            } elseif ($statusVal === 'read') {
                                                if (! $recipient->delivered_at) {
                                                    $updates['delivered_at'] = now();
                                                }
                                                if (! $recipient->read_at) {
                                                    $updates['read_at'] = now();
                                                }
                                            }
                                        }

                                        if (! empty($updates)) {
                                            $recipient->update($updates);
                                            if ($recipient->campaign) {
                                                $recipient->campaign->refreshCounters();
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                return response('EVENT_RECEIVED', 200);
            }

            return response('Not Found', 404);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp Webhook Processing Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            // Still return 200 so Meta doesn't disable the webhook
            return response('EVENT_RECEIVED', 200);
        }
    }
}
