<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ThemeSetting;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handleQikink(Request $request)
    {
        $tokenRow = ThemeSetting::where('group', 'integration.qikink')
            ->where('key', 'qikink_webhook_token')->first();
        $expectedToken = OrderPaymentService::decryptSetting($tokenRow?->value);

        if (app()->isProduction() && $expectedToken === '') {
            Log::warning('Qikink Webhook rejected: qikink_webhook_token not configured in production.');

            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if ($expectedToken !== '') {
            $provided = (string) ($request->header('x-qikink-token') ?? $request->header('x-api-key') ?? $request->query('token', ''));
            if ($provided === '' || ! hash_equals($expectedToken, $provided)) {
                Log::warning('Qikink Webhook rejected: Invalid webhook token');

                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        Log::info('Qikink Webhook Received:', $request->all());

        $orderNumber = $request->input('order_number') ?? $request->input('order_id');
        $status = $request->input('status');
        $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

        if ($orderNumber && $status) {
            $mappedStatus = strtolower(trim((string) $status));
            if (in_array($mappedStatus, $allowedStatuses, true)) {
                $order = Order::where('order_number', $orderNumber)->first();
                if ($order) {
                    $order->status = $mappedStatus;
                    $order->save();
                }
            }
        }

        return response()->json(['success' => true]);
    }

    public function handleShiprocket(Request $request)
    {
        $tokenRow = ThemeSetting::where('group', 'integration.shiprocket')
            ->where('key', 'shiprocket_webhook_token')->first();
        $expectedToken = OrderPaymentService::decryptSetting($tokenRow?->value);

        if (app()->isProduction() && $expectedToken === '') {
            Log::warning('Shiprocket Webhook rejected: shiprocket_webhook_token not configured in production.');

            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if ($expectedToken !== '') {
            $provided = (string) $request->header('x-api-key', '');
            if ($provided === '' || ! hash_equals($expectedToken, $provided)) {
                Log::warning('Shiprocket Webhook rejected: Invalid x-api-key');

                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        Log::info('Shiprocket Webhook Received:', $request->all());

        $awb = $request->input('awb');
        $courierName = $request->input('courier_name');
        $status = $request->input('current_status');
        $srOrderId = $request->input('order_id');
        $channelOrderId = $request->input('channel_order_id');

        $order = null;

        if ($srOrderId) {
            $order = Order::where('shiprocket_order_id', $srOrderId)->first();
        }

        if (! $order && $channelOrderId) {
            $parts = explode('-', (string) $channelOrderId);
            if (count($parts) >= 2) {
                $baseOrderNumber = $parts[0].'-'.$parts[1];
                $order = Order::where('order_number', $baseOrderNumber)->first();
            }
        }

        if ($order) {
            $updateData = [];
            
            if ($awb && !$order->tracking_number) {
                $updateData['tracking_number'] = $awb;
                $updateData['courier_partner'] = $courierName;
                $updateData['tracking_url'] = "https://shiprocket.co/tracking/" . $awb;
            }

            if ($status) {
                $statusUpper = strtoupper($status);
                if (in_array($statusUpper, ['SHIPPED', 'IN TRANSIT', 'OUT FOR DELIVERY']) && $order->status !== 'shipped') {
                    $updateData['status'] = 'shipped';
                    if (!$order->shipped_at) $updateData['shipped_at'] = now();
                } elseif ($statusUpper === 'DELIVERED' && $order->status !== 'delivered') {
                    $updateData['status'] = 'delivered';
                    if (!$order->delivered_at) $updateData['delivered_at'] = now();
                } elseif ($statusUpper === 'CANCELED' || $statusUpper === 'CANCELLED') {
                    $updateData['status'] = 'cancelled';
                }
            }

            if (!empty($updateData)) {
                $order->update($updateData);

                // If status changed to shipped, we might want to notify the user.
                // OrderController has fireShippedNotification, but here we can just rely on the webhook
                // triggering a simple event or just let it update silently since tracking is already sent.
                // We'll leave it simple for now.
            }
        }

        return response()->json(['success' => true]);
    }
}
