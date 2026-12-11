<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ThemeSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        $clearCache = static function () {
            Cache::forget('storefront_app_blade_settings');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function isSensitiveKey(string $key): bool
    {
        $k = strtolower($key);

        foreach (['secret', 'password', 'token', 'api_key', 'key_id', 'key_secret', 'private_key', 'auth_sid', 'account_sid', 'webhook', 'salt', 'credential', 'license'] as $needle) {
            if (str_contains($k, $needle)) {
                return true;
            }
        }

        return false;
    }
}
