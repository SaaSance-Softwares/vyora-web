<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralCommission extends Model
{
    protected $fillable = [
        'referrer_id',
        'order_id',
        'referred_user_id',
        'order_net_amount',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'status',
        'delivered_at',
        'eligible_at',
        'unlocked_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'order_net_amount' => 'float',
        'commission_rate' => 'float',
        'commission_amount' => 'float',
        'delivered_at' => 'datetime',
        'eligible_at' => 'datetime',
        'unlocked_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function referrer()
    {
        return $this->belongsTo(Referrer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }
}
