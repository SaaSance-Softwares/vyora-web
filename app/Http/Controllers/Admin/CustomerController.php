<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CustomersExport;

class CustomerController extends Controller
{
    /**
     * Display a listing of the customers.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $segment = $request->input('segment', 'all');
        $provider = $request->input('provider');

        $baseQuery = User::where(function ($q) {
            $q->whereIn('role', ['customer', 'user'])->orWhereNull('role')->orWhere('role', '');
        });

        $query = (clone $baseQuery)
            ->with(['addresses'])
            ->withCount('orders')
            ->withSum('orders', 'total_amount')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($provider, function ($query, $provider) {
                if ($provider === 'email') {
                    $query->whereNull('provider');
                } else {
                    $query->where('provider', $provider);
                }
            })
            ->when($segment === 'repeat', function ($query) {
                $query->has('orders', '>=', 2);
            })
            ->when($segment === 'single', function ($query) {
                $query->has('orders', '=', 1);
            })
            ->when($segment === 'none', function ($query) {
                $query->doesntHave('orders');
            });

        $customers = $query->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'all' => (clone $baseQuery)->count(),
            'repeat' => (clone $baseQuery)->has('orders', '>=', 2)->count(),
            'single' => (clone $baseQuery)->has('orders', '=', 1)->count(),
            'none' => (clone $baseQuery)->doesntHave('orders')->count(),
        ];

        $kpis = [
            'total_customers' => $stats['all'],
            'new_this_month' => (clone $baseQuery)->where('created_at', '>=', now()->startOfMonth())->count(),
            'repeat_buyers' => $stats['repeat'],
            'with_phone' => (clone $baseQuery)->whereNotNull('phone')->where('phone', '!=', '')->count(),
            'total_ltv' => (float) \App\Models\Order::whereNotIn('status', ['cancelled', 'refunded'])->sum('total_amount'),
        ];

        return view('admin.customers.index', [
            'customers' => $customers,
            'filters' => $request->only('search', 'segment', 'provider'),
            'stats' => $stats,
            'kpis' => $kpis,
        ]);
    }

    /**
     * Display the specified customer details.
     */
    public function show($id)
    {
        $customer = User::with([
            'orders' => function ($query) {
                $query->latest();
            },
            'orders.items.product.images',
            'orders.posLocation',
            'addresses',
        ])->findOrFail($id);

        $validOrders = $customer->orders->whereNotIn('status', ['cancelled', 'refunded']);
        $customer->total_spent = (float) $validOrders->sum('total_amount');
        $customer->average_order_value = $validOrders->count() > 0
            ? round($customer->total_spent / $validOrders->count(), 2)
            : 0;

        $returns = \App\Models\ReturnRequest::with(['order', 'items'])
            ->where('user_id', $customer->id)
            ->latest()
            ->get();

        $reviews = \App\Models\Review::with(['product'])
            ->where('user_id', $customer->id)
            ->latest()
            ->get();

        $kpis = [
            'total_spent' => $customer->total_spent,
            'total_refunded' => (float) $customer->orders->sum('amount_refunded'),
            'total_orders' => $customer->orders->count(),
            'delivered_orders' => $customer->orders->where('status', 'delivered')->count(),
            'cancelled_orders' => $customer->orders->where('status', 'cancelled')->count(),
            'aov' => $customer->average_order_value,
            'last_order_at' => $customer->orders->first()?->created_at,
            'returns_count' => $returns->count(),
            'reviews_count' => $reviews->count(),
        ];

        return view('admin.customers.show', [
            'customer' => $customer,
            'returns' => $returns,
            'reviews' => $reviews,
            'kpis' => $kpis,
        ]);
    }
    /**
     * Export customers data.
     */
    public function export(Request $request)
    {
        $format = $request->input('format', 'csv');

        if ($format === 'excel') {
            return Excel::download(new CustomersExport, 'customers_'.date('Y_m_d_H_i').'.xlsx');
        }

        return Excel::download(new CustomersExport, 'customers_'.date('Y_m_d_H_i').'.csv');
    }
}
