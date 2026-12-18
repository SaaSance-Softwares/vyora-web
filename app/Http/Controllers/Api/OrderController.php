<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Services\CouponService;
use App\Services\GiftCardService;
use App\Services\QikinkOrderService;
use App\Services\TwilioSmsService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('shippingAddress', function ($q) use ($user) {
                    $q->where('email', $user->email);
                });
        })
            ->with(['items' => function ($query) {
                $query->select(['id', 'order_id', 'product_name', 'variant_name', 'image_url', 'quantity', 'price', 'product_id', 'sku_id'])
                    ->with(['product.deliveryTimeline', 'product.images', 'sku.product.images', 'sku.product.deliveryTimeline']);
            }, 'returnRequests.items'])
            ->latest()
            ->paginate(10);

        $orders->getCollection()->transform(function ($order) {
            $order->items_count = $order->items->sum('quantity');
            $order->tracking_url = $order->tracking_url;
            $order->has_tracking = $order->has_tracking;
            $order->courier_partner = $order->courier_partner;

            $order->items->transform(function ($item) use ($order) {
                // Prefer live product image if available (resolves broken old URLs)
                $liveImageUrl = null;
                $product = $item->product ?? ($item->sku ? $item->sku->product : null);
                if ($product) {
                    $primary = $product->images->where('is_primary', true)->first() ?? $product->images->first();
                    $liveImageUrl = $primary ? $primary->url : null;
                }

                // Attach review if exists
            $review = \App\Models\Review::where('order_id', $order->id)->where('product_id', $item->product_id)->with('images')->first();
            $item->review = $review;
            
            if ($liveImageUrl) {
                    $item->image_url = $liveImageUrl;
                } else {
                    if (empty($item->image_url) || $item->image_url === 'null') {
                        $item->image_url = null;
                    } elseif (!empty($item->image_url) && !str_starts_with($item->image_url, 'http')) {
                        $cleanPath = ltrim($item->image_url, '/');
                        if (str_starts_with($cleanPath, 'storage/') || str_starts_with($cleanPath, 'uploads/')) {
                            $item->image_url = asset($cleanPath);
                        } else {
                            $item->image_url = asset('storage/' . $cleanPath);
                        }
                    }
                }

                $maxDays = 5;
                if ($item->product && $item->product->deliveryTimeline) {
                    $maxDays = $item->product->deliveryTimeline->max_days;
                } elseif ($item->sku && $item->sku->product && $item->sku->product->deliveryTimeline) {
                    $maxDays = $item->sku->product->deliveryTimeline->max_days;
                }
                $baseDateForDelivery = $order->delivered_at ? \Carbon\Carbon::parse($order->delivered_at) : $order->created_at->addDays($maxDays);
                $item->delivery_date = $baseDateForDelivery->format('jS F Y');
                return $item;
            });

            return $order;
        });

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->strictValidate([
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|string|email|max:255',
            'customer.phone' => 'required|string|max:255',

            'address.line1' => 'required|string|max:255',
            'address.line2' => 'nullable|string|max:255',
            'address.city' => 'required|string|max:255',
            'address.district' => 'nullable|string|max:255',
            'address.state' => 'required|string|max:255',
            'address.zip' => 'required|string|max:255',
            'address.country' => 'nullable|string|max:255',

            'items' => 'required|array|min:1',
            'items.*.sku_id' => 'required|integer|exists:skus,id',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'items.*.image' => 'nullable|string',

            'payment_method' => 'nullable|string|in:online,cod,prepaid',
            'coupon_code' => 'nullable|string|max:255',
            'gift_card_code' => 'nullable|string|max:255',
            'referral_code' => 'nullable|string|max:32',
            'cart_token' => 'nullable|string|max:255',
        ]);

        try {
            $order = DB::transaction(function () use ($request) {
                // 1. Create Address
                $addressData = $request->input('address');
                $customerData = $request->input('customer');

                $address = null;
                if (isset($addressData['address_id']) && $addressData['address_id']) {
                    $address = Address::where('id', $addressData['address_id'])
                        ->where('user_id', $request->user()?->id)
                        ->first();
                }

                if (!$address) {
                    $address = Address::firstOrCreate([
                        'user_id' => $request->user()?->id, // If authenticated
                        'name' => $customerData['name'],
                        'email' => $customerData['email'],
                        'phone' => $customerData['phone'],
                        'address_line1' => $addressData['line1'],
                        'address_line2' => $addressData['line2'] ?? null,
                        'city' => $addressData['city'],
                        'district' => $addressData['district'] ?? null,
                        'state' => $addressData['state'],
                        'zip_code' => $addressData['zip'],
                        'country' => $addressData['country'] ?? 'India',
                        'type' => 'shipping',
                    ]);
                }
                \Log::info('Created address after firstOrCreate:', ['address' => $address->toArray(), 'id' => $address->id]);

                if (! \App\Models\DeliveryPincode::isServiceable((string) $address->zip_code)) {
                    throw new \Exception('Delivery is not available in your area.');
                }

                // 2. Calculate Total & Create Order
                $subtotal = 0;
                $orderItemsData = [];
                $skusToProcess = [];

                // Merge duplicate sku_id lines so stock and max_order_quantity cannot be bypassed
                $aggregatedItems = [];
                foreach ($request->input('items') as $item) {
                    $sid = (int) $item['sku_id'];
                    if (! isset($aggregatedItems[$sid])) {
                        $aggregatedItems[$sid] = [
                            'sku_id' => $sid,
                            'quantity' => 0,
                            'image' => $item['image'] ?? null,
                        ];
                    }
                    $aggregatedItems[$sid]['quantity'] += (int) $item['quantity'];
                }

                // Validate and calculate subtotal
                foreach ($aggregatedItems as $item) {
                    $sku = Sku::lockForUpdate()->with('product')->find($item['sku_id']);
                    if (! $sku || ! $sku->product || ! $sku->product->is_active) {
                        throw new \Exception('One or more selected products are currently unavailable.');
                    }

                    $qty = (int) $item['quantity'];
                    $minQty = max(1, (int) ($sku->min_order_quantity ?? 1));
                    $maxQty = $sku->max_order_quantity !== null && (int) $sku->max_order_quantity > 0
                        ? (int) $sku->max_order_quantity
                        : null;

                    if ($qty < $minQty) {
                        throw new \Exception("Minimum order quantity for {$sku->product->name} is {$minQty}.");
                    }
                    if ($maxQty !== null && $qty > $maxQty) {
                        throw new \Exception("Maximum order quantity for {$sku->product->name} is {$maxQty}.");
                    }
                    if ($sku->stock < $qty) {
                        throw new \Exception('Insufficient stock for SKU '.$sku->code);
                    }

                    $lineTotal = $sku->price * $qty;
                    $subtotal += $lineTotal;

                    $skusToProcess[] = [
                        'sku' => $sku,
                        'qty' => $qty,
                        'price' => $sku->price,
                        'total' => $lineTotal,
                        'image_url' => $item['image'] ?? null,
                    ];
                }

                // Apply Coupon
                $discountAmount = 0;
                $appliedCouponModel = null;
                $couponCode = $request->input('coupon_code');
                if ($couponCode) {
                    $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper(trim($couponCode))])
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();
                    if ($coupon) {
                        $couponService = app(CouponService::class);
                        $cartDataForCoupon = [
                            'subtotal' => $subtotal,
                            'email' => $request->input('customer.email') ?? $request->user()?->email,
                            'items' => array_map(function ($data) {
                                return [
                                    'product_id' => $data['sku']->product_id,
                                    'price' => $data['price'],
                                    'original_price' => $data['sku']->mrp ?? $data['price'],
                                    'quantity' => $data['qty'],
                                ];
                            }, $skusToProcess),
                        ];

                        $couponResult = $couponService->validateAndCalculate($coupon, $cartDataForCoupon, $request->user());
                        if ($couponResult['valid']) {
                            $discountAmount = $couponResult['discount_amount'];
                            $appliedCouponModel = $coupon;
                        }
                    }
                }

                $subtotalAfterDiscount = max(0, $subtotal - $discountAmount);

                // Fetch Tax & Shipping Settings
                $settings = ThemeSetting::where('group', 'tax_shipping')->pluck('value', 'key');
                $taxInclusive = ($settings->get('tax_inclusion') ?? 'exclude') === 'include';
                $isTaxEnabled = ($settings->get('is_tax_enabled') ?? '1') === '1';
                $taxes = json_decode($settings->get('taxes') ?? '[]', true);
                $shippingRules = json_decode($settings->get('shipping_rules') ?? '{}', true);

                // Calculate Shipping & Prepaid Discount
                $isCod = $request->input('payment_method') === 'cod';
                if ($isCod && ($shippingRules['cod']['enabled'] ?? '1') !== '1') {
                    throw new \Exception('Cash on Delivery is currently disabled.');
                }
                $shippingAmount = 0;
                $prepaidDiscount = 0;
                $activeRule = $isCod ? ($shippingRules['cod'] ?? null) : ($shippingRules['prepaid'] ?? null);

                if ($activeRule) {
                    if (($activeRule['type'] ?? '') === 'flat') {
                        $shippingAmount = floatval($activeRule['fee'] ?? 0);
                    } elseif (($activeRule['type'] ?? '') === 'conditional') {
                        if ($subtotalAfterDiscount >= floatval($activeRule['threshold'] ?? 0)) {
                            $shippingAmount = 0;
                        } else {
                            $shippingAmount = floatval($activeRule['fee'] ?? 0);
                        }
                    } elseif (($activeRule['type'] ?? '') === 'tiered') {
                        $tiers = $activeRule['tiers'] ?? [];
                        $matchedFee = 0;
                        $applied = false;
                        foreach ($tiers as $t) {
                            if ($subtotalAfterDiscount <= floatval($t['up_to'] ?? 0)) {
                                $matchedFee = floatval($t['fee'] ?? 0);
                                $applied = true;
                                break;
                            }
                        }
                        if (! $applied && count($tiers) > 0) {
                            $matchedFee = floatval($tiers[count($tiers) - 1]['fee'] ?? 0);
                        }
                        $shippingAmount = $matchedFee;
                    }

                    if (! $isCod) {
                        if (($activeRule['discount_type'] ?? '') === 'percent') {
                            $prepaidDiscount = ($subtotalAfterDiscount * floatval($activeRule['discount_value'] ?? 0)) / 100;
                        } elseif (($activeRule['discount_type'] ?? '') === 'flat') {
                            $prepaidDiscount = floatval($activeRule['discount_value'] ?? 0);
                        }
                    }
                }

                // Apply Gift Card
                $giftCardDiscount = 0;
                $giftCardCode = $request->input('gift_card_code');
                $giftCardService = app(GiftCardService::class);

                if ($giftCardCode) {
                    $giftCardValidation = GiftCard::whereIn('status', ['active', 'partially_used'])->get()
                        ->first(fn ($gc) => $gc->plain_code === strtoupper($giftCardCode));

                    if ($giftCardValidation && $giftCardValidation->isRedeemable()) {
                        if ($giftCardValidation->assigned_to && $giftCardValidation->assigned_to !== $request->user()?->id) {
                            throw new \Exception('This gift card is not assigned to your account.');
                        }
                        $giftCardDiscount = min($giftCardValidation->remaining_amount, $subtotalAfterDiscount + $shippingAmount - $prepaidDiscount);
                    }
                }

                // TAX BREAKDOWN CALCULATION
                $taxBreakdown = [];
                $totalTaxAmount = 0;
                $trueSubtotalAfterDiscount = 0;
                $trueSubtotalBeforeDiscount = 0;

                foreach ($skusToProcess as &$data) {
                    $itemDiscount = $subtotal > 0 ? ($data['total'] / $subtotal) * $discountAmount : 0;
                    $itemFinal = $data['total'] - $itemDiscount;
                    $itemTax = 0;

                    if ($isTaxEnabled) {
                        $taxRate = 0;
                        if ($data['sku']->product && $data['sku']->product->tax_class) {
                            $t = collect($taxes)->firstWhere('id', $data['sku']->product->tax_class);
                            if ($t) {
                                $taxRate = floatval($t['rate']);
                            }
                        }

                        if ($taxRate > 0) {
                            if ($taxInclusive) {
                                $trueItemFinal = $itemFinal / (1 + ($taxRate / 100));
                                $trueItemTotal = $data['total'] / (1 + ($taxRate / 100));
                                $itemTax = $itemFinal - $trueItemFinal;
                            } else {
                                $trueItemFinal = $itemFinal;
                                $trueItemTotal = $data['total'];
                                $itemTax = $itemFinal * ($taxRate / 100);
                            }

                            $rateKey = (string) $taxRate;
                            if (! isset($taxBreakdown[$rateKey])) {
                                $taxBreakdown[$rateKey] = 0;
                            }
                            $taxBreakdown[$rateKey] += $itemTax;
                            $totalTaxAmount += $itemTax;
                        } else {
                            $trueItemFinal = $itemFinal;
                            $trueItemTotal = $data['total'];
                        }

                        $trueSubtotalAfterDiscount += $trueItemFinal;
                        $trueSubtotalBeforeDiscount += $trueItemTotal;
                    } else {
                        $trueSubtotalAfterDiscount += $itemFinal;
                        $trueSubtotalBeforeDiscount += $data['total'];
                    }

                    $data['tax_amount'] = $itemTax;
                    $data['sku']->decrement('stock', $data['qty']);
                    $orderItemsData[] = $data;
                }

                $trueShippingAmount = $shippingAmount;
                if ($isTaxEnabled && $shippingAmount > 0) {
                    $shippingTaxRate = floatval($settings->get('shipping_tax_rate') ?? '18');
                    if ($shippingTaxRate > 0) {
                        if ($taxInclusive) {
                            $trueShippingAmount = $shippingAmount / (1 + ($shippingTaxRate / 100));
                            $shippingTax = $shippingAmount - $trueShippingAmount;
                        } else {
                            $trueShippingAmount = $shippingAmount;
                            $shippingTax = $shippingAmount * ($shippingTaxRate / 100);
                        }
                        $rateKey = (string) $shippingTaxRate;
                        if (! isset($taxBreakdown[$rateKey])) {
                            $taxBreakdown[$rateKey] = 0;
                        }
                        $taxBreakdown[$rateKey] += $shippingTax;
                        $totalTaxAmount += $shippingTax;
                    }
                }

                $totalAmount = $trueSubtotalAfterDiscount + $trueShippingAmount + $totalTaxAmount - $prepaidDiscount - $giftCardDiscount;
                $totalAmount = round(max(0, $totalAmount), 2);

                // Universal Max Order Value Cap
                $maxOrderAmount = (float) ($settings->get('max_order_amount') ?? 0);
                if ($maxOrderAmount > 0 && $totalAmount > $maxOrderAmount) {
                    $currencySymbol = ThemeSetting::storeCurrency()['symbol'];
                    throw new \Exception("Maximum order value allowed per order is {$currencySymbol}".number_format($maxOrderAmount, 2).'.');
                }

                // Calculate Upfront Payment for COD
                $upfrontAmount = 0;
                if ($isCod && $totalAmount > 0) {
                    $minOrderAmount = floatval($activeRule['min_order_amount'] ?? 0);
                    if ($minOrderAmount > 0 && $subtotalAfterDiscount < $minOrderAmount) {
                        throw new \Exception('COD is only available for orders above ₹' . $minOrderAmount);
                    }

                    $upfrontType = $activeRule['upfront_type'] ?? 'none';
                    if ($upfrontType === 'fee_only') {
                        $upfrontAmount = $shippingAmount;
                    } elseif ($upfrontType === 'tiered') {
                        $upfrontTiers = $activeRule['upfront_tiers'] ?? [];
                        foreach ($upfrontTiers as $t) {
                            if ($totalAmount <= floatval($t['up_to'] ?? 0)) {
                                $upfrontAmount = floatval($t['fee'] ?? 0);
                                break;
                            }
                        }
                    }
                    $upfrontAmount = min($upfrontAmount, $totalAmount);
                }

                $geo = \App\Services\GeoLocationService::getLocation($request->ip());

                $order = Order::create([
                    'user_id' => $request->user()?->id,
                    'status' => ($totalAmount <= 0 || ($isCod && $upfrontAmount <= 0)) ? 'processing' : 'pending',
                    'payment_status' => $totalAmount <= 0 ? 'paid' : 'pending',
                    'payment_method' => $totalAmount <= 0 ? 'Gift Card/Coupon' : ($isCod ? 'COD' : 'Prepaid'),
                    'total_amount' => $totalAmount,
                    'amount_paid' => 0,
                    'balance_due' => $totalAmount,
                    'upfront_amount' => $upfrontAmount,
                    'shipping_amount' => $shippingAmount,
                    'tax_amount' => $totalTaxAmount,
                    'tax_breakdown' => json_encode($taxBreakdown),
                    'discount_amount' => $discountAmount + $prepaidDiscount + $giftCardDiscount,
                    'coupon_discount_amount' => $discountAmount,
                    'prepaid_discount_amount' => $prepaidDiscount,
                    'gift_card_discount_amount' => $giftCardDiscount,
                    'coupon_code' => $discountAmount > 0 ? $couponCode : null,
                    'shipping_address_id' => $address->id,
                    'billing_address_id' => $address->id,
                    'ip_address' => $geo['ip'],
                    'placed_from_city' => $geo['city'],
                    'placed_from_state' => $geo['state'],
                    'placed_from_country' => $geo['country'],
                ]);

                \App\Models\AdminNotification::notify(
                    'new_order',
                    "New Order #{$order->order_number}",
                    ($address->name ?? 'Customer').' placed an order of '.ThemeSetting::storeCurrency()['symbol'].number_format((float) $order->total_amount, 2).'.',
                    route('admin.orders.show', $order->id),
                    'order',
                    $order->id
                );

                // Redeem gift card if valid
                if ($giftCardCode && $giftCardDiscount > 0) {
                    $giftCardService->validateAndRedeem(
                        plainCode: $giftCardCode,
                        requestedAmount: $giftCardDiscount,
                        performedBy: $request->user()?->id,
                        orderId: $order->id,
                    );
                }

                // Increment coupon usage count ONLY if coupon was valid and discount was actually applied
                if (!empty($couponCode) && $discountAmount > 0 && $appliedCouponModel) {
                    try {
                        $appliedCouponModel->increment('times_used');
                    } catch (\Throwable $e) {
                        Log::warning('Failed to increment coupon times_used: '.$e->getMessage());
                    }
                }

                // Attribute URL-based referral if present
                $refCode = $request->input('referral_code') ?: $request->cookie('vyora_ref');
                if ($refCode) {
                    try {
                        app(\App\Services\ReferralService::class)->attributeOrder($order, $refCode);
                    } catch (\Throwable $e) {
                        Log::warning('Referral attribution failed for order '.$order->id.': '.$e->getMessage());
                    }
                }

                // 3. Create Order Items
                foreach ($orderItemsData as $data) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $data['sku']->product_id,
                        'sku_id' => $data['sku']->id,
                        'product_name' => $data['sku']->product->name,
                        'variant_name' => '', // TODO: Generate variant name
                        'image_url' => $data['image_url'],
                        'quantity' => $data['qty'],
                        'price' => $data['price'],
                        'total' => $data['total'],
                    ]);
                }
                
                // Store upfrontAmount temporarily to return it
                $order->upfront_amount = $upfrontAmount;

                return $order;
            });

            // Qikink order processing is now handled by scheduled cron job (qikink:push-orders)

            // Dispatch Twilio SMS for COD/Free orders (already confirmed)
            if ($order->status === 'processing') {
                try {
                    $smsTemplate = \App\Models\SmsTemplate::where('name', 'Order Placed')->first();
                    if ($smsTemplate) {
                        app(\App\Services\TwilioSmsService::class)->sendDynamicSms($order, $smsTemplate);
                    } else {
                        app(\App\Services\TwilioSmsService::class)->sendEventSms('confirmed', $order);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send Twilio SMS confirmed event: '.$e->getMessage());
                }
            }

            if ($order->status === 'processing') {
                try {
                    app(WhatsAppService::class)->sendEventWhatsApp('confirmed', $order);
                } catch (\Exception $e) {
                    Log::error('Failed to send WhatsApp confirmed event: '.$e->getMessage());
                }

                try {
                    if ($order->user) {
                        app(\App\Services\PushNotificationService::class)->sendToUser(
                            $order->user,
                            'Order Confirmed 🎉',
                            "Your order #{$order->order_number} has been placed successfully.",
                            ['type' => 'order', 'id' => strval($order->id)]
                        );
                    }
                    
                    // Notify all admins about the new order
                    $admins = \App\Models\User::where('role', 'administrator')->get();
                    Log::info('PushNotification: Admin lookup', ['admin_count' => $admins->count(), 'order' => $order->order_number]);
                    foreach ($admins as $admin) {
                        app(\App\Services\PushNotificationService::class)->sendToUser(
                            $admin,
                            'New Order Received! 💰',
                            "A new order #{$order->order_number} has been placed.",
                            ['type' => 'admin_order', 'id' => strval($order->id)]
                        );
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send push notification: '.$e->getMessage());
                }

                try {
                    $email = $order->user?->email ?? $order->shippingAddress?->email;
                    if ($email) {
                        $emailTemplate = \App\Models\EmailTemplate::where('name', 'Order Placed')->first();
                        if ($emailTemplate) {
                            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\DynamicOrderStatusEmail($order, $emailTemplate));
                        } else {
                            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\OrderStatusEmail($order, 'confirmed'));
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send Order Confirmed Email: '.$e->getMessage());
                }
            }

            $requiresOnlinePayment = false;
            $paymentMethod = $request->input('payment_method');
            if (in_array($paymentMethod, ['online', 'prepaid'])) {
                $requiresOnlinePayment = true;
            } elseif ($paymentMethod === 'cod' && ($order->upfront_amount ?? 0) > 0) {
                $requiresOnlinePayment = true;
            }

            if (!$requiresOnlinePayment) {
                if ($request->filled('cart_token')) {
                    \App\Models\Cart::where('cart_token', $request->input('cart_token'))
                        ->update(['status' => 'completed', 'abandoned_email_sent_at' => null]);
                } elseif ($request->user()) {
                    \App\Models\Cart::where('user_id', $request->user()->id)
                        ->whereIn('status', ['active', 'abandoned'])
                        ->update(['status' => 'completed', 'abandoned_email_sent_at' => null]);
                }
            }

            return response()->json([
                'success' => true,
                'order_uuid' => $order->uuid,
                'upfront_amount' => $order->upfront_amount ?? 0,
                'message' => 'Order placed successfully!',
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function show(Request $request, $uuid)
    {
        $order = Order::where('uuid', $uuid)
            ->with(['items.sku.color', 'items.sku.size', 'items.sku.product.deliveryTimeline', 'items.product.deliveryTimeline', 'items.product.images', 'items.product.skus.color', 'items.product.skus.size', 'items.product.sizeChart.data', 'shippingAddress', 'posLocation', 'returnRequests.items'])
            ->firstOrFail();

        if ($order->user_id !== null) {
            $authUser = $request->user('sanctum') ?? $request->user();
            if (! $authUser || (int) $authUser->id !== (int) $order->user_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized access to order.'], 403);
            }
        }

        $orderReturnTill = null;
        $orderExchangeTill = null;

        $order->items->transform(function ($item) use ($order, &$orderReturnTill, &$orderExchangeTill) {
            // Prefer live product image if available (resolves broken old URLs)
            $liveImageUrl = null;
            $product = $item->product ?? ($item->sku ? $item->sku->product : null);
            if ($product) {
                $primary = $product->images->where('is_primary', true)->first() ?? $product->images->first();
                $liveImageUrl = $primary ? $primary->url : null;
            }

            // Attach review if exists
            $review = \App\Models\Review::where('order_id', $order->id)->where('product_id', $item->product_id)->with('images')->first();
            $item->review = $review;
            
            if ($liveImageUrl) {
                $item->image_url = $liveImageUrl;
            } else {
                if (empty($item->image_url) || $item->image_url === 'null') {
                    $item->image_url = null;
                } elseif (!empty($item->image_url) && !str_starts_with($item->image_url, 'http')) {
                    $cleanPath = ltrim($item->image_url, '/');
                    if (str_starts_with($cleanPath, 'storage/') || str_starts_with($cleanPath, 'uploads/')) {
                        $item->image_url = asset($cleanPath);
                    } else {
                        $item->image_url = asset('storage/' . $cleanPath);
                    }
                }
            }

            $maxDays = 5;
            if ($item->product && $item->product->deliveryTimeline) {
                $maxDays = $item->product->deliveryTimeline->max_days;
            } elseif ($item->sku && $item->sku->product && $item->sku->product->deliveryTimeline) {
                $maxDays = $item->sku->product->deliveryTimeline->max_days;
            }
            
            $baseDateForDelivery = $order->delivered_at ? \Carbon\Carbon::parse($order->delivered_at) : $order->created_at->addDays($maxDays);
            $item->delivery_date = $baseDateForDelivery->format('jS M Y');

            if ($product) {
                if ($product->is_returnable && $product->return_days) {
                    $rDate = $baseDateForDelivery->copy()->addDays($product->return_days);
                    $item->return_valid_till = $rDate->format('jS M Y');
                    if (!$orderReturnTill || $rDate->lt($orderReturnTill)) {
                        $orderReturnTill = $rDate;
                    }
                }
                if ($product->is_exchangeable && $product->exchange_days) {
                    $eDate = $baseDateForDelivery->copy()->addDays($product->exchange_days);
                    $item->exchange_valid_till = $eDate->format('jS M Y');
                    if (!$orderExchangeTill || $eDate->lt($orderExchangeTill)) {
                        $orderExchangeTill = $eDate;
                    }
                }
            }

            return $item;
        });

        $data = $order->toArray();
        unset(
            $data['placed_from_ip'],
            $data['user_agent'],
            $data['zoho_sync_error'],
            $data['qikink_sync_error']
        );

        $data['order_return_valid_till'] = $orderReturnTill ? $orderReturnTill->format('jS M Y') : null;
        $data['order_exchange_valid_till'] = $orderExchangeTill ? $orderExchangeTill->format('jS M Y') : null;
        $data['can_return'] = $orderReturnTill ? $orderReturnTill->endOfDay()->isFuture() : false;
        $data['can_exchange'] = $orderExchangeTill ? $orderExchangeTill->endOfDay()->isFuture() : false;
        $data['tracking_url'] = $order->tracking_url;
        $data['tracking_number'] = $order->tracking_number;
        $data['courier_partner'] = $order->courier_partner;
        $data['has_tracking'] = $order->has_tracking;
        $data['shipping_address'] = $order->shippingAddress ? $order->shippingAddress->toArray() : null;
        $data['pos_location'] = $order->posLocation;
        $data['tax_breakdown'] = json_decode($order->tax_breakdown ?? '{}', true);

        // Redact sensitive PII on unauthenticated guest order lookups
        if ($order->user_id === null) {
            if (! empty($data['customer_email'])) {
                $data['customer_email'] = $this->maskEmail((string) $data['customer_email']);
            }
            if (! empty($data['customer_phone'])) {
                $data['customer_phone'] = $this->maskPhone((string) $data['customer_phone']);
            }
            if (is_array($data['shipping_address'])) {
                $data['shipping_address']['email'] = ! empty($data['shipping_address']['email'])
                    ? $this->maskEmail((string) $data['shipping_address']['email'])
                    : null;
                $data['shipping_address']['phone'] = ! empty($data['shipping_address']['phone'])
                    ? $this->maskPhone((string) $data['shipping_address']['phone'])
                    : null;
                $data['shipping_address']['address_line1'] = '***';
                $data['shipping_address']['address_line2'] = null;
            }
        }

        return response()->json($data);
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $prefix = mb_substr($local, 0, 1);

        return $prefix . '***@' . $domain;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) <= 4) {
            return '****';
        }

        return str_repeat('*', strlen($digits) - 4) . substr($digits, -4);
    }
}
