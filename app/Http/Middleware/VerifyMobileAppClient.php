<?php

namespace App\Http\Middleware;

use App\Models\ThemeSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMobileAppClient
{
    /**
     * Handle an incoming mobile API request.
     * If the client does not send an App Key, it gracefully falls back so the
     * mobile app can run directly against the given domain.
     * When keys are provided, it verifies cryptographic signatures and bundle ID.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientApiKey = $request->header('X-Vyora-App-Key');

        // Permissive Fallback: If no key is embedded in mobile app code, allow domain access
        if (empty($clientApiKey)) {
            return $next($request);
        }

        $settings = ThemeSetting::where('group', 'mobile_app')->pluck('value', 'key');
        $storedApiKey = $settings['api_key'] ?? null;
        $storedSaltKey = $settings['salt_key'] ?? null;
        $buildEnabled = ($settings['build_enabled'] ?? '0') === '1';
        $allowedBundleId = $settings['bundle_id'] ?? null;

        // 1. If key is provided but build is disabled in admin
        if (!$buildEnabled) {
            return response()->json([
                'success' => false,
                'message' => 'Mobile App API access is currently disabled for this store.',
            ], 403);
        }

        // 2. Verify API Key
        if (!empty($storedApiKey) && !hash_equals($storedApiKey, $clientApiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized Mobile Client. Invalid API Key.',
            ], 401);
        }

        // 3. Verify Salt Key Signature if sent
        $clientSignature = $request->header('X-Vyora-Signature');
        $clientTimestamp = $request->header('X-Vyora-Timestamp');
        $clientSaltKey = $request->header('X-Vyora-Salt-Key');

        if (!empty($clientTimestamp) && abs(time() - (int)$clientTimestamp) > 300) {
            return response()->json([
                'success' => false,
                'message' => 'Expired request timestamp.',
            ], 401);
        }

        if (!empty($storedSaltKey)) {
            if (!empty($clientSignature) && !empty($clientTimestamp)) {
                $expectedSignature = hash_hmac('sha256', "$clientApiKey|$clientTimestamp", $storedSaltKey);
                if (!hash_equals($expectedSignature, $clientSignature)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid HMAC cryptographic signature.',
                    ], 401);
                }
            } elseif (!empty($clientSaltKey)) {
                if (!hash_equals($storedSaltKey, $clientSaltKey)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized Salt Key.',
                    ], 401);
                }
            }
        }

        // 4. Verify Bundle ID if configured in store settings
        if (!empty($allowedBundleId)) {
            $clientBundleId = $request->header('X-Vyora-Bundle-Id');
            if (!empty($clientBundleId) && $clientBundleId !== $allowedBundleId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized Application Bundle ID.',
                ], 403);
            }
        }

        return $next($request);
    }
}
