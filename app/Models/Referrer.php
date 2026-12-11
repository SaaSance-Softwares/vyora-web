<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referrer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'referral_code',
        'code_customized_at',
        'status',
        'commission_type',
        'commission_value',
        'total_clicks',
        'unique_clicks',
        'pending_balance',
        'available_balance',
        'redeemed_balance',
        'invited_at',
        'approved_at',
        'notes',
        'upi_id',
        'bank_account_name',
        'bank_account_number',
        'bank_ifsc',
        'bank_name',
        'mini_store_enabled',
        'store_title',
        'store_bio',
        'avatar_url',
        'banner_url',
        'store_category_ids',
        'store_product_ids',
    ];

    protected $casts = [
        'commission_value' => 'float',
        'total_clicks' => 'integer',
        'unique_clicks' => 'integer',
        'pending_balance' => 'float',
        'available_balance' => 'float',
        'redeemed_balance' => 'float',
        'invited_at' => 'datetime',
        'approved_at' => 'datetime',
        'code_customized_at' => 'datetime',
        'mini_store_enabled' => 'boolean',
        'store_category_ids' => 'array',
        'store_product_ids' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (Referrer $referrer) {
            if ($referrer->isDirty('referral_code') && $referrer->getOriginal('code_customized_at') !== null) {
                throw new \RuntimeException('Referral code is permanently locked and cannot be changed.');
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function clicks()
    {
        return $this->hasMany(ReferralClick::class);
    }

    public function commissions()
    {
        return $this->hasMany(ReferralCommission::class)->latest();
    }

    public function redemptions()
    {
        return $this->hasMany(ReferralRedemption::class)->latest();
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'referrer_id')->latest();
    }

    public function getTrackingUrlAttribute(): string
    {
        return url('/r/'.$this->referral_code);
    }

    public function getMiniStoreUrlAttribute(): string
    {
        return url('/s/'.$this->referral_code);
    }
}
