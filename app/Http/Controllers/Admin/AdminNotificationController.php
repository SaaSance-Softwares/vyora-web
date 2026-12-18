<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminNotificationController extends Controller
{
    public function index(Request $request)
    {
        if (! Schema::hasTable('admin_notifications')) {
            return response()->json([
                'unread_count' => 0,
                'items' => [],
            ]);
        }

        $this->syncRecentAbandonedCarts();

        $notifications = AdminNotification::latest('id')
            ->limit(20)
            ->get()
            ->map(function (AdminNotification $n) {
                $url = $n->url;
                if ($url !== null) {
                    $trimmed = trim($url);
                    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
                    $isSafeRelative = str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//');
                    if (! $isSafeRelative && ! in_array($scheme, ['http', 'https'], true)) {
                        $url = null;
                    }
                }

                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'url' => $url,
                    'is_read' => (bool) $n->is_read,
                    'time_ago' => $n->created_at?->diffForHumans() ?? 'Just now',
                ];
            });

        $unreadCount = AdminNotification::where('is_read', false)->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $notifications,
        ]);
    }

    public function markAsRead(AdminNotification $notification)
    {
        if (! Schema::hasTable('admin_notifications')) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'unread_count' => AdminNotification::where('is_read', false)->count(),
        ]);
    }

    public function markAllAsRead()
    {
        if (! Schema::hasTable('admin_notifications')) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        AdminNotification::where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * Surface recently abandoned carts (idle >= 2h or marked abandoned) in admin notifications.
     */
    private function syncRecentAbandonedCarts(): void
    {
        try {
            $abandonedCarts = Cart::with('user:id,name,email')
                ->has('items')
                ->where(function ($q) {
                    $q->where('status', 'abandoned')
                        ->orWhere(function ($sub) {
                            $sub->where('status', 'active')
                                ->where('updated_at', '<', now()->subHours(2));
                        });
                })
                ->where('updated_at', '>=', now()->subDays(7))
                ->latest('updated_at')
                ->limit(10)
                ->get();

            $abandonedUrl = route('admin.abandoned-carts.index');

            foreach ($abandonedCarts as $cart) {
                $who = $cart->user?->name ?: ($cart->guest_email ?: 'Guest shopper');
                AdminNotification::notify(
                    'abandoned_cart',
                    'Abandoned Cart',
                    "{$who} left items in their cart.",
                    $abandonedUrl,
                    'cart',
                    $cart->id
                );
            }
        } catch (\Throwable $e) {
            // Never fail the notification feed if cart query encounters an issue
        }
    }
}
