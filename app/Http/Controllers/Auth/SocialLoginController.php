<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ThemeSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SocialLoginController extends Controller
{
    private $supportedProviders = ['google', 'facebook', 'apple', 'github', 'snapchat'];

    public function redirect($provider)
    {
        if (!in_array($provider, $this->supportedProviders)) {
            abort(404);
        }

        $this->configureProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback($provider)
    {
        if (!in_array($provider, $this->supportedProviders)) {
            abort(404);
        }

        $this->configureProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Social Login Error ({$provider}): " . $e->getMessage());
            return redirect('/login')->withErrors(['email' => 'Social Login Failed. Please try again or use another method.']);
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        // If user doesn't exist, OR user exists but hasn't consented or has no phone number yet
        if (!$user || !$user->has_consented_to_terms || empty($user->phone)) {
            $pending = [
                'id' => $user ? $user->id : null,
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $socialUser->getEmail(),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
            ];
            
            $payload = Crypt::encryptString(json_encode($pending));
            return redirect()->route('social.consent.show', ['payload' => $payload]);
        }

        Auth::login($user);
        request()->session()->regenerate();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->view('auth.social-callback', [
            'token' => $token,
            'user' => $user
        ]);
    }

    public function showConsent(\Illuminate\Http\Request $request)
    {
        if (!$request->has('payload')) {
            return redirect('/login');
        }
        
        try {
            $pending = json_decode(Crypt::decryptString($request->payload), true);
        } catch (\Exception $e) {
            return redirect('/login');
        }

        $existingUser = !empty($pending['id']) ? User::find($pending['id']) : null;
        $existingCountryCode = '+91';
        $existingLocalPhone = '';

        if (!empty($existingUser?->phone)) {
            $rawPhone = trim($existingUser->phone);
            $knownCodes = ['+971', '+966', '+91', '+44', '+61', '+65', '+49', '+33', '+81', '+1'];
            $matchedCode = null;
            foreach ($knownCodes as $code) {
                if (str_starts_with($rawPhone, $code)) {
                    $matchedCode = $code;
                    break;
                }
            }

            if ($matchedCode !== null) {
                $existingCountryCode = $matchedCode;
                $existingLocalPhone = preg_replace('/\D/', '', substr($rawPhone, strlen($matchedCode)));
            } elseif (preg_match('/^(\+\d{1,4})\s+(.+)$/', $rawPhone, $m)) {
                $existingCountryCode = $m[1];
                $existingLocalPhone = preg_replace('/\D/', '', $m[2]);
            } else {
                $existingLocalPhone = preg_replace('/\D/', '', $rawPhone);
            }
        }

        return view('auth.social-consent', [
            'payload' => $request->payload,
            'existingCountryCode' => $existingCountryCode,
            'existingPhone' => $existingLocalPhone,
            'alreadyConsentedTerms' => (bool) ($existingUser?->has_consented_to_terms ?? false),
            'whatsappOtpEnabled' => app(\App\Services\WhatsAppService::class)->isWhatsAppOtpEnabled(),
        ]);
    }

    public function sendConsentOtp(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'payload' => 'required|string',
        ]);

        try {
            $pending = json_decode(Crypt::decryptString($request->payload), true);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Invalid session. Please log in again.'], 422);
        }

        if (! app(\App\Services\WhatsAppService::class)->isWhatsAppOtpEnabled()) {
            return response()->json(['requires_otp' => false]);
        }

        $countryCode = trim((string) $request->input('country_code', '+91'));
        $localDigits = preg_replace('/\D/', '', (string) $request->input('phone_number', ''));
        $fullPhone = $countryCode . $localDigits;

        $request->merge([
            'country_code' => $countryCode,
            'phone_number' => $localDigits,
            'phone' => $fullPhone,
        ]);

        $request->validate([
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phone_number' => ['required', 'digits_between:7,15'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($pending['id'] ?? null),
            ],
            'has_consented_to_terms' => 'required|accepted',
        ], [
            'phone_number.digits_between' => 'Please enter a valid phone number (7 to 15 digits).',
            'phone.unique' => 'This phone number is already registered with another account.',
        ]);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'social_consent_otp_' . preg_replace('/[^0-9]/', '', $fullPhone);

        \Illuminate\Support\Facades\Cache::put($cacheKey, [
            'otp' => $otp,
            'attempts' => 0,
        ], now()->addMinutes(10));

        try {
            $sent = app(\App\Services\WhatsAppService::class)->sendOtpWhatsApp($fullPhone, $otp);
            if (! $sent) {
                return response()->json(['error' => 'Failed to send OTP via WhatsApp. Please try again.'], 500);
            }
        } catch (\Exception $e) {
            \Log::error('Social Consent WhatsApp OTP Error: ' . $e->getMessage());

            return response()->json(['error' => 'Failed to send OTP. Please try again later.'], 500);
        }

        return response()->json([
            'success' => true,
            'requires_otp' => true,
            'message' => 'OTP sent to your WhatsApp number.',
        ]);
    }

    public function processConsent(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'payload' => 'required|string',
        ]);

        try {
            $pending = json_decode(Crypt::decryptString($request->payload), true);
        } catch (\Exception $e) {
            return redirect('/login');
        }

        $countryCode = trim((string) $request->input('country_code', '+91'));
        $localDigits = preg_replace('/\D/', '', (string) $request->input('phone_number', ''));
        $fullPhone = $countryCode . $localDigits;

        $request->merge([
            'country_code' => $countryCode,
            'phone_number' => $localDigits,
            'phone' => $fullPhone,
        ]);

        $request->validate([
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phone_number' => ['required', 'digits_between:7,15'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($pending['id'] ?? null),
            ],
            'has_consented_to_terms' => 'required|accepted',
            'has_consented_to_marketing' => 'nullable|boolean',
        ], [
            'phone_number.digits_between' => 'Please enter a valid phone number (7 to 15 digits).',
            'phone.unique' => 'This phone number is already registered with another account.',
        ]);

        if (app(\App\Services\WhatsAppService::class)->isWhatsAppOtpEnabled()) {
            $request->validate([
                'otp' => ['required', 'string', 'size:6'],
            ], [
                'otp.required' => 'Please enter the 6-digit WhatsApp OTP.',
                'otp.size' => 'OTP must be 6 digits.',
            ]);

            $cacheKey = 'social_consent_otp_' . preg_replace('/[^0-9]/', '', $fullPhone);
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);

            if (! $cached || (string) $cached['otp'] !== (string) $request->input('otp')) {
                if ($cached) {
                    $attempts = ($cached['attempts'] ?? 0) + 1;
                    if ($attempts >= 3) {
                        \Illuminate\Support\Facades\Cache::forget($cacheKey);

                        return back()->withInput()->withErrors(['otp' => 'Maximum OTP attempts reached. Please request a new OTP.']);
                    }
                    $cached['attempts'] = $attempts;
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $cached, now()->addMinutes(10));
                }

                return back()->withInput()->withErrors(['otp' => 'Invalid or expired WhatsApp OTP.']);
            }

            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }

        $marketingConsented = $request->boolean('has_consented_to_marketing');

        if (!empty($pending['id'])) {
            $user = User::findOrFail($pending['id']);
            $user->update([
                'phone' => $fullPhone,
                'has_consented_to_terms' => 1,
                'has_consented_to_marketing' => $marketingConsented ? 1 : 0,
                'marketing_preferences' => $marketingConsented ? ['whatsapp' => true, 'email' => true] : [],
                'marketing_consent_timestamp' => $marketingConsented ? now() : $user->marketing_consent_timestamp,
                'marketing_consent_ip_address' => $marketingConsented ? $request->ip() : $user->marketing_consent_ip_address,
                'consent_timestamp' => $user->consent_timestamp ?? now(),
                'consent_ip_address' => $user->consent_ip_address ?? $request->ip(),
                'provider' => $pending['provider'] ?? null,
                'provider_id' => $pending['provider_id'] ?? null,
            ]);
        } else {
            $user = User::create([
                'name' => $pending['name'],
                'email' => $pending['email'],
                'phone' => $fullPhone,
                'password' => Hash::make(Str::random(24)),
                'email_verified_at' => now(),
                'has_consented_to_terms' => 1,
                'has_consented_to_marketing' => $marketingConsented ? 1 : 0,
                'marketing_preferences' => $marketingConsented ? ['whatsapp' => true, 'email' => true] : [],
                'marketing_consent_timestamp' => $marketingConsented ? now() : null,
                'marketing_consent_ip_address' => $marketingConsented ? $request->ip() : null,
                'consent_timestamp' => now(),
                'consent_ip_address' => $request->ip(),
                'registration_ip' => $request->ip(),
                'provider' => $pending['provider'] ?? null,
                'provider_id' => $pending['provider_id'] ?? null,
            ]);

            try {
                Mail::to($user->email)->send(new \App\Mail\WelcomeEmail($user));
            } catch (\Exception $e) {
                \Log::error('Failed to send Welcome Email for Social Login: '.$e->getMessage());
            }
        }

        Auth::login($user);
        request()->session()->regenerate();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->view('auth.social-callback', [
            'token' => $token,
            'user' => $user
        ]);
    }

    private function configureProvider($provider)
    {
        $group = "integration.{$provider}-login";
        
        $enabled = ThemeSetting::where('group', $group)->where('key', 'enabled')->value('value');
        if ($enabled !== '1') {
            abort(403, ucfirst($provider) . ' login is not enabled on this store.');
        }

        $clientId = ThemeSetting::where('group', $group)->where('key', 'client_id')->value('value');
        $clientSecret = ThemeSetting::where('group', $group)->where('key', 'client_secret')->value('value');

        if (!$clientId || !$clientSecret) {
            abort(500, ucfirst($provider) . ' credentials are not configured properly.');
        }

        $config = [
            'client_id' => trim(Crypt::decryptString($clientId)),
            'client_secret' => trim(Crypt::decryptString($clientSecret)),
            'redirect' => url("/auth/{$provider}/callback"),
        ];

        if ($provider === 'apple') {
            $teamId = ThemeSetting::where('group', $group)->where('key', 'team_id')->value('value');
            $keyId = ThemeSetting::where('group', $group)->where('key', 'key_id')->value('value');
            $privateKey = ThemeSetting::where('group', $group)->where('key', 'private_key')->value('value');

            $config['team_id'] = $teamId ? Crypt::decryptString($teamId) : '';
            $config['key_id'] = $keyId ? Crypt::decryptString($keyId) : '';
            $config['private_key'] = $privateKey ? Crypt::decryptString($privateKey) : '';
        }

        config(["services.{$provider}" => $config]);
    }
}
