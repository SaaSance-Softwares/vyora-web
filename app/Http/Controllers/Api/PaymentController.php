<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GiftCardTemplate;
use App\Models\Order;
use App\Models\ThemeSetting;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    /**
     * Build a Razorpay API client using credentials stored in the DB.
     * Falls back to .env values so existing setups keep working.
     */
    private function razorpay(): Api
    {
        $rows = ThemeSetting::where('group', 'integration.razorpay')->get()->keyBy('key');
        $keyId = $this->decrypt($rows->get('key_id')?->value) ?: config('services.razorpay.key');
        $keySecret = $this->decrypt($rows->get('key_secret')?->value) ?: config('services.razorpay.secret');

        return new Api($keyId, $keySecret);
    }

    private function razorpayKeyId(): string
    {
        $row = ThemeSetting::where('group', 'integration.razorpay')->where('key', 'key_id')->first();

        return $this->decrypt($row?->value) ?: config('services.razorpay.key', '');
    }

    private function decrypt(?string $val): string
    {
        if (! $val) {
            return '';
        }
        try {
            return Crypt::decryptString($val);
        } catch (\Exception) {
            return $val;
        }
    }

    public function initiate(Request $request)
    {
        $rows = ThemeSetting::where('group', 'integration.razorpay')->get()->keyBy('key');
        $isEnabled = ($rows->get('enabled')?->value ?? '0') === '1';

        if (! $isEnabled) {
            return response()->json(['success' => false, 'message' => 'Razorpay payment is currently disabled.'], 422);
        }

        $request->strictValidate([
            'type' => 'nullable|string|in:order,gift_card',
            'template_id' => 'nullable|integer|exists:gift_card_templates,id',
            'order_uuid' => 'nullable|string|uuid|max:255|exists:orders,uuid',
        ]);

        $storeName = ThemeSetting::where('key', 'store_name')->first()?->value ?? config('app.name', 'Store');
        $currency = ThemeSetting::storeCurrency();
        $type = $request->input('type', 'order');

        // ── Gift Card Purchase ─────────────────────────────────────────────
        if ($type === 'gift_card') {
            $template = GiftCardTemplate::find($request->template_id);

            if (! $template->is_active) {
                return response()->json(['success' => false, 'message' => 'This gift card is no longer available.'], 422);
            }

            $razorpayOrder = $this->razorpay()->order->create([
                'receipt' => 'gc-'.Str::random(8),
                'amount' => ThemeSetting::toMinorUnits((float) $template->amount, $currency['code']),
                'currency' => $currency['code'],
                'payment_capture' => 1,
            ]);

            return response()->json([
                'order_id' => $razorpayOrder['id'],
                'amount' => $razorpayOrder['amount'],
                'key' => $this->razorpayKeyId(),
                'name' => $storeName,
                'description' => "Gift Card – {$currency['symbol']}{$template->amount}",
            ]);
        }

        // ── Regular Order Payment ──────────────────────────────────────────
        $order = Order::where('uuid', $request->order_uuid)->firstOrFail();

        $payableAmount = $order->total_amount;
        if ($order->payment_method === 'COD' && $order->upfront_amount > 0) {
            $payableAmount = $order->upfront_amount;
        }

        $razorpayOrder = $this->razorpay()->order->create([
            'receipt' => $order->order_number,
            'amount' => ThemeSetting::toMinorUnits((float) $payableAmount, $currency['code']),
            'currency' => $currency['code'],
            'payment_capture' => 1,
        ]);

        return response()->json([
            'order_id' => $razorpayOrder['id'],
            'amount' => $razorpayOrder['amount'],
            'key' => $this->razorpayKeyId(),
            'name' => $storeName,
            'description' => 'Order #'.$order->order_number,
            'prefill' => [
                'name' => $order->shippingAddress?->name,
                'email' => $order->shippingAddress?->email,
                'contact' => $order->shippingAddress?->phone,
            ],
        ]);
    }

    public function verify(Request $request, OrderPaymentService $orderPaymentService)
    {
        $type = $request->input('type', 'order');

        $request->strictValidate([
            'type' => 'nullable|string|in:order,gift_card',
            'template_id' => 'nullable|integer|exists:gift_card_templates,id',
            'order_uuid' => 'nullable|string|uuid|max:255|exists:orders,uuid',
            'razorpay_payment_id' => 'required|string|max:255',
            'razorpay_order_id' => 'required|string|max:255',
            'razorpay_signature' => 'required|string|max:255',
        ]);

        $order = $request->order_uuid ? Order::where('uuid', $request->order_uuid)->first() : null;

        $attributes = [
            'razorpay_order_id' => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature' => $request->razorpay_signature,
        ];

        try {
            $this->razorpay()->utility->verifyPaymentSignature($attributes);
        } catch (\Exception $e) {
            if ($order) {
                $orderPaymentService->markOrderFailed($order);
            }
            return response()->json(['success' => false, 'message' => 'Payment verification failed: '.$e->getMessage()], 400);
        }

        // ── Gift Card: signature verified — issue single-use activation token ──
        if ($type === 'gift_card') {
            $activationToken = $orderPaymentService->issueGiftCardActivationToken(
                $request->user()?->id,
                (int) $request->template_id,
                (string) $request->razorpay_payment_id
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment verified.',
                'activation_token' => $activationToken,
            ]);
        }

        // ── Regular Order ──────────────────────────────────────────────────
        $order = $order ?? Order::where('uuid', $request->order_uuid)->firstOrFail();
        $orderPaymentService->markOrderPaid($order, 'Razorpay', $request->razorpay_payment_id);

        return response()->json(['success' => true, 'message' => 'Payment verified successfully.']);
    }

    public function failed(Request $request, OrderPaymentService $orderPaymentService)
    {
        $order = Order::where('uuid', $request->order_uuid)->first();
        if ($order) {
            $orderPaymentService->markOrderFailed($order);
        }
        return response()->json(['success' => true]);
    }

    public function initiateRmaPayment(Request $request, \App\Models\ReturnRequest $rma)
    {
        if ($rma->fee_deducted <= 0) {
            return response()->json(['success' => false, 'message' => 'No fee required.'], 400);
        }

        try {
            $currency = ThemeSetting::storeCurrency();
            $razorpayOrder = $this->razorpay()->order->create([
                'receipt' => 'rma_' . $rma->id,
                'amount' => ThemeSetting::toMinorUnits((float) $rma->fee_deducted, $currency['code']),
                'currency' => $currency['code']
            ]);

            return response()->json([
                'success' => true,
                'key' => $this->razorpayKeyId(),
                'amount' => $razorpayOrder['amount'],
                'order_id' => $razorpayOrder['id'],
                'name' => config('app.name'),
                'description' => 'Return/Exchange Fee'
            ]);
        } catch (\Exception $e) {
            \Log::error('Razorpay RMA Initiate Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Payment initiation failed.'], 500);
        }
    }

    public function verifyRmaPayment(Request $request, \App\Models\ReturnRequest $rma)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string|max:255',
            'razorpay_order_id' => 'required|string|max:255',
            'razorpay_signature' => 'required|string|max:255',
        ]);

        try {
            $attributes = [
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature,
            ];

            $this->razorpay()->utility->verifyPaymentSignature($attributes);

            $rma->update([
                'payment_status' => 'paid',
                'payment_id' => $request->razorpay_payment_id
            ]);

            return response()->json(['success' => true, 'message' => 'Payment verified successfully.']);
        } catch (\Exception $e) {
            \Log::error('Razorpay RMA Verification Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Payment verification failed.'], 400);
        }
    }
}
