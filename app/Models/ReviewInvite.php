<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewInvite extends Model
{
    protected $fillable = [
        'order_id',
        'token',
        'expires_at',
        'sent_at',
        'completed_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isUsable(): bool
    {
        return ! $this->isExpired()
            && ! $this->isCompleted()
            && $this->order !== null
            && $this->order->status === 'delivered';
    }
}
