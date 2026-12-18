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
            Cache::forget('theme_settings_all');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function isSensitiveKey(string $key): bool
    {
        $k = strtolower($key);

        foreach (['secret', 'password', 'smtp_pass', 'token', 'api_key', 'access_key', 'signing_key', 'encryption_key', 'app_key', 'key_id', 'key_secret', 'private_key', 'client_id', 'auth_sid', 'account_sid', 'webhook', 'salt', 'credential', 'license'] as $needle) {
            if (str_contains($k, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the store's configured currency code and symbol.
     *
     * @return array{code: string, symbol: string}
     */
    public static function storeCurrency(): array
    {
        $rows = static::where('group', 'general')
            ->whereIn('key', ['default_currency', 'currency_symbol'])
            ->pluck('value', 'key');

        $code = strtoupper(trim((string) ($rows['default_currency'] ?? 'INR'))) ?: 'INR';
        $symbolMap = [
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹',
            'AUD' => 'A$', 'CAD' => 'C$', 'SGD' => 'S$', 'AED' => 'د.إ',
            'SAR' => '﷼', 'JPY' => '¥', 'CHF' => 'CHF', 'NZD' => 'NZ$',
            'MYR' => 'RM', 'ZAR' => 'R',
        ];
        $symbol = trim((string) ($rows['currency_symbol'] ?? '')) ?: ($symbolMap[$code] ?? '$');

        return ['code' => $code, 'symbol' => $symbol];
    }

    /**
     * Convert a decimal currency amount into gateway minor units (e.g. cents/paise).
     */
    public static function toMinorUnits(float $amount, string $currencyCode): int
    {
        $zeroDecimal = ['JPY', 'KRW', 'VND', 'BIF', 'CLP', 'DJF', 'GNF', 'KMF', 'MGA', 'PYG', 'RWF', 'UGX', 'VUV', 'XAF', 'XOF', 'XPF'];
        $multiplier = in_array(strtoupper($currencyCode), $zeroDecimal, true) ? 1 : 100;

        return (int) round($amount * $multiplier);
    }

    /**
     * Format a decimal currency amount for gateways expecting string amounts (e.g. PayPal).
     */
    public static function formatGatewayDecimal(float $amount, string $currencyCode): string
    {
        $zeroDecimal = ['JPY', 'KRW', 'VND', 'HUF', 'TWD'];
        $decimals = in_array(strtoupper($currencyCode), $zeroDecimal, true) ? 0 : 2;

        return number_format($amount, $decimals, '.', '');
    }
}
