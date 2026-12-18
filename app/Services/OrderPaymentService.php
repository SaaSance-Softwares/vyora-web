<?php

namespace App\Services;

use App\Mail\DynamicOrderStatusEmail;
use App\Mail\OrderStatusEmail;
use App\Models\Cart;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\SmsTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrderPaymentService
{
    /**
     * Decrypt a ThemeSetting value, returning plain text if not encrypted.
     */
    public static function decryptSetting(?string $val): string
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

    /**
     * Idempotently mark an order as paid (or partially paid for COD upfront) and dispatch notifications.
     *
     * Returns true if the order transitioned from unpaid to paid/partially_paid, false if already processed.
     */
    public function markOrderPaid(Order $order, string $gatewayLabel, string $transactionId): bool
    {
        $isCodUpfront = $order->payment_method === 'COD' && $order->upfront_amount > 0;

        if ($isCodUpfront && $order->payment_status === 'partially_paid') {
            return false;
        }
        if (! $isCodUpfront && $order->payment_status === 'paid') {
            return false;
        }

        if ($isCodUpfront) {
            $order->update([
                'payment_status' => 'partially_paid',
                'status' => 'processing',
                'amount_paid' => $order->upfront_amount,
                'balance_due' => max(0, $order->total_amount - $order->upfront_amount),
                'transaction_id' => $transactionId,
            ]);
        } else {
            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
                'amount_paid' => $order->total_amount,
                'balance_due' => 0,
                'transaction_id' => $transactionId,
                'payment_method' => $gatewayLabel,
            ]);
        }

        $this->dispatchOrderConfirmedNotifications($order);
        $this->completeOrderCart($order);

        return true;
    }

    /**
     * Mark a pending order as failed/cancelled and restore reserved SKU stock idempotently.
     */
    public function markOrderFailed(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::with('items')->where('id', $order->id)->lockForUpdate()->first();
            if (! $lockedOrder || $lockedOrder->payment_status !== 'pending') {
                return;
            }

            foreach ($lockedOrder->items as $item) {
                if ($item->sku_id && $item->quantity > 0) {
                    \App\Models\Sku::where('id', $item->sku_id)->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->update([
                'payment_status' => 'failed',
                'status' => 'cancelled',
            ]);
        });
    }

    /**
     * Issue a single-use, short-lived activation token after a gift card payment is verified.
     */
    public function issueGiftCardActivationToken(?int $userId, int $templateId, string $paymentId): string
    {
        $token = Str::random(48);
        Cache::put("gc_activation:{$token}", [
            'user_id' => $userId,
            'template_id' => $templateId,
            'payment_id' => $paymentId,
        ], now()->addMinutes(15));

        return $token;
    }

    /**
     * Consume a single-use gift card activation token and verify user + template ownership.
     */
    public function consumeGiftCardActivationToken(string $token, int $userId, int $templateId): ?array
    {
        $payload = Cache::pull("gc_activation:{$token}");
        if (! is_array($payload)) {
            return null;
        }

        if ((int) ($payload['template_id'] ?? 0) !== $templateId) {
            return null;
        }

        if (! empty($payload['user_id']) && (int) $payload['user_id'] !== $userId) {
            return null;
        }

        return $payload;
    }

    private function dispatchOrderConfirmedNotifications(Order $order): void
    {
        try {
            $smsTemplate = SmsTemplate::where('name', 'Order Placed')->first();
            if ($smsTemplate) {
                app(TwilioSmsService::class)->sendDynamicSms($order, $smsTemplate);
            } else {
                app(TwilioSmsService::class)->sendEventSms('confirmed', $order);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send Twilio SMS confirmed event: '.$e->getMessage());
        }

        try {
            app(WhatsAppService::class)->sendEventWhatsApp('confirmed', $order);
        } catch (\Exception $e) {
            Log::error('Failed to send WhatsApp confirmed event: '.$e->getMessage());
        }

        try {
            if ($order->user) {
                app(PushNotificationService::class)->sendToUser(
                    $order->user,
                    'Order Confirmed 🎉',
                    "Your order #{$order->order_number} has been placed successfully.",
                    ['type' => 'order', 'id' => $order->id]
                );
            }

            $admins = User::where('role', 'administrator')->get();
            foreach ($admins as $admin) {
                app(PushNotificationService::class)->sendToUser(
                    $admin,
                    'New Prepaid Order Received! 💰',
                    "A new prepaid order #{$order->order_number} has been placed.",
                    ['type' => 'admin_order', 'id' => $order->id]
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send push notification: '.$e->getMessage());
        }

        try {
            $email = $order->user?->email ?? $order->shippingAddress?->email;
            if ($email) {
                $emailTemplate = EmailTemplate::where('name', 'Order Placed')->first();
                if ($emailTemplate) {
                    Mail::to($email)->send(new DynamicOrderStatusEmail($order, $emailTemplate));
                } else {
                    Mail::to($email)->send(new OrderStatusEmail($order, 'confirmed'));
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to send Order Confirmed Email: '.$e->getMessage());
        }
    }

    private function completeOrderCart(Order $order): void
    {
        try {
            if ($order->user_id) {
                Cart::where('user_id', $order->user_id)
                    ->whereIn('status', ['active', 'abandoned'])
                    ->update(['status' => 'completed', 'abandoned_email_sent_at' => null]);
            } else {
                $guestEmail = $order->shippingAddress?->email;
                if ($guestEmail) {
                    Cart::where('guest_email', $guestEmail)
                        ->whereIn('status', ['active', 'abandoned'])
                        ->update(['status' => 'completed', 'abandoned_email_sent_at' => null]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to clear cart after successful payment: '.$e->getMessage());
        }
    }
}
