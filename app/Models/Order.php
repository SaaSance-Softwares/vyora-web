<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($order) {
            if (! $order->uuid) {
                $order->uuid = (string) Str::uuid();
            }
            if (! $order->order_number) {
                $order->order_number = 'ORD-'.strtoupper(Str::random(8));
            }
        });

        static::saved(function ($order) {
            // Automatically sync 'order_status_id' when 'status' string is changed by API
            if ($order->wasChanged('status') || $order->wasRecentlyCreated) {
                $expectedStatus = \App\Models\OrderStatus::whereRaw('LOWER(name) = ?', [strtolower($order->status)])
                    ->with(['smsTemplate', 'emailTemplate', 'whatsappTemplate'])
                    ->first();

                if ($expectedStatus && $order->order_status_id != $expectedStatus->id) {
                    Order::withoutEvents(function () use ($order, $expectedStatus) {
                        $order->update(['order_status_id' => $expectedStatus->id]);
                    });

                    // Fire the dynamic templates linked to this OrderStatus
                    $notifier = new class {
                        use \App\Traits\OrderStatusNotificationTrait;
                    };
                    $notifier->fireOrderStatusNotifications($order, $expectedStatus);
                }
            }

            if ($order->wasChanged(['status', 'delivered_at'])) {
                try {
                    app(\App\Services\ReferralService::class)->handleOrderStateChange($order);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Referral order hook failed: '.$e->getMessage());
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Relations */
    /* ------------------------------------------------------------------ */

    public function returnRequests()
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingAddress()
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    public function billingAddress()
    {
        return $this->belongsTo(Address::class, 'billing_address_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function posLocation()
    {
        return $this->belongsTo(PosLocation::class, 'pos_location_id');
    }

    public function orderStatus()
    {
        return $this->belongsTo(OrderStatus::class, 'order_status_id');
    }

    /* ------------------------------------------------------------------ */
    /*  Accessors */
    /* ------------------------------------------------------------------ */

    /**
     * Subtotal = sum of all item totals (before shipping/tax/discount).
     */
    public function getSubtotalAttribute(): float
    {
        return $this->items->sum(function ($item) {
            return $item->price * $item->quantity;
        });
    }

    /**
     * Hide incomplete tracking URLs (e.g. "https://courierupdates.com/?awb=" with no AWB).
     */
    public function getTrackingUrlAttribute($value): ?string
    {
        if (empty($value) || str_ends_with(trim($value), '=')) {
            return null;
        }

        return $value;
    }

    /**
     * Normalize empty tracking numbers to null.
     */
    public function getTrackingNumberAttribute($value): ?string
    {
        if (empty($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }

    /**
     * Whether the order has tracking info.
     */
    public function getHasTrackingAttribute(): bool
    {
        return ! empty($this->tracking_url) || ! empty($this->tracking_number);
    }

    /**
     * Human-readable order status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
            default => ucfirst($this->status),
        };
    }

    /**
     * Timeline steps for display.
     */
    public function getTimelineAttribute(): array
    {
        $steps = [
            ['key' => 'pending',    'label' => 'Order Placed',   'icon' => 'shopping-bag'],
            ['key' => 'processing', 'label' => 'Confirmed',      'icon' => 'check-circle'],
            ['key' => 'shipped',    'label' => 'Shipped',        'icon' => 'truck'],
            ['key' => 'delivered',  'label' => 'Delivered',      'icon' => 'home'],
        ];

        $order = ['pending', 'processing', 'shipped', 'delivered'];
        $currentIdx = array_search($this->status, $order);
        if ($currentIdx === false) {
            $currentIdx = -1;
        }

        foreach ($steps as $i => &$step) {
            $step['done'] = $i <= $currentIdx;
            $step['current'] = $i === $currentIdx;
        }

        return $steps;
    }
}
