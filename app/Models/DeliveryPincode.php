<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryPincode extends Model
{
    protected $fillable = ['pincode', 'type'];

    /**
     * Determine whether a postal/zip code is serviceable according to allowed & excluded rules.
     */
    public static function isServiceable(string $pincode): bool
    {
        $pin = trim($pincode);
        if ($pin === '') {
            return false;
        }

        $hasAllowed = static::where('type', 'allowed')->exists();
        if ($hasAllowed && ! static::where('type', 'allowed')->where('pincode', $pin)->exists()) {
            return false;
        }

        if (static::where('type', 'excluded')->where('pincode', $pin)->exists()) {
            return false;
        }

        return true;
    }
}
