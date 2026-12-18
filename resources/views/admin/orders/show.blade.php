@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('content')
@php
$statusColors = ['pending'=>'bg-amber-100 text-amber-700','processing'=>'bg-blue-100 text-blue-700','shipped'=>'bg-indigo-100 text-indigo-700','delivered'=>'bg-emerald-100 text-emerald-700','cancelled'=>'bg-rose-100 text-rose-700','refunded'=>'bg-gray-100 text-gray-600'];
$sc = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-600';
$payClass = $order->payment_status==='paid' ? 'text-emerald-600' : 'text-amber-600';
$displayPaymentStatus = $order->payment_status;
if ($order->payment_method === 'COD' && $order->payment_status === 'pending') {
    $displayPaymentStatus = 'COD order placed';
}
$billing = $order->billingAddress;
$shipping = $order->shippingAddress;
@endphp

<div class="space-y-6">

@if($order->qikink_sync_error && $order->source !== 'pos' && !$order->pos_location_id && !str_starts_with((string) $order->order_number, 'POS-'))
<div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
    <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center shrink-0 border border-red-100 mt-0.5">
        <svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
    </div>
    <div class="flex-1">
        <h3 class="text-sm font-bold text-red-800">Qikink Integration Failed</h3>
        <p class="text-xs text-red-700 mt-1">This order failed to send to Qikink after 3 attempts. Error: <span class="font-mono bg-red-100 px-1 rounded">{{ $order->qikink_sync_error }}</span></p>
        <p class="text-[11px] text-red-600 mt-2">Please fix the issue (e.g. invalid shipping address or phone number) and click retry to queue it again.</p>
    </div>
    <form action="{{ route('admin.orders.retryQikink', $order) }}" method="POST">
        @csrf
        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition-colors shadow-sm whitespace-nowrap">
            Retry Qikink Sync
        </button>
    </form>
</div>
@endif

