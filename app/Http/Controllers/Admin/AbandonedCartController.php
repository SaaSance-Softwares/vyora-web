<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;

class AbandonedCartController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = Cart::has('items')
            ->whereIn('status', ['active', 'abandoned'])
            ->where(function ($q) {
                $q->whereNotNull('guest_email')
                    ->orWhereNotNull('user_id');
            });

        $query = (clone $baseQuery)->with(['items.sku.product', 'user']);

        if ($status = $request->input('status')) {
            if (in_array($status, ['active', 'abandoned'], true)) {
                $query->where('status', $status);
            }
        }

        if ($channel = $request->input('channel')) {
            if ($channel === 'email_sent') {
                $query->whereNotNull('abandoned_email_sent_at');
            } elseif ($channel === 'wa_sent') {
                $query->where('whatsapp_status', 'sent');
            } elseif ($channel === 'pending') {
                $query->whereNull('abandoned_email_sent_at');
            }
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('guest_email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $carts = $query->latest('updated_at')->paginate(20)->withQueryString();

        $stats = [
            'all' => (clone $baseQuery)->count(),
            'abandoned' => (clone $baseQuery)->where('status', 'abandoned')->count(),
            'active' => (clone $baseQuery)->where('status', 'active')->count(),
        ];

        $cartIds = (clone $baseQuery)->pluck('id');
        $recoverableValue = $cartIds->isEmpty()
            ? 0
            : (float) \Illuminate\Support\Facades\DB::table('cart_items')
                ->whereIn('cart_id', $cartIds)
                ->selectRaw('COALESCE(SUM(price * quantity), 0) as total')
                ->value('total');

        $kpis = [
            'total_carts' => $stats['all'],
            'recoverable_value' => $recoverableValue,
            'emails_sent' => (clone $baseQuery)->whereNotNull('abandoned_email_sent_at')->count(),
            'wa_sent' => (clone $baseQuery)->where('whatsapp_status', 'sent')->count(),
        ];

        return view('admin.marketing.abandoned-carts', compact('carts', 'stats', 'kpis'));
    }

    public function show(\App\Models\Cart $cart)
    {
        $cart->loadMissing(['items.sku.product', 'user']);
        return view('admin.marketing.abandoned-carts-show', compact('cart'));
    }
}
