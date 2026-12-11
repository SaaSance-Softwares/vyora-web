<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralClick extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'referrer_id',
        'ip_hash',
        'user_agent_hash',
        'landing_url',
        'session_id',
        'converted_order_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function referrer()
    {
        return $this->belongsTo(Referrer::class);
    }

    public function convertedOrder()
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }
}
