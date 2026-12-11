<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralRedemption extends Model
{
    protected $fillable = [
        'referrer_id',
        'amount',
        'reward_type',
        'payout_method',
        'payout_details',
        'gift_card_id',
        'coupon_id',
        'reward_code',
        'utr_reference',
        'status',
        'admin_notes',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'payout_details' => 'array',
        'processed_at' => 'datetime',
    ];

    public function referrer()
    {
        return $this->belongsTo(Referrer::class);
    }

    public function giftCard()
    {
        return $this->belongsTo(GiftCard::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
