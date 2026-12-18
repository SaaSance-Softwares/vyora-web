<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    public function sync(Request $request)
    {
        $request->strictValidate([
            'cart_token' => 'required|string|uuid|max:255',
            'guest_email' => 'nullable|string|email|max:255',
            'items' => 'nullable|array',
            'items.*.skuId' => 'required|integer|exists:skus,id',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'items.*.price' => 'nullable|numeric|min:0',
            'items.*.image' => 'nullable|string|max:2048',
        ]);

        try {
            $cart = null;

            if (auth('sanctum')->check()) {
                $cart = Cart::where('user_id', auth('sanctum')->id())
                            ->whereIn('status', ['active', 'abandoned'])
                            ->latest()
                            ->first();
            }

            if (!$cart) {
                $cart = Cart::where('cart_token', $request->cart_token)->first();
            }

            if (!$cart) {
                $cart = new Cart();
                $cart->cart_token = $request->cart_token;
                $cart->status = 'active';
            }

            // Update user/guest info
            if (auth('sanctum')->check()) {
                $cart->user_id = auth('sanctum')->id();
            } elseif ($request->guest_email) {
                $cart->guest_email = $request->guest_email;
            }
            
            if ($cart->status === 'abandoned') {
                $cart->status = 'active';
                $cart->abandoned_email_sent_at = null;
                $cart->whatsapp_status = 'pending';
            }
            
            $cart->save();

            // Sync items without deleting all (to preserve created_at)
            $cart->load('items');
            $existingItems = $cart->items->keyBy('sku_id');
            $incomingSkuIds = [];
            
            $incomingItems = $request->input('items', []) ?? [];
            $skusById = \App\Models\Sku::with('product')
                ->whereIn('id', collect($incomingItems)->pluck('skuId')->unique()->all())
                ->get()
                ->keyBy('id');

            foreach ($incomingItems as $item) {
                $sku = $skusById->get($item['skuId']);
                if (! $sku || ! $sku->product || ! $sku->product->is_active) {
                    return response()->json([
                        'success' => false,
                        'message' => 'One or more products in your cart are no longer available.',
                    ], 422);
                }

                $qty = (int) $item['quantity'];
                $minQty = max(1, (int) ($sku->min_order_quantity ?? 1));
                $maxQty = $sku->max_order_quantity !== null && (int) $sku->max_order_quantity > 0
                    ? (int) $sku->max_order_quantity
                    : null;

                if ($qty < $minQty) {
                    return response()->json([
                        'success' => false,
                        'message' => "Minimum order quantity for {$sku->product->name} is {$minQty}.",
                    ], 422);
                }
                if ($maxQty !== null && $qty > $maxQty) {
                    return response()->json([
                        'success' => false,
                        'message' => "Maximum order quantity for {$sku->product->name} is {$maxQty}.",
                    ], 422);
                }
                if ($qty > (int) $sku->stock) {
                    return response()->json([
                        'success' => false,
                        'message' => "Insufficient stock for {$sku->product->name}.",
                    ], 422);
                }

                $incomingSkuIds[] = $sku->id;
                $unitPrice = (float) $sku->price;

                if ($existingItems->has($sku->id)) {
                    // Update existing
                    $existingItem = $existingItems->get($sku->id);
                    $existingItem->update([
                        'quantity' => $qty,
                        'price' => $unitPrice,
                        'image' => $item['image'] ?? null,
                    ]);
                } else {
                    // Create new
                    $cart->items()->create([
                        'sku_id' => $sku->id,
                        'quantity' => $qty,
                        'price' => $unitPrice,
                        'image' => $item['image'] ?? null,
                    ]);
                }
            }
            
            // Delete items not in incoming request
            if (!empty($incomingSkuIds)) {
                $cart->items()->whereNotIn('sku_id', $incomingSkuIds)->delete();
            } elseif (empty($request->items)) {
                $cart->items()->delete();
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Cart sync failed: ' . $e->getMessage());
            return response()->json(['success' => false], 500);
        }
    }

    public function get(Request $request)
    {
        $cart = Cart::with(['items.sku.product.deliveryTimeline'])->where('user_id', auth('sanctum')->id())->whereIn('status', ['active', 'abandoned'])->latest()->first();
        
        if (!$cart) {
            return response()->json(['items' => [], 'cart_token' => null]);
        }

        $formattedItems = [];
        foreach ($cart->items as $item) {
            if ($item->sku && $item->sku->product) {
                $cName = $item->sku->color ? $item->sku->color->name : '';
                $sName = $item->sku->size ? $item->sku->size->name : '';
                
                $variantName = $cName;
                if ($sName) {
                    $variantName .= $variantName ? ' - ' . $sName : $sName;
                }
                
                $deliveryTimeline = $item->sku->product->deliveryTimeline;
                $deliveryDateObj = $deliveryTimeline ? now()->addDays($deliveryTimeline->max_days) : null;

                $formattedItems[] = [
                    'skuId' => $item->sku->id,
                    'productId' => $item->sku->product->id,
                    'name' => $item->sku->product->name,
                    'slug' => $item->sku->product->slug,
                    'variant' => $variantName ?: 'Standard',
                    'price' => (float) $item->price,
                    'mrp' => (float) ($item->sku->mrp ?? $item->price),
                    'image' => $item->image ?? '',
                    'quantity' => $item->quantity,
                    'colorName' => $cName,
                    'sizeName' => $sName,
                    'deliveryDate' => $deliveryDateObj ? $deliveryDateObj->format('jS F') : null,
                    'exchangeDays' => $item->sku->product->is_exchangeable ? ($item->sku->product->exchange_days ?? 7) : null,
                    'returnDays' => $item->sku->product->is_returnable ? ($item->sku->product->return_days ?? 7) : null,
                ];
            }
        }

        return response()->json([
            'items' => $formattedItems,
            'cart_token' => $cart->cart_token,
        ]);
    }

    public function recover($token)
    {
        $cart = Cart::with(['items.sku.product.deliveryTimeline'])->where('cart_token', $token)->first();
        
        if (!$cart) {
            return redirect('/')->with('error', 'Cart not found or expired.');
        }

        // Format items to match frontend CartItem interface
        $formattedItems = [];
        foreach ($cart->items as $item) {
            if ($item->sku && $item->sku->product) {
                // Determine Variant name based on sku's color and size
                $cName = $item->sku->color ? $item->sku->color->name : '';
                $sName = $item->sku->size ? $item->sku->size->name : '';
                
                $variantName = $cName;
                if ($sName) {
                    $variantName .= $variantName ? ' - ' . $sName : $sName;
                }
                
                $deliveryTimeline = $item->sku->product->deliveryTimeline;
                $deliveryDateObj = $deliveryTimeline ? now()->addDays($deliveryTimeline->max_days) : null;

                $formattedItems[] = [
                    'skuId' => $item->sku->id,
                    'productId' => $item->sku->product->id,
                    'name' => $item->sku->product->name,
                    'slug' => $item->sku->product->slug,
                    'variant' => $variantName ?: 'Standard',
                    'price' => (float) $item->price,
                    'mrp' => (float) ($item->sku->mrp ?? $item->price),
                    'image' => $item->image ?? '',
                    'quantity' => $item->quantity,
                    'colorName' => $cName,
                    'sizeName' => $sName,
                    'deliveryDate' => $deliveryDateObj ? $deliveryDateObj->format('jS F') : null,
                    'exchangeDays' => $item->sku->product->is_exchangeable ? ($item->sku->product->exchange_days ?? 7) : null,
                    'returnDays' => $item->sku->product->is_returnable ? ($item->sku->product->return_days ?? 7) : null,
                ];
            }
        }

        return view('recover-cart', [
            'items' => $formattedItems,
            'cartToken' => $cart->cart_token,
            'guestEmail' => $cart->guest_email ?? ($cart->user ? $cart->user->email : '')
        ]);
    }
}
