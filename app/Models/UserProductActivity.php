<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProductActivity extends Model
{
    protected $guarded = [];

    protected $casts = [
        'added_to_cart' => 'boolean',
        'purchased' => 'boolean',
        'last_viewed_at' => 'datetime',
        'cart_added_at' => 'datetime',
        'purchased_at' => 'datetime',
        'whatsapp_notified_at' => 'datetime',
        'meta_event_triggered_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function sku()
    {
        return $this->belongsTo(Sku::class);
    }
}