{{-- HEADER --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
  <div class="flex items-center gap-3">
    <a href="{{ route('admin.orders.index') }}" class="p-2 hover:bg-gray-100 rounded-xl transition-colors">
      <svg class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <div>
      <h1 class="text-xl font-bold text-gray-900">{{ $order->order_number }}</h1>
      <p class="text-sm text-gray-500">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
    </div>
  </div>
  <div class="flex items-center gap-3">
    <div class="flex flex-col items-end">
        <span class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wide {{ $sc }}">{{ $order->status_label }}</span>
        @php
            $exchangeOrder = null;
            if (in_array(strtolower($order->status), ['exchanged', 'partially returned', 'returned'])) {
                $exchangeOrder = \App\Models\Order::where('notes', 'LIKE', '%Exchange against Order #' . $order->order_number . '%')->first();
            }
        @endphp
        @if($exchangeOrder)
            <span class="text-[10px] text-gray-500 font-medium mt-1 uppercase tracking-wider">
                Exchanged For: <a href="{{ route('admin.orders.show', $exchangeOrder->id) }}" class="text-blue-600 hover:underline font-bold">{{ $exchangeOrder->order_number }}</a>
            </span>
        @endif
        @if(str_contains($order->notes, 'Exchange against Order #'))
            @php
                preg_match('/Order #([A-Z0-9-]+)/', $order->notes, $matches);
                $parentOrderNumber = $matches[1] ?? null;
            @endphp
            @if($parentOrderNumber)
                <span class="text-[10px] text-gray-500 font-medium mt-1 uppercase tracking-wider">
                    Parent Order: <a href="{{ route('admin.orders.index', ['search' => $parentOrderNumber]) }}" class="text-blue-600 hover:underline font-bold">{{ $parentOrderNumber }}</a>
                </span>
            @endif
        @endif
    </div>
    <span class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wide {{ $payClass }} bg-gray-50 border">{{ $displayPaymentStatus }}</span>
  </div>
</div>

@if($order->return_request_data && in_array($order->status, ['return_requested', 'exchange_requested']))
@php
    $reqData = is_string($order->return_request_data) ? json_decode($order->return_request_data, true) : $order->return_request_data;
    $reqType = ucfirst($reqData['type'] ?? 'Return');
    $reqFee = $reqData['fee'] ?? 0;
    $reqItems = $reqData['items'] ?? [];
    
    // Calculate max refund using net purchase price after order discounts
    $maxRefund = 0;
    foreach($reqItems as $reqItem) {
        $oi = $order->items->firstWhere('id', $reqItem['id']);
        if ($oi) $maxRefund += ($order->getEffectiveItemUnitPrice($oi) * $reqItem['quantity']);
    }
    $suggestedRefund = max(0, $maxRefund - $reqFee);
@endphp
<div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 shadow-sm mb-6 mt-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-amber-900">{{ $reqType }} Request Pending</h2>
            <p class="text-sm text-amber-700 mt-1">Requested on {{ \Carbon\Carbon::parse($reqData['requested_at'] ?? now())->format('d M Y, h:i A') }}</p>
        </div>
    </div>
    
    <div class="bg-white rounded-xl border border-amber-100 p-4 mb-4">
        <h3 class="text-sm font-bold text-gray-900 mb-3">Requested Items</h3>
        <div class="divide-y divide-gray-50">
            @foreach($reqItems as $reqItem)
                @php $oi = $order->items->firstWhere('id', $reqItem['id']); @endphp
                @if($oi)
                <div class="py-2 flex justify-between items-center text-sm">
                    <div>
                        <span class="font-medium text-gray-900">{{ $reqItem['quantity'] }}x {{ $oi->product_name }}</span>
                        @if($oi->variant_name)<span class="text-gray-500 ml-2">({{ $oi->variant_name }})</span>@endif
                    </div>
                    <span class="font-semibold text-gray-700">₹{{ number_format($order->getEffectiveItemUnitPrice($oi) * $reqItem['quantity'], 2) }}</span>
                </div>
                @endif
            @endforeach
        </div>
        <div class="mt-3 pt-3 border-t border-gray-100 flex justify-between items-center text-sm">
            <span class="font-medium text-gray-600">Applicable Fee ({{ $reqType }})</span>
            <span class="font-bold text-red-600">- ₹{{ number_format($reqFee, 2) }}</span>
        </div>
        @if($reqType === 'Return')
        <div class="mt-2 pt-2 flex justify-between items-center text-sm bg-amber-50/50 p-2 rounded-lg">
            <span class="font-bold text-gray-900">Suggested Refund</span>
            <span class="font-bold text-emerald-600">₹{{ number_format($suggestedRefund, 2) }}</span>
        </div>
        @endif
    </div>

    <div class="text-xs text-amber-800 mb-2 font-medium">To process this request: Update the Order Status in the sidebar to <b>"Returned"</b> or <b>"Exchanged"</b>, and log the final Refund Amount below.</div>
</div>
@endif

{{-- TIMELINE --}}
<div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm">
  <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-6">Order Timeline</h2>
  <div class="flex items-start gap-0">
    @foreach($order->timeline as $i => $step)
    @php $isLast = $i === count($order->timeline)-1; @endphp
    <div class="flex-1 flex flex-col items-center {{ $isLast ? '' : '' }}">
      <div class="flex items-center w-full">
        <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 z-10
          {{ $step['current'] ? 'bg-gray-900 text-white ring-4 ring-gray-900/10' : ($step['done'] ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-400') }}">
          @if($step['done'] && !$step['current'])
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
          @else
            <span class="text-xs font-bold">{{ $i+1 }}</span>
          @endif
        </div>
        @if(!$isLast)
          <div class="flex-1 h-0.5 {{ $step['done'] ? 'bg-emerald-400' : 'bg-gray-200' }}"></div>
        @endif
      </div>
      <div class="text-center mt-2 px-1">
        <p class="text-xs font-bold {{ $step['current'] ? 'text-gray-900' : ($step['done'] ? 'text-emerald-600' : 'text-gray-400') }}">{{ $step['label'] }}</p>
        @if($step['key']==='shipped' && $order->shipped_at)
          <p class="text-[10px] text-gray-400 mt-0.5">{{ $order->shipped_at->format('d M Y') }}</p>
        @elseif($step['key']==='delivered' && $order->delivered_at)
          <p class="text-[10px] text-gray-400 mt-0.5">{{ $order->delivered_at->format('d M Y') }}</p>
        @elseif($step['key']==='pending')
          <p class="text-[10px] text-gray-400 mt-0.5">{{ $order->created_at->format('d M Y') }}</p>
        @endif
      </div>
    </div>
    @endforeach
  </div>
</div>

{{-- MAIN GRID --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  {{-- LEFT: Items + Financials --}}
  <div class="lg:col-span-2 space-y-6">

    {{-- ITEMS --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
        <h2 class="font-bold text-gray-900">Order Items</h2>
        <span class="text-sm text-gray-500">{{ $order->items->count() }} {{ Str::plural('item',$order->items->count()) }}</span>
      </div>
      <div class="divide-y divide-gray-50">
        @foreach($order->items as $item)
        @php
            $img = null;
            if ($item->product) {
                if ($item->sku && $item->sku->color_id) {
                    $colorImg = $item->product->images->where('color_id', $item->sku->color_id)->where('is_primary', true)->first() 
                             ?? $item->product->images->where('color_id', $item->sku->color_id)->first();
                    $img = $colorImg ? $colorImg->url : null;
                }
                if (!$img) {
                    $primary = $item->product->images->where('is_primary', true)->first() ?? $item->product->images->first();
                    $img = $primary ? $primary->url : ($item->product->image_url ?? null);
                }
            } else {
                $img = $item->image_url;
            }
            $attrs = $item->sku?->attributeValues ?? collect();
        @endphp
        <div class="flex gap-4 p-5 hover:bg-gray-50/50 transition-colors">
          {{-- Image --}}
          <div class="w-16 h-20 rounded-xl overflow-hidden bg-gray-100 border border-gray-200 shrink-0">
            @if($img)
              <img src="{{ $img }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover">
            @else
              <div class="w-full h-full flex items-center justify-center">
                <svg class="w-6 h-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
              </div>
            @endif
          </div>
          {{-- Details --}}
          <div class="flex-1 min-w-0">
            @php
              $pName = $item->product_name ?: ($item->product ? $item->product->name : 'Unknown Product');
            @endphp
            <p class="font-semibold text-gray-900 truncate">{{ $pName }}</p>
            @if($item->variant_name)
              <p class="text-xs text-gray-500 mt-0.5">{{ $item->variant_name }}</p>
            @endif

            <div class="flex flex-wrap gap-1 mt-1">
                @if($item->sku && $item->sku->color)
                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full text-[10px] font-semibold">Color: {{ $item->sku->color->name }}</span>
                @endif
                @if($item->sku && $item->sku->size)
                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full text-[10px] font-semibold">Size: {{ $item->sku->size->name }}</span>
                @endif
                @if($attrs->count())
                    @foreach($attrs as $av)
                        @if($av->attribute)
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full text-[10px] font-semibold">{{ $av->attribute->name }}: {{ $av->value }}</span>
                        @endif
                    @endforeach
                @endif
            </div>
            @if($item->sku)
              <p class="text-[10px] text-gray-400 mt-1 font-mono">SKU: {{ $item->sku->code }}</p>
            @endif
            
            <div class="mt-1 flex items-center gap-2">
                @if($order->status === 'delivered' || str_contains($order->status, 'returned') || str_contains($order->status, 'exchanged'))
                    <span class="text-[10px] text-green-700 font-semibold bg-green-50 px-2 py-0.5 rounded border border-green-100">
                        Delivered on {{ $order->delivered_at ? $order->delivered_at->format('M d, Y') : 'Unknown Date' }}
                    </span>
                @elseif($order->status === 'shipped')
                    <span class="text-[10px] text-indigo-700 font-semibold bg-indigo-50 px-2 py-0.5 rounded border border-indigo-100">
                        Shipped on {{ $order->shipped_at ? $order->shipped_at->format('M d, Y') : 'Unknown Date' }}
                    </span>
                @endif
            </div>
            @if($item->returned_quantity > 0)
              <div class="mt-2">
                <span class="px-2 py-1 bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold rounded-md">
                  @php
                      $actionType = 'Returned';
                      if(in_array(strtolower($order->status), ['exchanged', 'partially returned']) && !empty($exchangeOrder)) {
                          $actionType = 'Exchanged';
                      } else if(strtolower($order->status) === 'exchanged') {
                          $actionType = 'Exchanged';
                      }
                  @endphp
                  {{ $item->returned_quantity == $item->quantity ? 'Fully' : $item->returned_quantity . ' of ' . $item->quantity }} {{ $actionType }}
                </span>
              </div>
            @endif
          </div>
          {{-- Price --}}
          <div class="text-right shrink-0">
            <p class="text-sm text-gray-500">{{ $item->quantity }} × ₹{{ number_format($item->price, 2) }}</p>
            <p class="font-black text-gray-900 mt-1">₹{{ number_format($item->total, 2) }}</p>
          </div>
        </div>
        @endforeach
      </div>
    </div>

    {{-- FINANCIALS --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="font-bold text-gray-900 mb-4">Financial Summary</h2>
      <div class="space-y-2.5">
        @php
          $mrpTotal = 0;
          foreach ($order->items as $item) {
              $itemMrp = max(floatval($item->sku?->mrp ?? 0), floatval($item->price));
              $mrpTotal += $itemMrp * $item->quantity;
          }
          $mrpDiscount = $mrpTotal > $order->subtotal ? $mrpTotal - $order->subtotal : 0;
          $taxBreakdown = json_decode($order->tax_breakdown ?? '{}', true);
          $isTaxIncluded = abs(($order->total_amount + $order->discount_amount) - ($order->subtotal + $order->shipping_amount)) < 0.1;
          $totalSavings = $mrpDiscount + $order->discount_amount;
        @endphp

        <div class="flex justify-between text-sm">
          <span class="text-gray-500">MRP Total</span>
          <span class="font-semibold">₹{{ number_format($mrpTotal) }}</span>
        </div>
        
        @if($mrpDiscount > 0)
        <div class="flex justify-between text-sm text-emerald-600">
          <span>Discount on MRP</span>
          <span>-₹{{ number_format($mrpDiscount) }}</span>
        </div>
        @endif

        <div class="flex justify-between text-sm">
          <span class="text-gray-500">Cart Subtotal</span>
          <span class="font-semibold">₹{{ number_format($order->subtotal) }}</span>
        </div>

        @php
            $hasStoredBreakdown = ($order->coupon_discount_amount ?? 0) > 0
                || ($order->prepaid_discount_amount ?? 0) > 0
                || ($order->gift_card_discount_amount ?? 0) > 0;

            if ($hasStoredBreakdown) {
                $displayCouponDiscount = floatval($order->coupon_discount_amount ?? 0);
                $displayPrepaidDiscount = floatval($order->prepaid_discount_amount ?? 0);
                $displayGiftCardDiscount = floatval($order->gift_card_discount_amount ?? 0);
            } else {
                $displayCouponDiscount = floatval($order->discount_amount ?? 0);
                $displayPrepaidDiscount = 0;
                $displayGiftCardDiscount = 0;

                if (strtolower($order->payment_method) !== 'cod' && $order->discount_amount > 0) {
                    $shippingRules = json_decode(\App\Models\ThemeSetting::where('key', 'shipping_rules')->value('value') ?? '{}', true);
                    if (isset($shippingRules['prepaid'])) {
                        $rule = $shippingRules['prepaid'];
                        if (($rule['discount_type'] ?? '') === 'percent') {
                            $p = floatval($rule['discount_value'] ?? 0) / 100;
                            if ($p > 0 && $p < 1) {
                                $displayCouponDiscount = ($order->discount_amount - ($order->subtotal * $p)) / (1 - $p);
                                if ($displayCouponDiscount < 0) $displayCouponDiscount = 0;
                                $displayPrepaidDiscount = $order->discount_amount - $displayCouponDiscount;
                            }
                        } elseif (($rule['discount_type'] ?? '') === 'flat') {
                            $displayPrepaidDiscount = floatval($rule['discount_value'] ?? 0);
                            $displayCouponDiscount = $order->discount_amount - $displayPrepaidDiscount;
                            if ($displayCouponDiscount < 0) {
                                $displayCouponDiscount = 0;
                                $displayPrepaidDiscount = $order->discount_amount;
                            }
                        }
                    }
                }
            }
        @endphp

        @if($displayCouponDiscount > 0)
        <div class="flex justify-between text-sm text-emerald-600">
          <span>Coupon Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span>
          <span>-₹{{ number_format($displayCouponDiscount, fmod($displayCouponDiscount, 1) != 0 ? 2 : 0) }}</span>
        </div>
        @endif

        @if($displayPrepaidDiscount > 0)
        <div class="flex justify-between text-sm text-emerald-600">
          <span>Prepaid Discount</span>
          <span>-₹{{ number_format($displayPrepaidDiscount, fmod($displayPrepaidDiscount, 1) != 0 ? 2 : 0) }}</span>
        </div>
        @endif

        @if($displayGiftCardDiscount > 0)
        <div class="flex justify-between text-sm text-emerald-600">
          <span>Gift Card Discount{{ !empty($order->gift_card_code) ? ' ('.$order->gift_card_code.')' : '' }}</span>
          <span>-₹{{ number_format($displayGiftCardDiscount, fmod($displayGiftCardDiscount, 1) != 0 ? 2 : 0) }}</span>
        </div>
        @endif

        @if($order->shipping_amount > 0)
        <div class="flex justify-between text-sm">
          <span class="text-gray-500">Shipping</span>
          <span class="font-semibold">₹{{ number_format($order->shipping_amount) }}</span>
        </div>
        @endif

        @if(!empty($taxBreakdown))
          @foreach($taxBreakdown as $rate => $amount)
          <div class="flex justify-between text-sm">
            <span class="text-gray-500">GST @ {{ $rate }}% {{ $isTaxIncluded ? '(Included)' : '' }}</span>
            <span class="font-semibold">₹{{ number_format($amount, 2) }}</span>
          </div>
          @endforeach
        @elseif($order->tax_amount > 0)
        <div class="flex justify-between text-sm">
          <span class="text-gray-500">Tax</span>
          <span class="font-semibold">₹{{ number_format($order->tax_amount) }}</span>
        </div>
        @endif

        @if($totalSavings > 0)
        <div class="pt-2 mt-1 flex justify-between text-sm text-emerald-600 font-semibold border-t border-gray-50">
          <span>Total Savings</span>
          <span>₹{{ number_format($totalSavings) }}</span>
        </div>
        @endif

        <div class="pt-3 mt-2 border-t border-gray-100 flex justify-between">
          <span class="font-black text-gray-900">Total</span>
          <span class="font-black text-xl text-gray-900">₹{{ number_format($order->total_amount) }}</span>
        </div>

        @if($order->upfront_amount > 0)
        <div class="pt-2 mt-2 border-t border-gray-50 flex justify-between text-sm text-gray-600">
          <span>Upfront (Non Refundable)</span>
          <span class="font-semibold text-gray-800">₹{{ number_format($order->upfront_amount) }}</span>
        </div>
        <div class="pt-1 flex justify-between text-sm font-bold text-gray-800">
          <span>Due on Delivery</span>
          <span>₹{{ number_format($order->total_amount - $order->upfront_amount) }}</span>
        </div>
        @endif
      </div>
      <div class="mt-5 pt-4 border-t border-gray-100 grid grid-cols-2 gap-4">
        <div>
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Payment Method</p>
          <p class="font-semibold text-gray-800 uppercase">{{ $order->payment_method ?? '—' }}</p>
          @if($order->amount_cash > 0 || $order->amount_upi > 0)
          <div class="mt-1.5 flex flex-col gap-1">
             @if($order->amount_cash > 0)
                <span class="text-[11px] font-bold text-gray-700 bg-gray-100 px-2.5 py-1 rounded-md border border-gray-200 inline-block w-max">CASH: ₹{{ number_format($order->amount_cash, 2) }}</span>
             @endif
             @if($order->amount_upi > 0)
                <span class="text-[11px] font-bold text-purple-700 bg-purple-50 px-2.5 py-1 rounded-md border border-purple-200 inline-block w-max">UPI: ₹{{ number_format($order->amount_upi, 2) }}</span>
             @endif
          </div>
          @endif
        </div>
        <div>
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Payment Status</p>
          <p class="font-bold {{ $payClass }}">{{ strtoupper($displayPaymentStatus) }}</p>
        </div>
        @if($order->transaction_id)
        <div class="col-span-2">
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Transaction ID</p>
          <p class="font-mono text-sm text-gray-700 break-all">{{ $order->transaction_id }}</p>
        </div>
        @endif
        @if($order->payment_status === 'paid' && ($order->payment_received_via || $order->payment_received_by))
        <div class="col-span-2 pt-3 border-t border-gray-100 grid grid-cols-2 gap-4">
            @if($order->payment_received_via)
            <div>
              <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Received Via</p>
              <p class="font-semibold text-gray-800">{{ $order->payment_received_via }}</p>
            </div>
            @endif
            @if($order->payment_received_by)
            <div>
              <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Received By / Remarks</p>
              <p class="font-semibold text-gray-800">{{ $order->payment_received_by }}</p>
            </div>
            @endif
        </div>
        @endif
      </div>
    </div>

    {{-- NOTES --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="font-bold text-gray-900 mb-3">Order Notes</h2>
      <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST">
        @csrf @method('PATCH')
        <input type="hidden" name="order_status_id" value="{{ $order->order_status_id }}">
        <textarea name="notes" rows="3" placeholder="Add internal notes about this order..."
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">{{ $order->notes }}</textarea>
        <button type="submit" class="mt-2 px-4 py-2 bg-gray-900 text-white rounded-xl text-xs font-semibold hover:bg-gray-700 transition-colors">Save Notes</button>
      </form>
    </div>

  </div>

  {{-- RIGHT SIDEBAR --}}
  <div class="space-y-6">

    {{-- STATUS UPDATE --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4">Update Order</h2>
      <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST" id="statusForm" x-data="{ saving: false }" @submit="saving = true">
        @csrf @method('PATCH')
        <div class="space-y-3">
          <div>
            <label class="text-xs font-semibold text-gray-600 mb-1 block">Order Status</label>
            <select name="order_status_id" id="statusSelect" onchange="toggleTracking(this.options[this.selectedIndex].text.toLowerCase())"
              class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
              @foreach($orderStatuses as $statusObj)
                <option value="{{ $statusObj->id }}" {{ $order->order_status_id === $statusObj->id ? 'selected' : '' }}>{{ $statusObj->name }}</option>
              @endforeach
            </select>
          </div>

          {{-- Tracking fields (shown when shipped) --}}
          <div id="trackingFields" class="{{ strtolower($order->orderStatus?->name ?? $order->status) === 'shipped' ? '' : 'hidden' }} space-y-3 pt-2 border-t border-gray-100">
            <p class="text-xs font-bold text-indigo-600 uppercase tracking-wider">🚚 Shipping Details</p>
            <div>
              <label class="text-xs font-semibold text-gray-600 mb-1 block">Courier Partner</label>
              <input type="text" name="courier_partner" value="{{ $order->courier_partner }}" placeholder="e.g. Delhivery, BlueDart"
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>
            <div>
              <label class="text-xs font-semibold text-gray-600 mb-1 block">Tracking Number</label>
              <input type="text" name="tracking_number" value="{{ $order->tracking_number }}" placeholder="AWB / Tracking No."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>
            <div>
              <label class="text-xs font-semibold text-gray-600 mb-1 block">Tracking URL <span class="text-gray-400 font-normal">(shared with customer)</span></label>
              <input type="url" name="tracking_url" value="{{ $order->tracking_url }}" placeholder="https://track.courier.com/..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
            </div>
            <p class="text-[10px] text-gray-400">Customer will receive Email, SMS & WhatsApp with the tracking link.</p>
          </div>

          <button type="submit" 
                  x-bind:disabled="saving"
                  x-bind:class="{ 'opacity-75 cursor-not-allowed': saving }"
                  class="w-full py-2.5 bg-gray-900 text-white rounded-xl text-sm font-bold hover:bg-gray-700 transition-colors flex items-center justify-center gap-2">
            <svg x-show="saving" style="display: none;" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span x-text="saving ? 'Saving...' : 'Save Changes'">Save Changes</span>
          </button>
        </div>
      </form>
    </div>

    {{-- PAYMENT STATUS UPDATE --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4">Update Payment</h2>
      @php
          $defVia = $order->payment_received_via ?: 'Cash';
          $isOtherVia = !in_array(strtolower($defVia), ['cash', 'upi', 'bank transfer', 'bank']);
          $valVia = $isOtherVia ? 'Other' : (strtolower($defVia) === 'bank' ? 'Bank Transfer' : ucfirst(strtolower($defVia)));
          
          $defBy = $order->payment_received_by ?: 'Delivery Agent';
          $isOtherBy = !in_array(strtolower($defBy), ['delivery agent']);
          $valBy = $isOtherBy ? 'Other' : 'Delivery Agent';
      @endphp
      <form action="{{ route('admin.orders.updatePayment', $order) }}" method="POST" x-data="{ saving: false, status: '{{ $order->payment_status }}', viaType: '{{ $valVia }}', byType: '{{ $valBy }}' }" @submit="saving = true">
        @csrf @method('PATCH')
        <div class="space-y-3">
          <div>
            <label class="text-xs font-semibold text-gray-600 mb-1 block">Payment Status</label>
            <select name="payment_status" x-model="status" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white">
              @foreach(['pending', 'paid', 'failed'] as $ps)
                <option value="{{ $ps }}">{{ ucfirst($ps) }}</option>
              @endforeach
            </select>
          </div>
          @if($order->payment_status === 'paid' && strtoupper($order->payment_method) !== 'COD')
            <div class="bg-gray-50 p-4 rounded-xl border border-emerald-200 mt-2">
              <p class="text-xs text-emerald-600 mb-1 uppercase tracking-wider font-bold">Pre-Paid Order</p>
              <p class="font-bold text-gray-900 text-sm">Paid via {{ $order->payment_received_via ?? 'Payment Gateway' }}</p>
              <p class="font-black text-emerald-700 text-xl mt-1">₹{{ number_format($order->amount_paid ?: $order->total_amount, 2) }}</p>
            </div>
          @else
            <template x-if="status === 'paid'">
              <div class="space-y-3 mt-3">
                <div>
                  <label class="text-xs font-semibold text-gray-600 mb-1 block">Received Via</label>
                  <select x-model="viaType" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white mb-2">
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Other">Other (Specify)</option>
                  </select>
                  <input x-show="viaType === 'Other'" type="text" name="payment_received_via" value="{{ $isOtherVia ? $order->payment_received_via : '' }}" placeholder="Specify payment method..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" x-bind:disabled="viaType !== 'Other'">
                  <input type="hidden" name="payment_received_via" x-bind:value="viaType" x-bind:disabled="viaType === 'Other'">
                </div>
                <div>
                  <label class="text-xs font-semibold text-gray-600 mb-1 block">Received By / Remarks</label>
                  <select x-model="byType" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 bg-white mb-2">
                    <option value="Delivery Agent">Delivery Agent</option>
                    <option value="Other">Other (Specify)</option>
                  </select>
                  <input x-show="byType === 'Other'" type="text" name="payment_received_by" value="{{ $isOtherBy ? $order->payment_received_by : '' }}" placeholder="Specify person or remarks..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900" x-bind:disabled="byType !== 'Other'">
                  <input type="hidden" name="payment_received_by" x-bind:value="byType" x-bind:disabled="byType === 'Other'">
                </div>
                
                <div class="pt-3 border-t border-gray-100">
                  <label class="text-xs font-semibold text-gray-600 mb-1 block">Amount Paid (Expected: ₹{{ number_format(max(0, $order->total_amount - $order->amount_paid), 2) }})</label>
                  <input type="number" step="0.01" name="amount_paid" value="{{ $order->amount_paid > 0 ? $order->amount_paid : $order->total_amount }}" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                </div>
              </div>
            </template>
          @endif
          <button type="submit" 
                  x-bind:disabled="saving"
                  x-bind:class="{ 'opacity-75 cursor-not-allowed': saving }"
                  class="w-full py-2.5 bg-gray-900 text-white rounded-xl text-sm font-bold hover:bg-gray-700 transition-colors mt-2 flex items-center justify-center gap-2">
            <svg x-show="saving" style="display: none;" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span x-text="saving ? 'Saving...' : 'Save Payment Info'">Save Payment Info</span>
          </button>
        </div>
      </form>
    </div>

    {{-- SHIPROCKET --}}
    @if(\App\Models\ThemeSetting::where('group', 'integration.shiprocket')->where('key', 'enabled')->value('value') == '1')
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <svg class="w-5 h-5 text-[#7367F0]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider">Shiprocket</h2>
      </div>

      @if($order->shiprocket_order_id)
        <div class="space-y-2">
          <p class="text-xs text-gray-500"><span class="font-bold text-gray-700">Order ID:</span> {{ $order->shiprocket_order_id }}</p>
          @if($order->shiprocket_shipment_id)
            <p class="text-xs text-gray-500"><span class="font-bold text-gray-700">Shipment ID:</span> {{ $order->shiprocket_shipment_id }}</p>
          @endif
          <a href="https://app.shiprocket.in/orders" target="_blank" class="block w-full text-center mt-3 py-2 bg-gray-50 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-100 transition-colors border border-gray-200">
            View in Shiprocket
          </a>
        </div>
      @else
        <form action="{{ route('admin.orders.shiprocket', $order) }}" method="POST">
          @csrf
          <button type="submit" class="w-full py-2.5 bg-[#7367F0] text-white rounded-xl text-sm font-bold hover:bg-[#5E50EE] transition-colors flex items-center justify-center gap-2">
            Send to Shiprocket
          </button>
        </form>
        <p class="text-[10px] text-gray-400 mt-2 text-center">Creates an ad-hoc order in your Shiprocket account.</p>
      @endif
    </div>
    @endif

    {{-- TRACKING DISPLAY (when already shipped) --}}
    @if($order->tracking_url || $order->tracking_number)
    <div class="bg-indigo-50 border border-indigo-200 rounded-2xl p-5">
      <div class="flex items-center gap-2 mb-3">
        <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
        <h3 class="text-sm font-bold text-indigo-800">Tracking Info</h3>
      </div>
      @if($order->courier_partner)
        <p class="text-xs text-indigo-700 mb-1"><span class="font-bold">Courier:</span> {{ $order->courier_partner }}</p>
      @endif
      @if($order->tracking_number)
        <p class="text-xs text-indigo-700 mb-2"><span class="font-bold">AWB:</span> <span class="font-mono">{{ $order->tracking_number }}</span></p>
      @endif
      @if($order->tracking_url)
        <a href="{{ $order->tracking_url }}" target="_blank"
           class="inline-flex items-center gap-2 w-full justify-center py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition-colors">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
          Open Tracking Page
        </a>
      @endif
    </div>
    @endif

    {{-- CUSTOMER --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4">Customer</h2>
      @if($order->user)
        <div class="flex items-center gap-3 mb-4 pb-4 border-b border-gray-100">
          <div class="w-10 h-10 bg-gray-900 text-white rounded-full flex items-center justify-center font-bold text-sm">
            {{ strtoupper(substr($order->user->name,0,1)) }}
          </div>
          <div>
            <p class="font-semibold text-gray-900">{{ $order->user->name }}</p>
            <p class="text-xs text-gray-400">Customer Account</p>
          </div>
        </div>
      @endif
      @if($shipping)
        <div class="space-y-1.5 text-sm">
          <div class="font-semibold text-gray-900">{{ $shipping->name }}</div>
          <a href="mailto:{{ $shipping->email }}" class="text-blue-600 hover:underline text-xs block">{{ $shipping->email }}</a>
          <a href="tel:{{ $shipping->phone }}" class="text-gray-600 text-xs block">{{ $shipping->phone }}</a>
        </div>
      @endif
    </div>

    {{-- SHIPPING ADDRESS --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-3">Shipping Address</h2>
      @if($shipping)
        <address class="text-sm text-gray-700 not-italic leading-relaxed">
          <span class="font-semibold">{{ $shipping->name }}</span><br>
          {{ $shipping->address_line1 }}<br>
          @if($shipping->address_line2) {{ $shipping->address_line2 }}<br> @endif
          {{ $shipping->city }}, {{ $shipping->state }} — {{ $shipping->zip_code }}<br>
          <span class="text-gray-500">India</span>
        </address>
      @else
        <p class="text-sm text-gray-400">No address on file.</p>
      @endif
    </div>

    {{-- BILLING ADDRESS --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
      <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-3">Billing Address</h2>
      @if($billing && $billing->id !== $shipping?->id)
        <address class="text-sm text-gray-700 not-italic leading-relaxed">
          <span class="font-semibold">{{ $billing->name }}</span><br>
          {{ $billing->address_line1 }}<br>
          @if($billing->address_line2) {{ $billing->address_line2 }}<br> @endif
          {{ $billing->city }}, {{ $billing->state }} — {{ $billing->zip_code }}
        </address>
      @else
        <p class="text-sm text-gray-500 italic">Same as shipping address.</p>
      @endif
      
      @if($order->ip_address)
      <div class="mt-4 pt-4 border-t border-gray-100">
        <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Order Placed From</h2>
        <div class="text-sm text-gray-900 font-medium">
            @if($order->placed_from_city || $order->placed_from_state || $order->placed_from_country)
                {{ collect([$order->placed_from_city, $order->placed_from_state, $order->placed_from_country])->filter()->join(', ') }}
            @else
                Unknown Location
            @endif
        </div>
        <div class="text-xs text-gray-500 mt-0.5">IP: {{ $order->ip_address }}</div>
      </div>
      @endif
    </div>

  </div>
</div>
</div>

<script>
function toggleTracking(status) {
  const fields = document.getElementById('trackingFields');
  if (status === 'shipped') {
    fields.classList.remove('hidden');
  } else {
    fields.classList.add('hidden');
  }
}
</script>
@endsection
