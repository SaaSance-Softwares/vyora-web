<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnRequestController extends Controller
{
        public function create()
    {
        return view('admin.returns.create');
    }

            public function searchOrder(Request $request)
    {
        $q = $request->q;
        if (!$q) {
            return response()->json([]);
        }

        $orders = \App\Models\Order::with([
            'items.product.images', 
            'items.product.skus.size', 
            'items.product.skus.color', 
            'items.sku.color', 
            'items.sku.size', 
            'user', 
            'returnRequests.items'
        ])
            ->where('order_number', 'like', "%{$q}%")
            ->orWhere('id', $q)
            ->limit(10)
            ->get();

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'type' => 'required|in:return,exchange',
            'reason' => 'required|string',
            'comments' => 'nullable|string',
            'fee_deducted' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,approved,received,completed',
            'items' => 'required|array',
            'items.*.order_item_id' => 'required|exists:order_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.exchange_variant_id' => 'nullable|exists:skus,id'
        ]);

        $order = \App\Models\Order::findOrFail($request->order_id);

        DB::beginTransaction();
        try {
            $returnRequest = new ReturnRequest();
            $returnRequest->uuid = \Illuminate\Support\Str::uuid();
            $returnRequest->order_id = $order->id;
            $returnRequest->user_id = $order->user_id;
            $returnRequest->type = $request->type;
            $returnRequest->reason = $request->reason;
            $returnRequest->comments = $request->comments;
            $returnRequest->status = $request->status;
            
            // Allow admin to waive fees
            if ($request->filled('fee_deducted')) {
                $returnRequest->fee_deducted = $request->fee_deducted;
            } else {
                $returnRequest->fee_deducted = 0;
            }

            // Since it's done by admin, we can auto-approve or set payment status based on what admin chooses
            // For now, if fee > 0 and status is completed, assume paid. Otherwise pending.
            if ($returnRequest->fee_deducted > 0) {
                $returnRequest->payment_status = $request->status === 'completed' ? 'paid' : 'pending';
            }

            if ($request->status === 'approved') $returnRequest->approved_at = now();
            elseif ($request->status === 'received') $returnRequest->received_at = now();
            elseif ($request->status === 'completed') {
                $returnRequest->approved_at = now();
                $returnRequest->received_at = now();
                $returnRequest->completed_at = now();
            }

            $returnRequest->save();

            foreach ($request->items as $itemData) {
                $returnItem = new \App\Models\ReturnRequestItem();
                $returnItem->return_request_id = $returnRequest->id;
                $returnItem->order_item_id = $itemData['order_item_id'];
                $returnItem->quantity = $itemData['quantity'];
                
                if ($request->type === 'exchange' && !empty($itemData['exchange_variant_id'])) {
                    $returnItem->exchange_variant_id = $itemData['exchange_variant_id'];
                }
                
                $returnItem->save();
                
                if ($request->status === 'completed') {
                    $orderItem = \App\Models\OrderItem::find($itemData['order_item_id']);
                    if ($orderItem) {
                        $orderItem->returned_quantity = ($orderItem->returned_quantity ?? 0) + $itemData['quantity'];
                        $orderItem->save();
                        
                        // Restock original item
                        DB::table('skus')->where('id', $orderItem->sku_id)->increment('stock', $itemData['quantity']);
                        
                        // If exchange, deduct new item stock
                        if ($request->type === 'exchange' && !empty($itemData['exchange_variant_id'])) {
                            DB::table('skus')->where('id', $itemData['exchange_variant_id'])->decrement('stock', $itemData['quantity']);
                        }
                    }
                }
            }
            
            DB::commit();
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'id' => $returnRequest->id]);
            }
            
            return redirect()->route('admin.returns.show', $returnRequest->id)
                             ->with('success', 'Request created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function index(Request $request)
    {
        $query = ReturnRequest::with([
            'order.shippingAddress',
            'user',
            'items.orderItem.product.images',
            'items.orderItem.sku',
            'items.exchangeVariant',
        ])->withCount('items');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('type') && in_array($request->type, ['return', 'exchange'], true)) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('uuid', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('payment_id', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->input('export') === 'csv') {
            $exportRows = (clone $query)->latest()->limit(5000)->get();
            $filename = 'returns-' . now()->format('Y-m-d-His') . '.csv';

            return response()->streamDownload(function () use ($exportRows) {
                $out = fopen('php://output', 'w');
                \App\Support\CsvHelper::putCsv($out, [
                    'RMA UUID', 'Order Number', 'Type', 'Status', 'Customer Name', 'Email',
                    'Items Count', 'Reason', 'Fee Deducted', 'Refund Amount', 'Fee Payment Status',
                    'Requested At', 'Approved At', 'Received At', 'Completed At',
                ]);
                foreach ($exportRows as $r) {
                    \App\Support\CsvHelper::putCsv($out, [
                        $r->uuid,
                        $r->order?->order_number ?? 'N/A',
                        strtoupper($r->type),
                        $r->status,
                        $r->user?->name ?? $r->order?->shippingAddress?->name ?? 'Guest',
                        $r->user?->email ?? $r->order?->shippingAddress?->email ?? '',
                        $r->items_count,
                        $r->reason,
                        $r->fee_deducted,
                        $r->refund_amount,
                        $r->payment_status,
                        $r->created_at?->format('Y-m-d H:i:s'),
                        $r->approved_at?->format('Y-m-d H:i:s'),
                        $r->received_at?->format('Y-m-d H:i:s'),
                        $r->completed_at?->format('Y-m-d H:i:s'),
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $returns = $query->latest()->paginate(20)->withQueryString();

        $statusCounts = ReturnRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats = [
            'all' => array_sum($statusCounts),
            'pending' => $statusCounts['pending'] ?? 0,
            'approved' => $statusCounts['approved'] ?? 0,
            'received' => $statusCounts['received'] ?? 0,
            'completed' => $statusCounts['completed'] ?? 0,
            'rejected' => $statusCounts['rejected'] ?? 0,
        ];

        $kpis = [
            'total_requests' => $stats['all'],
            'today_requests' => ReturnRequest::whereDate('created_at', today())->count(),
            'action_required' => $stats['pending'] + $stats['approved'],
            'return_count' => ReturnRequest::where('type', 'return')->count(),
            'exchange_count' => ReturnRequest::where('type', 'exchange')->count(),
            'total_refunded' => (float) ReturnRequest::where('status', 'completed')->sum('refund_amount'),
            'total_fees' => (float) ReturnRequest::sum('fee_deducted'),
        ];

        return view('admin.returns.index', compact('returns', 'stats', 'kpis'));
    }

    public function show($id)
    {
        $returnRequest = ReturnRequest::with(['order.items', 'user', 'items.orderItem.product'])->findOrFail($id);
        return view('admin.returns.show', compact('returnRequest'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,received,completed',
            'refund_amount' => 'nullable|numeric|min:0',
            'gift_card_refund_amount' => 'nullable|numeric|min:0',
        ]);

        $returnRequest = ReturnRequest::with('items.orderItem')->findOrFail($id);
        
        DB::beginTransaction();
        try {
            $oldStatus = $returnRequest->status;
            $returnRequest->status = $request->status;

            if ($request->status !== $oldStatus) {
                if ($request->status === 'approved') $returnRequest->approved_at = now();
                elseif ($request->status === 'rejected') $returnRequest->rejected_at = now();
                elseif ($request->status === 'received') $returnRequest->received_at = now();
                elseif ($request->status === 'completed') $returnRequest->completed_at = now();
            }

            if ($request->status === 'completed' && $oldStatus !== 'completed') {
                $order = $returnRequest->order;

                // If it's a return, update amount refunded, gift card credit back, returned quantities, stock, and order status
                if ($returnRequest->type === 'return') {
                    $refundAmount = (float) $request->input('refund_amount', 0);
                    $giftCardRefundRequested = (float) $request->input('gift_card_refund_amount', 0);

                    if ($order && $giftCardRefundRequested > 0) {
                        $creditedToCard = app(\App\Services\GiftCardService::class)
                            ->refundToCardForOrder($order, $giftCardRefundRequested, auth()->id());
                    }

                    $returnRequest->refund_amount = $refundAmount;

                    // Update returned quantity on items and restock inventory
                    foreach ($returnRequest->items as $item) {
                        $orderItem = $item->orderItem;
                        if ($orderItem) {
                            $orderItem->returned_quantity = ($orderItem->returned_quantity ?? 0) + $item->quantity;
                            $orderItem->save();

                            DB::table('skus')->where('id', $orderItem->sku_id)->increment('stock', $item->quantity);
                        }
                    }

                    if ($order) {
                        $order->load('items');
                        $totalOrdered = (int) $order->items->sum('quantity');
                        $totalReturned = (int) $order->items->sum(fn ($i) => (int) ($i->returned_quantity ?? 0));
                        $hasPartialStatus = \App\Models\OrderStatus::whereRaw('LOWER(name) = ?', ['partially returned'])->exists();

                        $order->amount_refunded = ($order->amount_refunded ?? 0) + $refundAmount;
                        $order->balance_due = max(0, $order->total_amount - $order->amount_paid - $order->amount_refunded);
                        $order->status = ($totalOrdered > 0 && $totalReturned < $totalOrdered && $hasPartialStatus)
                            ? 'partially returned'
                            : 'returned';
                        if ($order->amount_paid > 0 && $order->amount_refunded >= $order->amount_paid) {
                            $order->payment_status = 'refunded';
                        }
                        $order->save();
                    }
                } elseif ($returnRequest->type === 'exchange' && $order) {
                    $order->status = 'exchanged';
                    $order->save();
                }
            }

            $returnRequest->save();

            // Here we would ideally trigger `fireReturnRequestNotifications($returnRequest, $request->status)` 
            // once templates are created, but for now we simply update status.

            DB::commit();
            return redirect()->back()->with('success', 'Return Request updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error updating Return Request: ' . $e->getMessage());
        }
    }
}
