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

class StripePaymentController extends Controller
{
    private function getCredentials(): array
    {
        $rows = ThemeSetting::where('group', 'integration.stripe')->get()->keyBy('key');

        return [
            'enabled' => ($rows->get('enabled')?->value ?? '0') === '1',
            'mode' => $rows->get('mode')?->value ?? 'test',
            'publishable_key' => OrderPaymentService::decryptSetting($rows->get('publishable_key')?->value),
            'secret_key' => OrderPaymentService::decryptSetting($rows->get('secret_key')?->value),
            'webhook_secret' => OrderPaymentService::decryptSetting($rows->get('webhook_secret')?->value),
        ];
    }

    public function initiate(Request $request)
    {
        $creds = $this->getCredentials();
        if (! $creds['enabled'] || empty($creds['secret_key'])) {
            return response()->json(['success' => false, 'message' => 'Stripe payment is currently unavailable.'], 422);
        }

        $request->strictValidate([
            'type' => 'nullable|string|in:order,gift_card',
            'template_id' => 'nullable|integer|exists:gift_card_templates,id',
            'order_uuid' => 'nullable|string|uuid|max:255|exists:orders,uuid',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_email' => 'nullable|email|max:255',
            'message' => 'nullable|string|max:500',
        ]);

        $currency = ThemeSetting::storeCurrency();
        $type = $request->input('type', 'order');

        if ($type === 'gift_card') {
            $template = GiftCardTemplate::findOrFail($request->template_id);
            if (! $template->is_active) {
                return response()->json(['success' => false, 'message' => 'This gift card is no longer available.'], 422);
            }

            $unitAmount = ThemeSetting::toMinorUnits((float) $template->amount, $currency['code']);
            $itemName = "Gift Card – {$currency['symbol']}{$template->amount}";
            $successUrl = url("/gift-cards?gateway=stripe&session_id={CHECKOUT_SESSION_ID}&template_id={$template->id}");
            $cancelUrl = url('/gift-cards?payment=cancelled');
            $customerEmail = $request->user()?->email;
            $metadata = [
                'type' => 'gift_card',
                'template_id' => (string) $template->id,
                'user_id' => (string) ($request->user()?->id ?? ''),
                'recipient_name' => (string) ($request->recipient_name ?? ''),
                'recipient_email' => (string) ($request->recipient_email ?? ''),
                'message' => (string) ($request->message ?? ''),
            ];
        } else {
            $order = Order::where('uuid', $request->order_uuid)->firstOrFail();
            $payableAmount = ($order->payment_method === 'COD' && $order->upfront_amount > 0)
                ? (float) $order->upfront_amount
                : (float) $order->total_amount;

            $unitAmount = ThemeSetting::toMinorUnits($payableAmount, $currency['code']);
            $itemName = "Order #{$order->order_number}";
            $successUrl = url("/checkout/thank-you/{$order->uuid}?gateway=stripe&session_id={CHECKOUT_SESSION_ID}");
            $cancelUrl = url("/checkout?payment=cancelled&order_id={$order->uuid}");
            $customerEmail = $order->shippingAddress?->email ?? $order->user?->email;
            $metadata = [
                'type' => 'order',
                'order_uuid' => $order->uuid,
                'order_number' => $order->order_number,
            ];
        }

        $payload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'line_items[0][price_data][currency]' => strtolower($currency['code']),
            'line_items[0][price_data][unit_amount]' => $unitAmount,
            'line_items[0][price_data][product_data][name]' => $itemName,
            'line_items[0][quantity]' => 1,
        ];

        if ($customerEmail) {
            $payload['customer_email'] = $customerEmail;
        }
        foreach ($metadata as $k => $v) {
            $payload["metadata[{$k}]"] = $v;
        }

        $response = Http::withBasicAuth($creds['secret_key'], '')
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        if (! $response->successful()) {
            Log::error('Stripe session creation failed', ['body' => $response->body()]);
            $errorMsg = $response->json('error.message') ?? 'Failed to initiate Stripe checkout.';

            return response()->json(['success' => false, 'message' => $errorMsg], 422);
        }

