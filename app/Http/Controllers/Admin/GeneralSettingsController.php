<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ThemeSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeneralSettingsController extends Controller
{
    const GROUP = 'general';

    const KEYS = [
        'store_name',
        'store_email',
        'support_email',
        'support_phone',
        'whatsapp_number',
        'store_address',
        'default_currency',
        'currency_symbol',
        'time_zone',
        'date_format',
        'weight_unit',
        'length_unit',
        'social_instagram',
        'social_facebook',
        'social_twitter',
        'social_youtube',
        'social_tiktok',
        'social_pinterest',
        'social_whatsapp',
        'social_arattai',
        'social_linkedin',
        'social_custom_links',
        'business_name',
        'tax_id',
        'gst_registered_state',
        'customer_support_hours',
        'store_description',
        'cookie_widget_position',
        'cookie_widget_color',
    ];

    public const GST_STATE_CODE_MAP = [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu',
        '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh',
        '38' => 'Ladakh',
    ];

    public static function detectStateFromGstin(?string $gstin): ?string
    {
        $clean = strtoupper(trim((string) $gstin));
        if (strlen($clean) >= 2) {
            $code = substr($clean, 0, 2);
            if (isset(self::GST_STATE_CODE_MAP[$code])) {
                return self::GST_STATE_CODE_MAP[$code];
            }
        }
        return null;
    }

    public function index()
    {
        // Load general settings
        $rows = ThemeSetting::where('group', self::GROUP)->get()->keyBy('key');
        $settings = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $rows->get($k)?->value ?? '']);

        // Auto-populate gst_registered_state from tax_id prefix if not yet saved
        if (empty($settings['gst_registered_state']) && !empty($settings['tax_id'])) {
            $detected = self::detectStateFromGstin($settings['tax_id']);
            if ($detected) {
                $settings['gst_registered_state'] = $detected;
            }
        }

        // Load all theme settings (for colors, typography, logos)
        $themeSettings = ThemeSetting::all()->groupBy('group');

        $googleFonts = Cache::remember('google_fonts_list', now()->addDays(7), function () {
            try {
                $response = Http::get('https://gwfh.mranftl.com/api/fonts');
                if ($response->successful()) {
                    return collect($response->json())
                        ->pluck('family')
                        ->sort()
                        ->values()
                        ->toArray();
                }
            } catch (\Exception $e) {
                // Ignore and fall back to defaults
            }

            return ['Inter', 'Roboto', 'Open Sans', 'Montserrat', 'Playfair Display'];
        });

        $timezones = [];
        foreach (\DateTimeZone::listIdentifiers() as $tz) {
            $dt = new \DateTime('now', new \DateTimeZone($tz));
            $offsetSeconds = $dt->getOffset();
            $offsetLabel = $dt->format('P');
            $timezones[] = [
                'id' => $tz,
                'label' => "({$offsetLabel}) {$tz}",
                'offset' => $offsetSeconds,
            ];
        }

        usort($timezones, function ($a, $b) {
            return $a['offset'] <=> $b['offset'] ?: strcmp($a['id'], $b['id']);
        });

        $currencies = [
            'USD' => 'US Dollar ($)',
            'EUR' => 'Euro (€)',
            'GBP' => 'British Pound (£)',
            'INR' => 'Indian Rupee (₹)',
            'AUD' => 'Australian Dollar (A$)',
            'CAD' => 'Canadian Dollar (C$)',
            'SGD' => 'Singapore Dollar (S$)',
            'AED' => 'UAE Dirham (د.إ)',
            'SAR' => 'Saudi Riyal (﷼)',
            'JPY' => 'Japanese Yen (¥)',
            'CHF' => 'Swiss Franc (CHF)',
            'NZD' => 'New Zealand Dollar (NZ$)',
            'MYR' => 'Malaysian Ringgit (RM)',
            'ZAR' => 'South African Rand (R)',
        ];

        $indianStates = array_values(array_unique(self::GST_STATE_CODE_MAP));
        sort($indianStates);

        return view('admin.general-settings.index', compact('settings', 'themeSettings', 'timezones', 'currencies', 'googleFonts', 'indianStates'));
    }

    public function update(Request $request)
    {
        // Validate self-hosted font uploads (.woff2 / .woff only)
        foreach (['heading_font_file' => 'Heading Font', 'body_font_file' => 'Body Font'] as $field => $label) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if (! $file->isValid()) {
                    return redirect()->back()->withErrors([$field => "{$label} upload failed."])->withInput();
                }
                if ($file->getSize() > 2 * 1024 * 1024) {
                    return redirect()->back()->withErrors([$field => "{$label} must be 2 MB or smaller."])->withInput();
                }
                $ext = strtolower($file->getClientOriginalExtension());
                if (! in_array($ext, ['woff2', 'woff'], true)) {
                    return redirect()->back()->withErrors([$field => "{$label} must be a .woff2 or .woff font file."])->withInput();
                }
                $header = @file_get_contents($file->getRealPath(), false, null, 0, 4);
                $expectedMagic = $ext === 'woff2' ? 'wOF2' : 'wOFF';
                if ($header !== $expectedMagic) {
                    return redirect()->back()->withErrors([$field => "{$label} is not a valid {$ext} font file."])->withInput();
                }
            }
        }

        // Auto-detect gst_registered_state from tax_id if state not explicitly chosen
        $gstState = trim((string) $request->input('gst_registered_state', ''));
        if ($gstState === '' && $request->filled('tax_id')) {
            $gstState = self::detectStateFromGstin($request->input('tax_id')) ?? '';
            $request->merge(['gst_registered_state' => $gstState]);
        }

        // 1. Save standard general settings (KEYS)
        foreach (self::KEYS as $key) {
            if ($request->has($key)) {
                ThemeSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $request->input($key, ''), 'group' => self::GROUP]
                );
            }
        }

        // Sync tax_id and gst_registered_state to tax_shipping
        if ($request->has('tax_id')) {
            ThemeSetting::updateOrCreate(
                ['key' => 'store_tax_number'],
                ['value' => $request->input('tax_id', ''), 'group' => 'tax_shipping']
            );
        }
        if ($request->has('gst_registered_state') || $gstState !== '') {
            ThemeSetting::updateOrCreate(
                ['key' => 'store_tax_state'],
                ['value' => $gstState, 'group' => 'tax_shipping']
            );
        }

        // 2. Save dynamic theme settings (colors, typography)
        $dynamicData = $request->except(array_merge([
            '_token', '_method', 'logos',
            'heading_font_file', 'body_font_file',
            'remove_heading_font_file', 'remove_body_font_file',
        ], self::KEYS));
        foreach ($dynamicData as $key => $value) {
            ThemeSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $this->getGroupForKey($key),
                ]
            );
        }

        // 2b. Handle Self-Hosted Font Uploads & Removals
        foreach (['heading_font_file', 'body_font_file'] as $fontField) {
            if ($request->boolean("remove_{$fontField}")) {
                $existing = ThemeSetting::where('key', $fontField)->value('value');
                if ($existing && file_exists(public_path($existing))) {
                    @unlink(public_path($existing));
                }
                ThemeSetting::where('key', $fontField)->delete();
            }

            if ($request->hasFile($fontField)) {
                $file = $request->file($fontField);
                $ext = strtolower($file->getClientOriginalExtension());
                $fileName = time() . '_' . $fontField . '.' . $ext;
                $relativePath = 'uploads/fonts';
                $backendPath = public_path($relativePath);
                if (! file_exists($backendPath)) {
                    mkdir($backendPath, 0755, true);
                }

                $existing = ThemeSetting::where('key', $fontField)->value('value');
                if ($existing && file_exists(public_path($existing))) {
                    @unlink(public_path($existing));
                }

                $file->move($backendPath, $fileName);
                ThemeSetting::updateOrCreate(
                    ['key' => $fontField],
                    ['value' => "{$relativePath}/{$fileName}", 'group' => 'typography']
                );
            }
        }

        // 3. Handle File Uploads (Logos)
        if ($request->hasFile('logos')) {
            $request->validate([
                'logos.*' => ['file', 'mimes:jpeg,png,jpg,gif,webp,ico', 'max:2048', new \App\Rules\SafeMediaFile()],
            ]);
            foreach ($request->file('logos') as $key => $file) {
                $ext = $file->guessExtension() ?: 'png';
                $fileName = time().'_'.\Illuminate\Support\Str::slug((string) $key).'.'.$ext;
                $relativePath = 'storage/theme/logos';
                $backendPath = public_path($relativePath);
                if (! file_exists($backendPath)) {
                    mkdir($backendPath, 0755, true);
                }

                $file->move($backendPath, $fileName);
                $finalPath = "{$relativePath}/{$fileName}";

                ThemeSetting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $finalPath,
                        'group' => 'logos',
                    ]
                );

                if ($key === 'favicon') {
                    Cache::forget('site_favicon');
                    
                    // Generate PWA icons from the new favicon
                    try {
                        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
                        $img = $manager->read($finalPath);
                        
                        // Scale down to 70% (134x134) and place on a 192x192 transparent canvas
                        $img192 = clone $img;
                        $img192->scaleDown(134, 134);
                        $canvas192 = $manager->create(192, 192)->fill('rgba(255,255,255,0)');
                        $canvas192->place($img192, 'center');
                        $canvas192->toPng()->save(public_path('pwa-icon-192.png'));
                        
                        // --- GOOGLE SEO FAVICONS ---
                        // 1. Generate 192x192 exact square for /favicon.png
                        $faviconPng = clone $img;
                        $faviconPng->cover(192, 192); // Crop to perfect square
                        $faviconPng->toPng()->save(public_path('favicon.png'));
                        
                        // 2. Generate smaller fallback for /favicon.ico (browsers accept PNG data named .ico)
                        $faviconIco = clone $img;
                        $faviconIco->cover(48, 48); // Google prefers 48x48 multiple for classic
                        $faviconIco->toPng()->save(public_path('favicon.ico'));
                        
                        // Scale down to 70% (358x358) and place on a 512x512 transparent canvas
                        $img512 = clone $img;
                        $img512->scaleDown(358, 358);
                        $canvas512 = $manager->create(512, 512)->fill('rgba(255,255,255,0)');
                        $canvas512->place($img512, 'center');
                        $canvas512->toPng()->save(public_path('pwa-icon-512.png'));
                        
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Failed to generate PWA icons: ' . $e->getMessage());
                    }
                }
            }
        }

        return redirect()->back()->with('success', 'General settings saved successfully.');
    }

    private function getGroupForKey($key)
    {
        if (str_starts_with($key, 'mega_deal_')) {
            return 'mega_deal';
        }
        if (str_contains($key, 'color')) {
            return 'colors';
        }
        if (str_contains($key, 'font')) {
            return 'typography';
        }
        if (str_starts_with($key, 'social_')) {
            return 'social';
        }
        if (str_starts_with($key, 'contact_')) {
            return 'contact';
        }
        if (str_starts_with($key, 'store_')) {
            return 'store_info';
        }
        if (str_contains($key, 'layout')) {
            return 'layout';
        }

        return 'general';
    }
}
