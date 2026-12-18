<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GiftCardTemplate;
use App\Models\Order;
use App\Models\ThemeSetting;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayPalPaymentController extends Controller
{
    private function getCredentials(): array
    {
        $rows = ThemeSetting::where('group', 'integration.paypal')->get()->keyBy('key');
        $mode = $rows->get('mode')?->value ?? 'sandbox';

        return [
            'enabled' => ($rows->get('enabled')?->value ?? '0') === '1',
            'mode' => $mode,
            'base_url' => $mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com',
            'client_id' => OrderPaymentService::decryptSetting($rows->get('client_id')?->value),
            'client_secret' => OrderPaymentService::decryptSetting($rows->get('client_secret')?->value),
            'webhook_id' => OrderPaymentService::decryptSetting($rows->get('webhook_id')?->value),
        ];
    }

    private function getAccessToken(array $creds): ?string
    {
        $response = Http::withBasicAuth($creds['client_id'], $creds['client_secret'])
            ->asForm()
            ->post("{$creds['base_url']}/v1/oauth2/token", [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful()) {
            Log::error('PayPal OAuth failed', ['body' => $response->body()]);

            return null;
        }

        return $response->json('access_token');
    }

    public function initiate(Request $request)
    {
        $creds = $this->getCredentials();
        if (! $creds['enabled'] || empty($creds['client_id']) || empty($creds['client_secret'])) {
            return response()->json(['success' => false, 'message' => 'PayPal payment is currently unavailable.'], 422);
        }

        $request->strictValidate([
            'type' => 'nullable|string|in:order,gift_card',
            'template_id' => 'nullable|integer|exists:gift_card_templates,id',
            'order_uuid' => 'nullable|string|uuid|max:255|exists:orders,uuid',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_email' => 'nullable|email|max:255',
            'message' => 'nullable|string|max:500',
        ]);

        $token = $this->getAccessToken($creds);
        if (! $token) {
            return response()->json(['success' => false, 'message' => 'Unable to authenticate with PayPal.'], 502);
        }

        $currency = ThemeSetting::storeCurrency();
        $storeName = ThemeSetting::where('key', 'store_name')->first()?->value ?? config('app.name', 'Store');
        $type = $request->input('type', 'order');

        if ($type === 'gift_card') {
            $template = GiftCardTemplate::findOrFail($request->template_id);
            if (! $template->is_active) {
                return response()->json(['success' => false, 'message' => 'This gift card is no longer available.'], 422);
            }

            $amount = ThemeSetting::formatGatewayDecimal((float) $template->amount, $currency['code']);
            $referenceId = 'gc-'.$template->id;
            $description = "Gift Card – {$currency['symbol']}{$template->amount}";
            $customId = json_encode([
                'type' => 'gift_card',
                'template_id' => $template->id,
                'recipient_name' => (string) ($request->recipient_name ?? ''),
                'recipient_email' => (string) ($request->recipient_email ?? ''),
                'message' => (string) ($request->message ?? ''),
            ]);
            $returnUrl = url("/gift-cards?gateway=paypal&template_id={$template->id}");
            $cancelUrl = url('/gift-cards?payment=cancelled');
        } else {
            $order = Order::where('uuid', $request->order_uuid)->firstOrFail();
            $payableAmount = ($order->payment_method === 'COD' && $order->upfront_amount > 0)
                ? (float) $order->upfront_amount
                : (float) $order->total_amount;

            $amount = ThemeSetting::formatGatewayDecimal($payableAmount, $currency['code']);
            $referenceId = $order->order_number;
            $description = "Order #{$order->order_number}";
            $customId = json_encode([
                'type' => 'order',
                'order_uuid' => $order->uuid,
            ]);
            $returnUrl = url("/checkout/thank-you/{$order->uuid}?gateway=paypal");
            $cancelUrl = url("/checkout?payment=cancelled&order_id={$order->uuid}");
        }

        $response = Http::withToken($token)
            ->post("{$creds['base_url']}/v2/checkout/orders", [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $referenceId,
                    'custom_id' => $customId,
                    'description' => $description,
                    'amount' => [
                        'currency_code' => $currency['code'],
                        'value' => $amount,
                    ],
                ]],
                'application_context' => [
                    'brand_name' => $storeName,
                    'user_action' => 'PAY_NOW',
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                ],
            ]);

        if (! $response->successful()) {
            Log::error('PayPal order creation failed', ['body' => $response->body()]);
            $errorMsg = $response->json('details.0.description') ?? $response->json('message') ?? 'Failed to initiate PayPal checkout.';

            return response()->json(['success' => false, 'message' => $errorMsg], 422);
        }

        $data = $response->json();
        $approveUrl = collect($data['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;

        return response()->json([
            'success' => true,
            'paypal_order_id' => $data['id'],
            'approve_url' => $approveUrl,
        ]);
    }

    public function capture(Request $request, OrderPaymentService $orderPaymentService)
    {
        $request->strictValidate([
            'paypal_order_id' => 'required|string|max:255',
        ]);

        $creds = $this->getCredentials();
        if (empty($creds['client_id']) || empty($creds['client_secret'])) {
            return response()->json(['success' => false, 'message' => 'PayPal is not configured.'], 422);
        }

        $token = $this->getAccessToken($creds);
        if (! $token) {
            return response()->json(['success' => false, 'message' => 'Unable to authenticate with PayPal.'], 502);
        }

        $response = Http::withToken($token)
            ->withBody('{}', 'application/json')
            ->post("{$creds['base_url']}/v2/checkout/orders/".urlencode($request->paypal_order_id).'/capture');

        if (! $response->successful()) {
            // If already captured, fetch order details to verify idempotently
            $statusCheck = Http::withToken($token)
                ->get("{$creds['base_url']}/v2/checkout/orders/".urlencode($request->paypal_order_id));

            if (! $statusCheck->successful() || $statusCheck->json('status') !== 'COMPLETED') {
                Log::error('PayPal capture failed', ['body' => $response->body()]);

                return response()->json(['success' => false, 'message' => 'PayPal payment capture failed.'], 400);
            }

            $data = $statusCheck->json();
        } else {
            $data = $response->json();
        }

        if (($data['status'] ?? '') !== 'COMPLETED') {
            return response()->json(['success' => false, 'message' => 'PayPal payment not completed.'], 400);
        }

        $unit = $data['purchase_units'][0] ?? [];
        $captureId = (string) ($unit['payments']['captures'][0]['id'] ?? $data['id']);
        $custom = json_decode((string) ($unit['custom_id'] ?? '{}'), true) ?: [];

        if (($custom['type'] ?? 'order') === 'gift_card') {
            $templateId = (int) ($custom['template_id'] ?? 0);
            $activationToken = $orderPaymentService->issueGiftCardActivationToken($request->user()?->id, $templateId, $captureId);

            return response()->json([
                'success' => true,
                'type' => 'gift_card',
                'payment_id' => $captureId,
                'template_id' => $templateId,
                'activation_token' => $activationToken,
                'recipient_name' => $custom['recipient_name'] ?? '',
                'recipient_email' => $custom['recipient_email'] ?? '',
                'message' => $custom['message'] ?? '',
            ]);
        }

        $orderUuid = $custom['order_uuid'] ?? null;
        if (! $orderUuid) {
            return response()->json(['success' => false, 'message' => 'Order reference missing in PayPal transaction.'], 400);
        }

        $order = Order::where('uuid', $orderUuid)->firstOrFail();
        $orderPaymentService->markOrderPaid($order, 'PayPal', $captureId);

        return response()->json([
            'success' => true,
            'type' => 'order',
            'order_uuid' => $order->uuid,
            'message' => 'Payment captured successfully.',
        ]);
    }

    public function handleWebhook(Request $request, OrderPaymentService $orderPaymentService)
    {
        $creds = $this->getCredentials();
        $payload = $request->json()->all();

        if (app()->isProduction() && empty($creds['webhook_id'])) {
            Log::warning('PayPal webhook rejected: webhook_id not configured in production.');

            return response()->json(['error' => 'Webhook ID not configured'], 400);
        }

        if (! empty($creds['webhook_id']) && ! empty($creds['client_id']) && ! empty($creds['client_secret'])) {
            $token = $this->getAccessToken($creds);
            if ($token) {
                $verify = Http::withToken($token)->post("{$creds['base_url']}/v1/notifications/verify-webhook-signature", [
                    'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
                    'cert_url' => $request->header('PAYPAL-CERT-URL'),
                    'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
                    'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
                    'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
                    'webhook_id' => $creds['webhook_id'],
                    'webhook_event' => $payload,
                ]);

                if ($verify->json('verification_status') !== 'SUCCESS') {
                    return response()->json(['error' => 'Invalid PayPal webhook signature'], 400);
                }
            }
        }

        if (($payload['event_type'] ?? '') === 'PAYMENT.CAPTURE.COMPLETED') {
            $resource = $payload['resource'] ?? [];
            $custom = json_decode((string) ($resource['custom_id'] ?? '{}'), true) ?: [];
            if (($custom['type'] ?? 'order') === 'order' && ! empty($custom['order_uuid'])) {
                $order = Order::where('uuid', $custom['order_uuid'])->first();
                if ($order) {
                    $orderPaymentService->markOrderPaid($order, 'PayPal', (string) ($resource['id'] ?? ''));
                }
            }
        }

        return response()->json(['received' => true]);
    }
}