        $session = $response->json();

        return response()->json([
            'success' => true,
            'session_id' => $session['id'],
            'checkout_url' => $session['url'],
        ]);
    }

    public function verify(Request $request, OrderPaymentService $orderPaymentService)
    {
        $request->strictValidate([
            'session_id' => 'required|string|max:255',
        ]);

        $creds = $this->getCredentials();
        if (empty($creds['secret_key'])) {
            return response()->json(['success' => false, 'message' => 'Stripe is not configured.'], 422);
        }

        $response = Http::withBasicAuth($creds['secret_key'], '')
            ->get('https://api.stripe.com/v1/checkout/sessions/'.urlencode($request->session_id));

        if (! $response->successful()) {
            return response()->json(['success' => false, 'message' => 'Unable to verify Stripe session.'], 400);
        }

        $session = $response->json();
        if (($session['payment_status'] ?? '') !== 'paid') {
            return response()->json(['success' => false, 'message' => 'Payment has not been completed.'], 400);
        }

        $metadata = $session['metadata'] ?? [];
        $transactionId = (string) ($session['payment_intent'] ?? $session['id']);

        if (($metadata['type'] ?? 'order') === 'gift_card') {
            $templateId = (int) ($metadata['template_id'] ?? 0);
            $tokenUserId = ! empty($metadata['user_id']) ? (int) $metadata['user_id'] : $request->user()?->id;
            $activationToken = $orderPaymentService->issueGiftCardActivationToken($tokenUserId, $templateId, $transactionId);

            return response()->json([
                'success' => true,
                'type' => 'gift_card',
                'payment_id' => $transactionId,
                'template_id' => $templateId,
                'activation_token' => $activationToken,
                'recipient_name' => $metadata['recipient_name'] ?? '',
                'recipient_email' => $metadata['recipient_email'] ?? '',
                'message' => $metadata['message'] ?? '',
            ]);
        }

        $orderUuid = $metadata['order_uuid'] ?? null;
        if (! $orderUuid) {
            return response()->json(['success' => false, 'message' => 'Order reference missing in Stripe session.'], 400);
        }

        $order = Order::where('uuid', $orderUuid)->firstOrFail();
        $orderPaymentService->markOrderPaid($order, 'Stripe', $transactionId);

        return response()->json([
            'success' => true,
            'type' => 'order',
            'order_uuid' => $order->uuid,
            'message' => 'Payment verified successfully.',
        ]);
    }

    public function handleWebhook(Request $request, OrderPaymentService $orderPaymentService)
    {
        $creds = $this->getCredentials();
        $payload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        if (app()->isProduction() && empty($creds['webhook_secret'])) {
            Log::warning('Stripe webhook rejected: webhook_secret not configured in production.');

            return response()->json(['error' => 'Webhook secret not configured'], 400);
        }

        if (! empty($creds['webhook_secret']) && ! $this->verifyStripeSignature($payload, $sigHeader, $creds['webhook_secret'])) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        if (($event['type'] ?? '') === 'checkout.session.completed') {
            $session = $event['data']['object'] ?? [];
            if (($session['payment_status'] ?? '') === 'paid') {
                $metadata = $session['metadata'] ?? [];
                if (($metadata['type'] ?? 'order') === 'order' && ! empty($metadata['order_uuid'])) {
                    $order = Order::where('uuid', $metadata['order_uuid'])->first();
                    if ($order) {
                        $transactionId = (string) ($session['payment_intent'] ?? $session['id']);
                        $orderPaymentService->markOrderPaid($order, 'Stripe', $transactionId);
                    }
                }
            }
        }

        return response()->json(['received' => true]);
    }

    private function verifyStripeSignature(string $payload, string $sigHeader, string $secret): bool
    {
        $parts = [];
        foreach (explode(',', $sigHeader) as $item) {
            $kv = explode('=', trim($item), 2);
            if (count($kv) === 2) {
                $parts[$kv[0]][] = $kv[1];
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];
        if (! $timestamp || empty($signatures)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
