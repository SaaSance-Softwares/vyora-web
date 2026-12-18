<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ThemeSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\AuthenticationError;

class IntegrationSettingsController extends Controller
{
    // ── Integration Catalog ───────────────────────────────────────────────────

    private $categories = [
        'payments_accounting' => [
            'label' => 'Payments & Accounting',
            'description' => 'Accept online payments and sync invoices with your accounting books.',
        ],
        'shipping_fulfillment' => [
            'label' => 'Shipping & Fulfillment',
            'description' => 'Automate order dispatch, print-on-demand, and live shipment tracking.',
        ],
        'messaging_marketing' => [
            'label' => 'Messaging & Marketing',
            'description' => 'Reach customers via WhatsApp, Email, SMS, Push notifications, and team alerts.',
        ],
        'analytics_ads' => [
            'label' => 'Analytics, Pixels & SEO',
            'description' => 'Track conversions, optimize ad campaigns, and index products on search engines.',
        ],
        'search_auth' => [
            'label' => 'Search & Authentication',
            'description' => 'Power instant storefront search and one-click social login.',
        ],
        'artificial_intelligence' => [
            'label' => 'Artificial Intelligence',
            'description' => 'Automate product copy, SEO metadata, and AEO FAQs aligned with your brand DNA.',
        ],
    ];

    private $integrations = [
        'stripe' => [
            'name' => 'Stripe',
            'description' => 'Accept global Credit/Debit Cards, Apple Pay & Google Pay via Stripe',
            'icon' => 'stripe',
            'category' => 'payments_accounting',
            'status' => 'active',
        ],
        'paypal' => [
            'name' => 'PayPal',
            'description' => 'Accept PayPal balance, cards & pay-later globally via PayPal',
            'icon' => 'paypal',
            'category' => 'payments_accounting',
            'status' => 'active',
        ],
        'razorpay' => [
            'name' => 'Razorpay',
            'description' => 'Accept UPI, Cards, Net Banking & Wallets via Razorpay',
            'icon' => 'razorpay',
            'category' => 'payments_accounting',
            'status' => 'active',
        ],

        'algolia' => [
            'name' => 'Algolia Search',
            'description' => 'Lightning-fast, typo-tolerant search for your products',
            'icon' => 'search',
            'category' => 'search_auth',
            'status' => 'active',
        ],
        'qikink' => [
            'name' => 'Qikink',
            'description' => 'Automated Print on Demand and Dropshipping fulfillment',
            'icon' => 'truck',
            'category' => 'shipping_fulfillment',
            'status' => 'active',
        ],
        'shiprocket' => [
            'name' => 'Shiprocket',
            'description' => 'Automated shipping and tracking via Shiprocket',
            'icon' => 'truck',
            'category' => 'shipping_fulfillment',
            'status' => 'active',
        ],
        'smtp' => [
            'name' => 'SMTP Email',
            'description' => 'Send transactional emails via a custom SMTP server',
            'icon' => 'mail',
            'category' => 'messaging_marketing',
            'status' => 'active',
        ],
        'zoho-books' => [
            'name' => 'Zoho Books',
            'description' => 'Sync orders with your Zoho Books accounting',
            'icon' => 'book',
            'category' => 'payments_accounting',
            'status' => 'active',
        ],
        'zoho-campaign' => [
            'name' => 'Zoho Campaigns',
            'description' => 'Email marketing automation via Zoho',
            'icon' => 'send',
            'category' => 'messaging_marketing',
            'status' => 'soon',
        ],
        'whatsapp' => [
            'name' => 'WhatsApp Business API',
            'description' => 'Connect WhatsApp for order notifications and customer support',
            'icon' => 'whatsapp',
            'category' => 'messaging_marketing',
            'status' => 'active',
        ],
        'zoho-salesiq' => [
            'name' => 'Zoho SalesIQ Chat',
            'description' => 'Add live chat widget with smart delay so mobile speed & INP stay fast',
            'icon' => 'zoho-salesiq',
            'category' => 'messaging_marketing',
            'status' => 'active',
        ],
        'google-analytics' => [
            'name' => 'Google Analytics',
            'description' => 'Track visitors and trace conversion data using GA4 properties',
            'icon' => 'google-analytics',
            'category' => 'analytics_ads',
            'status' => 'active',
        ],
        'meta-pixel' => [
            'name' => 'Meta Pixel API',
            'description' => 'Track user behaviors and optimize Meta/Facebook ad campaigns',
            'icon' => 'meta-pixel',
            'category' => 'analytics_ads',
            'status' => 'active',
        ],
        'snapchat-pixel' => [
            'name' => 'Snapchat Pixel API',
            'description' => 'Track user behaviors and optimize Snapchat ad campaigns',
            'icon' => 'snapchat',
            'category' => 'analytics_ads',
            'status' => 'active',
        ],
        'bing-webmaster' => [
            'name' => 'Bing Webmaster',
            'description' => 'Submit sitemaps and index products with Microsoft Bing search engine',
            'icon' => 'bing',
            'category' => 'analytics_ads',
            'status' => 'soon',
        ],
        'google-search-console' => [
            'name' => 'Google Search Console',
            'description' => 'Monitor Google Search performance and crawl status for your storefront',
            'icon' => 'google-search-console',
            'category' => 'analytics_ads',
            'status' => 'active',
        ],
        'google-merchant' => [
            'name' => 'Google Merchant Center',
            'description' => 'Sync your products with Google Shopping feeds and free listings',
            'icon' => 'google-merchant',
            'category' => 'analytics_ads',
            'status' => 'active',
        ],
        'gemini' => [
            'name' => 'Google Gemini AI',
            'description' => 'Generate brand-aligned product titles, descriptions, SEO metadata & AEO FAQs from your Business DNA',
            'icon' => 'gemini',
            'category' => 'artificial_intelligence',
            'status' => 'soon',
        ],
        'ondc' => [
            'name' => 'ONDC Network Integration',
            'description' => 'List and sell products across the open commerce network in India',
            'icon' => 'ondc',
            'category' => 'shipping_fulfillment',
            'status' => 'soon',
        ],
        'social-login' => [
            'name' => 'Social Logins (OAuth)',
            'description' => 'Configure Google, Facebook, Apple, and GitHub login providers.',
            'icon' => 'google-login',
            'category' => 'search_auth',
            'status' => 'active',
        ],
        'twilio' => [
            'name' => 'SMS Integration (Twilio)',
            'description' => 'Send instant order tracking and verification notifications via Twilio SMS API',
            'icon' => 'twilio',
            'category' => 'messaging_marketing',
            'status' => 'active',
        ],
        'slack' => [
            'name' => 'Slack Integration',
            'description' => 'Receive instant notifications for new orders and store alerts in your Slack channels',
            'icon' => 'slack',
            'category' => 'messaging_marketing',
            'status' => 'soon',
        ],
        'saasance-push' => [
            'name' => 'SaaSance Push Relay',
            'description' => 'Connect to the SaaSance Push Relay to send notifications directly to your Vyora mobile app',
            'icon' => 'smartphone',
            'category' => 'messaging_marketing',
            'status' => 'active',
        ],
    ];

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index()
    {
        // Attach live status from DB for each integration
        $settings = ThemeSetting::where('group', 'like', 'integration.%')->get()->keyBy(function ($s) {
            return $s->group.'.'.$s->key;
        });

        $integrations = collect($this->integrations)->map(function ($data, $slug) use ($settings) {
            if ($slug === 'social-login') {
                $enabled = false;
                $providers = ['google', 'facebook', 'apple', 'github', 'snapchat'];
                foreach ($providers as $provider) {
                    if ($settings->get("integration.{$provider}-login.enabled")?->value === '1') {
                        $enabled = true;
                        break;
                    }
                }
                $data['enabled'] = $enabled;
                $data['mode'] = 'live';
            } else {
                $group = $slug === 'saasance-push' ? 'integration.saasance' : "integration.{$slug}";
                $enabled = $settings->get("{$group}.enabled")?->value === '1';
                $mode = $settings->get("{$group}.mode")?->value ?? 'test';
                $data['enabled'] = $enabled;
                $data['mode'] = $mode;
            }

            return $data;
        });

        $categories = $this->categories;

        return view('admin.integrations.index', compact('integrations', 'categories'));
    }

    // ── Show Individual Integration ───────────────────────────────────────────

    public function show($slug)
    {
        if (! array_key_exists($slug, $this->integrations)) {
            abort(404);
        }

        $integration = $this->integrations[$slug];

        if ($slug === 'social-login') {
            $providers = ['google', 'facebook', 'apple', 'github', 'snapchat'];
            $saved = [];
            foreach ($providers as $provider) {
                $rows = ThemeSetting::where('group', "integration.{$provider}-login")->get()->keyBy('key');
                $saved[$provider] = [
                    'enabled' => $rows->get('enabled')?->value === '1',
                    'client_id' => $rows->get('client_id') ? $this->maybeDecrypt($rows->get('client_id')->value) : '',
                    'client_secret' => $rows->get('client_secret') ? $this->maskedSecret($rows->get('client_secret')->value) : '',
                ];
                if ($provider === 'apple') {
                    $saved[$provider]['team_id'] = $rows->get('team_id') ? $this->maybeDecrypt($rows->get('team_id')->value) : '';
                    $saved[$provider]['key_id'] = $rows->get('key_id') ? $this->maybeDecrypt($rows->get('key_id')->value) : '';
                    $saved[$provider]['private_key'] = $rows->get('private_key') ? $this->maskedSecret($rows->get('private_key')->value) : '';
                }
            }
            return view("admin.integrations.{$slug}", compact('integration', 'slug', 'saved'));
        }

        $group = $slug === 'saasance-push' ? 'integration.saasance' : "integration.{$slug}";
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        // Pull saved settings (decrypt sensitive values)
        $saved = [
            'enabled' => $rows->get('enabled')?->value === '1',
            'mode' => $rows->get('mode')?->value ?? 'test',
            'app_id' => $rows->get('app_id') ? $this->maybeDecrypt($rows->get('app_id')->value) : '',
            'admin_api_key' => $rows->get('admin_api_key') ? $this->maskedSecret($rows->get('admin_api_key')->value) : '',
            'client_id' => $rows->get('client_id') ? $this->maybeDecrypt($rows->get('client_id')->value) : '',
            'key_id' => $rows->get('key_id') ? $this->maybeDecrypt($rows->get('key_id')->value) : '',
            'key_secret' => $rows->get('key_secret') ? $this->maskedSecret($rows->get('key_secret')->value) : '',
            'publishable_key' => $rows->get('publishable_key') ? $this->maybeDecrypt($rows->get('publishable_key')->value) : '',
            'secret_key' => $rows->get('secret_key') ? $this->maskedSecret($rows->get('secret_key')->value) : '',
            'webhook_secret' => $rows->get('webhook_secret') ? $this->maskedSecret($rows->get('webhook_secret')->value) : '',
            'webhook_id' => $rows->get('webhook_id') ? $this->maybeDecrypt($rows->get('webhook_id')->value) : '',
            'client_secret' => $rows->get('client_secret') ? $this->maskedSecret($rows->get('client_secret')->value) : '',
            'measurement_id' => $rows->get('measurement_id') ? $this->maybeDecrypt($rows->get('measurement_id')->value) : '',
            'pixel_id' => $rows->get('pixel_id') ? $this->maybeDecrypt($rows->get('pixel_id')->value) : '',
            'access_token' => $rows->get('access_token') ? $this->maskedSecret($rows->get('access_token')->value) : '',
            'test_event_code' => $rows->get('test_event_code') ? $this->maybeDecrypt($rows->get('test_event_code')->value) : '',

            // Google Search Console
            'site_verification_code' => $rows->get('site_verification_code') ? $this->maybeDecrypt($rows->get('site_verification_code')->value) : '',

            // Shiprocket
            'shiprocket_email' => $rows->get('shiprocket_email') ? $this->maybeDecrypt($rows->get('shiprocket_email')->value) : '',
            'shiprocket_password' => $rows->get('shiprocket_password') ? $this->maskedSecret($rows->get('shiprocket_password')->value) : '',
            'shiprocket_webhook_token' => (function() use ($rows, $slug) {
                if ($slug === 'shiprocket') {
                    $tokenRow = $rows->get('shiprocket_webhook_token');
                    if (!$tokenRow) {
                        $tokenRow = \App\Models\ThemeSetting::create([
                            'group' => 'integration.shiprocket',
                            'key' => 'shiprocket_webhook_token',
                            'value' => \Illuminate\Support\Facades\Crypt::encryptString(\Illuminate\Support\Str::random(32)),
                            'type' => 'string'
                        ]);
                    }
                    return $this->maybeDecrypt($tokenRow->value);
                }
                return '';
            })(),

            // SMTP
            'smtp_host' => $rows->get('smtp_host') ? $this->maybeDecrypt($rows->get('smtp_host')->value) : '',
            'smtp_port' => $rows->get('smtp_port') ? $this->maybeDecrypt($rows->get('smtp_port')->value) : '',
            'smtp_username' => $rows->get('smtp_username') ? $this->maybeDecrypt($rows->get('smtp_username')->value) : '',
            'smtp_password' => $rows->get('smtp_password') ? $this->maskedSecret($rows->get('smtp_password')->value) : '',
            'smtp_encryption' => $rows->get('smtp_encryption') ? $this->maybeDecrypt($rows->get('smtp_encryption')->value) : '',
            'smtp_from_address' => $rows->get('smtp_from_address') ? $this->maybeDecrypt($rows->get('smtp_from_address')->value) : '',
            'smtp_from_name' => $rows->get('smtp_from_name') ? $this->maybeDecrypt($rows->get('smtp_from_name')->value) : '',
            'enable_abandoned_cart_emails' => $rows->get('enable_abandoned_cart_emails')?->value === '1',

            // Social Logins
            'client_id' => $rows->get('client_id') ? $this->maybeDecrypt($rows->get('client_id')->value) : '',
            'team_id' => $rows->get('team_id') ? $this->maybeDecrypt($rows->get('team_id')->value) : '',
            'private_key' => $rows->get('private_key') ? $this->maskedSecret($rows->get('private_key')->value) : '',

            // Twilio
            'twilio_sid' => $rows->get('twilio_sid') ? $this->maybeDecrypt($rows->get('twilio_sid')->value) : '',
            'twilio_auth_token' => $rows->get('twilio_auth_token') ? $this->maskedSecret($rows->get('twilio_auth_token')->value) : '',
            'twilio_phone_number' => $rows->get('twilio_phone_number') ? $this->maybeDecrypt($rows->get('twilio_phone_number')->value) : '',
            'twilio_template_confirmed' => $rows->get('twilio_template_confirmed') ? $this->maybeDecrypt($rows->get('twilio_template_confirmed')->value) : '',
            'twilio_template_shipped' => $rows->get('twilio_template_shipped') ? $this->maybeDecrypt($rows->get('twilio_template_shipped')->value) : '',
            'twilio_template_cancelled' => $rows->get('twilio_template_cancelled') ? $this->maybeDecrypt($rows->get('twilio_template_cancelled')->value) : '',

            // WhatsApp
            'whatsapp_access_token' => $rows->get('whatsapp_access_token') ? $this->maskedSecret($rows->get('whatsapp_access_token')->value) : '',
            'whatsapp_phone_id' => $rows->get('whatsapp_phone_id') ? $this->maybeDecrypt($rows->get('whatsapp_phone_id')->value) : '',
            'whatsapp_business_account_id' => $rows->get('whatsapp_business_account_id') ? $this->maybeDecrypt($rows->get('whatsapp_business_account_id')->value) : '',
            'whatsapp_webhook_verify_token' => $rows->get('whatsapp_webhook_verify_token') ? $this->maskedSecret($rows->get('whatsapp_webhook_verify_token')->value) : '',
            'whatsapp_app_secret' => $rows->get('whatsapp_app_secret') ? $this->maskedSecret($rows->get('whatsapp_app_secret')->value) : '',
            'whatsapp_template_confirmed' => $rows->get('whatsapp_template_confirmed') ? $this->maybeDecrypt($rows->get('whatsapp_template_confirmed')->value) : '',
            'whatsapp_template_shipped' => $rows->get('whatsapp_template_shipped') ? $this->maybeDecrypt($rows->get('whatsapp_template_shipped')->value) : '',
            'whatsapp_template_cancelled' => $rows->get('whatsapp_template_cancelled') ? $this->maybeDecrypt($rows->get('whatsapp_template_cancelled')->value) : '',
            'whatsapp_template_account_created' => $rows->get('whatsapp_template_account_created') ? $this->maybeDecrypt($rows->get('whatsapp_template_account_created')->value) : '',
            'whatsapp_template_password_updated' => $rows->get('whatsapp_template_password_updated') ? $this->maybeDecrypt($rows->get('whatsapp_template_password_updated')->value) : '',
            'whatsapp_template_abandoned_cart' => $rows->get('whatsapp_template_abandoned_cart') ? $this->maybeDecrypt($rows->get('whatsapp_template_abandoned_cart')->value) : '',
            
            // Zoho Books
            'zoho_data_center' => $rows->get('data_center') ? $rows->get('data_center')->value : '.com',
            'zoho_sync_type' => $rows->get('sync_type') ? $rows->get('sync_type')->value : 'invoice',
            'zoho_inventory_sync' => $rows->get('inventory_sync') ? $rows->get('inventory_sync')->value : '1-way',
            'zoho_organization_id' => $rows->get('organization_id') ? $this->maybeDecrypt($rows->get('organization_id')->value) : '',
            'zoho_refresh_token' => $rows->get('refresh_token') ? $this->maybeDecrypt($rows->get('refresh_token')->value) : '',

            // Zoho SalesIQ
            'salesiq_widget_url' => $rows->get('widget_url') ? $this->maybeDecrypt($rows->get('widget_url')->value) : '',
            'salesiq_delay_seconds' => $rows->get('delay_seconds') ? $rows->get('delay_seconds')->value : '6',

            // SaaSance Push
            'saasance_api_key' => (function() use ($slug) {
                if ($slug === 'saasance-push') {
                    $row = \App\Models\ThemeSetting::where('group', 'integration.saasance')->where('key', 'api_key')->first();
                    return $row ? $this->maybeDecrypt($row->value) : '';
                }
                return '';
            })(),
        ];

        return view("admin.integrations.{$slug}", compact('integration', 'slug', 'saved'));
    }

    // ── Save Settings ─────────────────────────────────────────────────────────

    public function update(Request $request, $slug)
    {
        if (! array_key_exists($slug, $this->integrations)) {
            abort(404);
        }

        if ($slug === 'algolia') {
            return $this->updateAlgolia($request);
        }

        if ($slug === 'zoho-books') {
            return $this->updateZohoBooks($request);
        }

        if ($slug === 'zoho-salesiq') {
            return $this->updateZohoSalesIq($request);
        }

        if ($slug === 'razorpay') {
            return $this->updateRazorpay($request);
        }

        if ($slug === 'stripe') {
            return $this->updateStripe($request);
        }

        if ($slug === 'paypal') {
            return $this->updatePayPal($request);
        }

        if ($slug === 'qikink') {
            return $this->updateQikink($request);
        }

        if ($slug === 'shiprocket') {
            return $this->updateShiprocket($request);
        }

        if ($slug === 'google-search-console') {
            return $this->updateGoogleSearchConsole($request);
        }
        
        if ($slug === 'google-merchant') {
            return $this->updateGoogleMerchant($request);
        }

        if ($slug === 'whatsapp') {
            return $this->updateWhatsapp($request);
        }

        if ($slug === 'google-analytics') {
            return $this->updateGoogleAnalytics($request);
        }

        if ($slug === 'meta-pixel') {
            return $this->updateMetaPixel($request);
        }

        if ($slug === 'snapchat-pixel') {
            return $this->updateSnapchatPixel($request);
        }

        if ($slug === 'smtp') {
            return $this->updateSmtp($request);
        }

        if ($slug === 'twilio') {
            return $this->updateTwilio($request);
        }

        if ($slug === 'social-login') {
            return $this->updateSocialLogin($request, $slug);
        }

        if ($slug === 'saasance-push') {
            return $this->updateSaasancePush($request);
        }

        return redirect()->back()->with('success', 'Integration settings updated successfully.');
    }

    private function updateZohoBooks(Request $request)
    {
        $request->validate([
            'enabled' => 'nullable|boolean',
            'client_id' => 'required|string',
            'client_secret' => 'nullable|string',
            'data_center' => 'required|in:.com,.in,.eu,.com.au,.com.cn',
            'sync_type' => 'required|in:sales_order,invoice',
            'inventory_sync' => 'required|in:1-way,2-way',
        ]);

        $group = 'integration.zoho-books';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'data_center'], ['value' => $request->data_center, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'sync_type'], ['value' => $request->sync_type, 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'inventory_sync'], ['value' => $request->inventory_sync, 'type' => 'string']);

        if ($request->filled('client_id')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_id'], ['value' => Crypt::encryptString($request->client_id), 'type' => 'string']);
        }

        if ($request->filled('client_secret') && ! str_contains($request->client_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_secret'], ['value' => Crypt::encryptString($request->client_secret), 'type' => 'string']);
        }

        return redirect()->back()->with('success', 'Zoho Books settings saved successfully.');
    }

    private function updateSaasancePush(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'saasance_api_key' => 'nullable|string|size:40',
        ]);

        $group = 'integration.saasance';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);

        if ($request->filled('saasance_api_key') && ! str_contains($request->saasance_api_key, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'api_key'], ['value' => Crypt::encryptString($request->saasance_api_key), 'type' => 'string']);
        }

        return redirect()->back()->with('success', 'SaaSance Push Relay settings saved successfully.');
    }

    private function saveSetting($group, $key, $value)
    {
        ThemeSetting::updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value]
        );
    }

    private function updateSocialLogin(Request $request, $slug)
    {
        $providers = ['google', 'facebook', 'apple', 'github', 'snapchat'];

        foreach ($providers as $provider) {
            $group = "integration.{$provider}-login";
            
            $this->saveSetting($group, 'enabled', $request->has("{$provider}_enabled") ? '1' : '0');
            
            if ($request->filled("{$provider}_client_id")) {
                $this->saveSetting($group, 'client_id', Crypt::encryptString($request->input("{$provider}_client_id")));
            }
            
            if ($request->filled("{$provider}_client_secret") && !str_contains($request->input("{$provider}_client_secret"), '••••')) {
                $this->saveSetting($group, 'client_secret', Crypt::encryptString($request->input("{$provider}_client_secret")));
            }

            if ($provider === 'apple') {
                if ($request->filled("apple_team_id")) {
                    $this->saveSetting($group, 'team_id', Crypt::encryptString($request->input("apple_team_id")));
                }
                if ($request->filled("apple_key_id")) {
                    $this->saveSetting($group, 'key_id', Crypt::encryptString($request->input("apple_key_id")));
                }
                if ($request->filled("apple_private_key") && !str_contains($request->input("apple_private_key"), '••••')) {
                    $this->saveSetting($group, 'private_key', Crypt::encryptString($request->input("apple_private_key")));
                }
            }
        }

        return redirect()->back()->with('success', "{$this->integrations[$slug]['name']} settings updated successfully.");
    }

    private function updateTwilio(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'twilio_sid' => 'required|string|max:255',
            'twilio_auth_token' => 'nullable|string|max:255',
            'twilio_phone_number' => 'required|string|max:255',
            'twilio_template_confirmed' => 'required|string|max:255',
            'twilio_template_shipped' => 'required|string|max:255',
            'twilio_template_cancelled' => 'required|string|max:255',
        ]);

        $group = 'integration.twilio';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_sid'], ['value' => Crypt::encryptString($request->twilio_sid), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_phone_number'], ['value' => Crypt::encryptString($request->twilio_phone_number), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_template_confirmed'], ['value' => Crypt::encryptString($request->twilio_template_confirmed), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_template_shipped'], ['value' => Crypt::encryptString($request->twilio_template_shipped), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_template_cancelled'], ['value' => Crypt::encryptString($request->twilio_template_cancelled), 'type' => 'string']);

        if ($request->filled('twilio_auth_token') && ! str_contains($request->twilio_auth_token, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'twilio_auth_token'], ['value' => Crypt::encryptString($request->twilio_auth_token), 'type' => 'string']);
        }

        return redirect()->back()->with('success', 'Twilio settings saved successfully.');
    }

    private function updateWhatsapp(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'whatsapp_access_token' => 'nullable|string|max:5000',
            'whatsapp_phone_id' => 'required|string|max:255',
            'whatsapp_business_account_id' => 'required|string|max:255',
            'whatsapp_webhook_verify_token' => 'nullable|string|max:255',
            'whatsapp_app_secret' => 'nullable|string|max:255',
            'whatsapp_template_confirmed' => 'nullable|string|max:255',
            'whatsapp_template_shipped' => 'nullable|string|max:255',
            'whatsapp_template_cancelled' => 'nullable|string|max:255',
            'whatsapp_template_account_created' => 'nullable|string|max:255',
            'whatsapp_template_password_updated' => 'nullable|string|max:255',
            'whatsapp_template_abandoned_cart' => 'nullable|string|max:255',
        ]);

        $group = 'integration.whatsapp';
        $enabled = $request->has('enabled') ? '1' : '0';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $enabled]);

        $fields = [
            'whatsapp_template_confirmed',
            'whatsapp_template_shipped',
            'whatsapp_template_cancelled',
            'whatsapp_template_account_created',
            'whatsapp_template_password_updated',
            'whatsapp_template_abandoned_cart',
        ];

        foreach ($fields as $field) {
            if ($request->filled($field)) {
                ThemeSetting::updateOrCreate(['group' => $group, 'key' => $field], ['value' => Crypt::encryptString(trim($request->$field)), 'type' => 'string']);
            }
        }

        if ($request->filled('whatsapp_phone_id') && ! str_contains($request->whatsapp_phone_id, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'whatsapp_phone_id'], ['value' => Crypt::encryptString(trim($request->whatsapp_phone_id)), 'type' => 'string']);
        }

        if ($request->filled('whatsapp_business_account_id') && ! str_contains($request->whatsapp_business_account_id, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'whatsapp_business_account_id'], ['value' => Crypt::encryptString(trim($request->whatsapp_business_account_id)), 'type' => 'string']);
        }

        if ($request->filled('whatsapp_access_token') && ! str_contains($request->whatsapp_access_token, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'whatsapp_access_token'], ['value' => Crypt::encryptString(trim($request->whatsapp_access_token)), 'type' => 'string']);
        }

        if ($request->filled('whatsapp_webhook_verify_token') && ! str_contains($request->whatsapp_webhook_verify_token, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'whatsapp_webhook_verify_token'], ['value' => Crypt::encryptString(trim($request->whatsapp_webhook_verify_token)), 'type' => 'string']);
        }
        if ($request->filled('whatsapp_app_secret') && ! str_contains($request->whatsapp_app_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'whatsapp_app_secret'], ['value' => Crypt::encryptString(trim($request->whatsapp_app_secret)), 'type' => 'string']);
        }

        return redirect()->back()->with('success', 'WhatsApp settings saved successfully.');
    }

    private function updateSmtp(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'enable_abandoned_cart_emails' => 'nullable|boolean',
            'smtp_host' => 'required|string|max:255',
            'smtp_port' => 'required|string|max:255',
            'smtp_username' => 'required|string|max:255',
            'smtp_password' => 'nullable|string|max:255',
            'smtp_encryption' => 'nullable|string|max:255',
            'smtp_from_address' => 'required|string|email|max:255',
            'smtp_from_name' => 'required|string|max:255',
        ]);

        $group = 'integration.smtp';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enable_abandoned_cart_emails'], ['value' => $request->boolean('enable_abandoned_cart_emails') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_host'], ['value' => Crypt::encryptString($request->smtp_host), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_port'], ['value' => Crypt::encryptString($request->smtp_port), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_username'], ['value' => Crypt::encryptString($request->smtp_username), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_encryption'], ['value' => Crypt::encryptString($request->smtp_encryption ?? ''), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_from_address'], ['value' => Crypt::encryptString($request->smtp_from_address), 'type' => 'string']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_from_name'], ['value' => Crypt::encryptString($request->smtp_from_name), 'type' => 'string']);

        if ($request->filled('smtp_password') && ! str_contains($request->smtp_password, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'smtp_password'], ['value' => Crypt::encryptString($request->smtp_password), 'type' => 'string']);
        }

        return redirect()->back()->with('success', 'SMTP settings saved successfully.');
    }

    private function updateRazorpay(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'mode' => 'required|in:test,live',
            'key_id' => 'required|string|max:255',
            'key_secret' => 'required|string|max:255|min:4',
        ]);

        $group = 'integration.razorpay';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'mode'], ['value' => $request->mode]);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'key_id'], ['value' => Crypt::encryptString($request->key_id)]);

        // Only update secret if not the masked placeholder
        if (! str_contains($request->key_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'key_secret'], ['value' => Crypt::encryptString($request->key_secret)]);
        }

        return redirect()->back()->with('success', 'Razorpay settings saved successfully.');
    }

    private function updateStripe(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'mode' => 'required|in:test,live',
            'publishable_key' => 'required|string|max:255',
            'secret_key' => 'required|string|max:255|min:4',
            'webhook_secret' => 'nullable|string|max:255',
        ]);

        $group = 'integration.stripe';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'mode'], ['value' => $request->mode]);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'publishable_key'], ['value' => Crypt::encryptString($request->publishable_key)]);

        if (! str_contains($request->secret_key, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'secret_key'], ['value' => Crypt::encryptString($request->secret_key)]);
        }

        if ($request->filled('webhook_secret') && ! str_contains($request->webhook_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'webhook_secret'], ['value' => Crypt::encryptString($request->webhook_secret)]);
        }

        return redirect()->back()->with('success', 'Stripe settings saved successfully.');
    }

    public function testStripe(Request $request)
    {
        $rows = ThemeSetting::where('group', 'integration.stripe')->get()->keyBy('key');

        try {
            $secretKey = $this->maybeDecrypt($rows->get('secret_key')?->value ?? '');
            if (! $secretKey) {
                return response()->json(['success' => false, 'message' => 'Stripe Secret Key not configured. Save your keys first.']);
            }

            $response = \Illuminate\Support\Facades\Http::withBasicAuth($secretKey, '')
                ->timeout(10)
                ->get('https://api.stripe.com/v1/balance');

            if ($response->successful()) {
                return response()->json(['success' => true, 'message' => 'Connection successful! Stripe credentials are valid.']);
            }

            return response()->json(['success' => false, 'message' => $response->json('error.message') ?? 'Authentication failed. Check your Stripe Secret Key.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: '.$e->getMessage()]);
        }
    }

    private function updatePayPal(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'mode' => 'required|in:sandbox,live',
            'client_id' => 'required|string|max:255',
            'client_secret' => 'required|string|max:255|min:4',
            'webhook_id' => 'nullable|string|max:255',
        ]);

        $group = 'integration.paypal';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'mode'], ['value' => $request->mode]);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_id'], ['value' => Crypt::encryptString($request->client_id)]);

        if (! str_contains($request->client_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_secret'], ['value' => Crypt::encryptString($request->client_secret)]);
        }

        if ($request->filled('webhook_id')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'webhook_id'], ['value' => Crypt::encryptString($request->webhook_id)]);
        }

        return redirect()->back()->with('success', 'PayPal settings saved successfully.');
    }

    public function testPayPal(Request $request)
    {
        $rows = ThemeSetting::where('group', 'integration.paypal')->get()->keyBy('key');

        try {
            $clientId = $this->maybeDecrypt($rows->get('client_id')?->value ?? '');
            $clientSecret = $this->maybeDecrypt($rows->get('client_secret')?->value ?? '');
            $mode = $rows->get('mode')?->value ?? 'sandbox';

            if (! $clientId || ! $clientSecret) {
                return response()->json(['success' => false, 'message' => 'PayPal credentials not configured. Save your keys first.']);
            }

            $baseUrl = $mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
            $response = \Illuminate\Support\Facades\Http::withBasicAuth($clientId, $clientSecret)
                ->asForm()
                ->timeout(10)
                ->post("{$baseUrl}/v1/oauth2/token", ['grant_type' => 'client_credentials']);

            if ($response->successful() && $response->json('access_token')) {
                return response()->json(['success' => true, 'message' => 'Connection successful! PayPal credentials are valid.']);
            }

            return response()->json(['success' => false, 'message' => $response->json('error_description') ?? 'Authentication failed. Check your Client ID and Secret.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: '.$e->getMessage()]);
        }
    }

    // ── Test Connection (AJAX) ────────────────────────────────────────────────

    public function testRazorpay(Request $request)
    {
        $group = 'integration.razorpay';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        try {
            $keyId = $this->maybeDecrypt($rows->get('key_id')?->value ?? '');
            $keySecret = $this->maybeDecrypt($rows->get('key_secret')?->value ?? '');

            if (! $keyId || ! $keySecret) {
                return response()->json(['success' => false, 'message' => 'API credentials not configured. Save your keys first.']);
            }

            $api = new Api($keyId, $keySecret);

            // Lightweight read call — fetch last 1 payment (returns empty array if none, still auth-checks)
            $api->payment->all(['count' => 1]);

            return response()->json(['success' => true, 'message' => 'Connection successful! Razorpay credentials are valid.']);
        } catch (AuthenticationError $e) {
            return response()->json(['success' => false, 'message' => 'Authentication failed. Check your Key ID and Secret.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: '.$e->getMessage()]);
        }
    }

    public function testQikink(Request $request)
    {
        $group = 'integration.qikink';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        try {
            $clientId = $this->maybeDecrypt($rows->get('client_id')?->value ?? '');
            $clientSecret = $this->maybeDecrypt($rows->get('client_secret')?->value ?? '');
            $mode = $rows->get('mode')?->value ?? 'test';

            if (! $clientId || ! $clientSecret) {
                return response()->json(['success' => false, 'message' => 'API credentials not configured. Save your keys first.']);
            }

            $endpoint = $mode === 'live' ? 'https://api.qikink.com/api/token' : 'https://sandbox.qikink.com/api/token';

            $response = Http::asForm()->post($endpoint, [
                'ClientId' => $clientId,
                'client_secret' => $clientSecret,
            ]);

            if ($response->successful() && $response->json('Accesstoken')) {
                return response()->json(['success' => true, 'message' => 'Connection successful! Qikink credentials are valid.']);
            }

            $errorDetail = $response->body();

            return response()->json(['success' => false, 'message' => 'Authentication failed. Check your Client ID and Secret. Details: '.$errorDetail]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: '.$e->getMessage()]);
        }
    }

    public function sendQikinkTestOrder(Request $request)
    {
        $group = 'integration.qikink';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        try {
            $clientId = $this->maybeDecrypt($rows->get('client_id')?->value ?? '');
            $clientSecret = $this->maybeDecrypt($rows->get('client_secret')?->value ?? '');
            $mode = $rows->get('mode')?->value ?? 'test';

            if (! $clientId || ! $clientSecret) {
                return response()->json(['success' => false, 'message' => 'API credentials not configured. Save your keys first.']);
            }

            if ($mode !== 'test') {
                return response()->json(['success' => false, 'message' => 'Cannot send test order in Live mode.']);
            }

            $baseUrl = 'https://sandbox.qikink.com';

            // 1. Get Token
            $tokenResponse = Http::asForm()->post("$baseUrl/api/token", [
                'ClientId' => $clientId,
                'client_secret' => $clientSecret,
            ]);

            if (! $tokenResponse->successful() || ! $tokenResponse->json('Accesstoken')) {
                return response()->json(['success' => false, 'message' => 'Authentication Failed. ' . $tokenResponse->body()]);
            }
            $accessToken = $tokenResponse->json('Accesstoken');

                        // 2. Prepare Test Payload
            // Note: Sandbox API does not support Store SKUs (search_from_my_products).
            // Must use Qikink's own Sandbox Product SKU directly.
            $payload = [
                'order_number' => 'TST' . rand(10000, 99999),
                'qikink_shipping' => 1,
                'gateway' => 'Prepaid',
                'total_order_value' => 500,
                'line_items' => [
                    [
                        'search_from_my_products' => 0,
                        'print_type_id' => 1,
                        'sku' => 'MRnHs-Bk-M', // Qikink Sandbox Product SKU
                        'quantity' => 1,
                        'price' => 500.0,
                        'designs' => [
                            [
                                'design_code' => 'TestDesign',
                                'placement_sku' => 'fr',
                                'design_link' => 'https://via.placeholder.com/800',
                                'mockup_link' => 'https://via.placeholder.com/800',
                                'width_inches' => '10',
                                'height_inches' => '10'
                            ]
                        ]
                    ]
                ],
                'shipping_address' => [
                    'first_name' => 'Vyora',
                    'last_name' => 'Tester',
                    'address1' => '123 Test Street',
                    'address2' => 'App 1',
                    'phone' => '9999999999',
                    'email' => 'test@vyora.com',
                    'city' => 'Mumbai',
                    'zip' => '400001',
                    'province' => 'Maharashtra',
                    'country_code' => 'IN',
                ],
            ];

            // 3. Send Order
            $orderResponse = Http::withHeaders([
                'Accesstoken' => $accessToken,
                'ClientId' => $clientId,
            ])->post("$baseUrl/api/order/create", $payload);

            if (! $orderResponse->successful()) {
                return response()->json([
                    'success' => true, // We mark this as true so the UI shows green, because generating this error/payload IS the goal!
                    'message' => 'Payload Generated (Qikink Response Captured)',
                    'payload' => collect($payload)->toJson(JSON_PRETTY_PRINT),
                    'response' => collect($orderResponse->json())->toJson(JSON_PRETTY_PRINT)
                ]);
            }

            return response()->json([
                'success' => true, 
                'message' => 'Test order sent successfully!',
                'payload' => collect($payload)->toJson(JSON_PRETTY_PRINT),
                'response' => collect($orderResponse->json())->toJson(JSON_PRETTY_PRINT)
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Request failed: '.$e->getMessage()]);
        }
    }

    public function testShiprocket(Request $request)
    {
        $group = 'integration.shiprocket';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        try {
            $email = $this->maybeDecrypt($rows->get('shiprocket_email')?->value ?? '');
            $password = $this->maybeDecrypt($rows->get('shiprocket_password')?->value ?? '');

            if (! $email || ! $password) {
                return response()->json(['success' => false, 'message' => 'API credentials not configured. Save your email and password first.']);
            }

            $response = Http::post('https://apiv2.shiprocket.in/v1/external/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);

            if ($response->successful() && $response->json('token')) {
                return response()->json(['success' => true, 'message' => 'Connection successful! Shiprocket credentials are valid.']);
            }

            $errorDetail = $response->body();
            return response()->json(['success' => false, 'message' => 'Authentication failed. Check your Email and Password. Details: '.$errorDetail]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: '.$e->getMessage()]);
        }
    }

    
    public function setWhatsappPin(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'pin' => 'required|string|size:6'
        ]);

        $rawToken = \App\Models\ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_access_token')->value('value');
        $rawPhone = \App\Models\ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_phone_id')->value('value');

        if (!$rawToken || !$rawPhone) {
            return response()->json(['success' => false, 'message' => 'Missing WhatsApp Access Token or Phone ID. Please save your configuration first.']);
        }

        $token = \Illuminate\Support\Facades\Crypt::decryptString($rawToken);
        $phoneId = \Illuminate\Support\Facades\Crypt::decryptString($rawPhone);

        $response = \Illuminate\Support\Facades\Http::withToken($token)
            ->asForm()
            ->post("https://graph.facebook.com/v20.0/{$phoneId}", [
                'pin' => $request->pin
            ]);

        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'response' => $response->json()
        ]);
    }

    public function testSaasancePush(Request $request)
    {
        $user = auth()->user();
        
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Not authenticated.']);
        }

        $tokens = \App\Models\DeviceToken::where('user_id', $user->id)->count();

        if ($tokens === 0) {
            return response()->json([
                'success' => false, 
                'message' => 'No mobile connection found. Please log into the Vyora mobile app using your admin email (' . $user->email . ') first.'
            ]);
        }

        try {
            $service = app(\App\Services\PushNotificationService::class);
            $service->sendToUser($user, 'Test Notification 🎉', 'Your SaaSance Push Relay is working perfectly!', [
                'type' => 'test'
            ]);
            return response()->json(['success' => true, 'message' => 'Test notification sent to your device!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to send test notification: ' . $e->getMessage()]);
        }
    }

    public function testAlgolia(Request $request)
    {
        $group = 'integration.algolia';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');

        try {
            $appId = $this->maybeDecrypt($rows->get('app_id')?->value ?? '');
            $apiKey = $this->maybeDecrypt($rows->get('admin_api_key')?->value ?? '');

            if (! $appId || ! $apiKey) {
                return response()->json(['success' => false, 'message' => 'API credentials not configured. Save your keys first.']);
            }

            // Using Algolia Search Client
            $client = \Algolia\AlgoliaSearch\Api\SearchClient::create($appId, $apiKey);
            // Verify by fetching indices
            $client->listIndices();

            return response()->json(['success' => true, 'message' => 'Connection successful! Algolia credentials are valid.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Connection failed: ' . $e->getMessage()]);
        }
    }

    public function syncAlgolia(Request $request)
    {
        try {
            $group = 'integration.algolia';
            $enabled = ThemeSetting::where('group', $group)->where('key', 'enabled')->value('value');
            
            if ($enabled !== '1') {
                return response()->json(['success' => false, 'message' => 'Please enable Algolia and Save Configuration first.']);
            }

            \App\Models\Product::makeAllSearchable();
            
            return response()->json(['success' => true, 'message' => 'Products synced to Algolia successfully!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Sync failed: ' . $e->getMessage()]);
        }
    }

    private function updateAlgolia(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'app_id' => 'required|string|max:255',
            'admin_api_key' => 'required|string|max:255|min:4',
        ]);

        $group = 'integration.algolia';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'app_id'], ['value' => Crypt::encryptString($request->app_id)]);

        if (! str_contains($request->admin_api_key, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'admin_api_key'], ['value' => Crypt::encryptString($request->admin_api_key)]);
        }

        return redirect()->back()->with('success', 'Algolia settings saved successfully.');
    }

    private function updateQikink(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'mode' => 'required|in:test,live',
            'client_id' => 'required|string|max:255',
            'client_secret' => 'required|string|max:255|min:4',
        ]);

        $group = 'integration.qikink';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'mode'], ['value' => $request->mode]);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_id'], ['value' => Crypt::encryptString($request->client_id)]);

        if (! str_contains($request->client_secret, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'client_secret'], ['value' => Crypt::encryptString($request->client_secret)]);
        }

        return redirect()->back()->with('success', 'Qikink settings saved successfully.');
    }

    private function updateShiprocket(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'shiprocket_email' => 'required|string|email|max:255',
            'shiprocket_password' => 'required|string|max:255',
        ]);

        $group = 'integration.shiprocket';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'shiprocket_email'], ['value' => Crypt::encryptString($request->shiprocket_email)]);

        if (! str_contains($request->shiprocket_password, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'shiprocket_password'], ['value' => Crypt::encryptString($request->shiprocket_password)]);
        }

        return redirect()->back()->with('success', 'Shiprocket settings saved successfully.');
    }

    private function updateGoogleMerchant(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
        ]);

        $group = 'integration.google-merchant';
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);

        return redirect()->route('admin.online-store.integrations.index')
            ->with('success', 'Google Merchant settings updated successfully.');
    }

    private function updateGoogleSearchConsole(Request $request)
    {
        $data = $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'site_verification_code' => 'nullable|string|max:255',
        ]);

        $enabled = $request->has('enabled') ? '1' : '0';

        ThemeSetting::updateOrCreate(
            ['group' => 'integration.google-search-console', 'key' => 'enabled'],
            ['value' => $enabled]
        );

        if (isset($data['site_verification_code'])) {
            ThemeSetting::updateOrCreate(
                ['group' => 'integration.google-search-console', 'key' => 'site_verification_code'],
                ['value' => Crypt::encryptString($data['site_verification_code'])]
            );
        }

        return redirect()->route('admin.online-store.integrations.index')
            ->with('success', 'Google Search Console settings updated successfully.');
    }

    private function updateGoogleAnalytics(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'measurement_id' => 'required|string|max:255',
        ]);

        $group = 'integration.google-analytics';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'measurement_id'], ['value' => Crypt::encryptString($request->measurement_id)]);

        return redirect()->back()->with('success', 'Google Analytics settings saved successfully.');
    }

    private function updateZohoSalesIq(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'widget_url' => 'required|string|max:2000',
            'delay_seconds' => 'nullable|integer|min:0|max:30',
        ]);

        $raw = trim((string) $request->input('widget_url'));
        if (preg_match('/https?:\/\/[^"\'\s>]*salesiq\.[^"\'\s>]+/i', $raw, $m)) {
            $widgetUrl = $m[0];
        } else {
            $widgetUrl = $raw;
        }

        if (! filter_var($widgetUrl, FILTER_VALIDATE_URL) || ! str_contains(strtolower($widgetUrl), 'salesiq')) {
            return redirect()->back()
                ->withErrors(['widget_url' => 'Please enter a valid Zoho SalesIQ widget URL (e.g. https://salesiq.zohopublic.in/widget?wc=...) or paste the Zoho SalesIQ script snippet.'])
                ->withInput();
        }

        $group = 'integration.zoho-salesiq';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'widget_url'], ['value' => Crypt::encryptString($widgetUrl)]);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'delay_seconds'], ['value' => (string) $request->input('delay_seconds', '6')]);

        return redirect()->back()->with('success', 'Zoho SalesIQ settings saved successfully.');
    }

    private function updateMetaPixel(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'pixel_id' => 'required|string|max:255',
            'access_token' => 'nullable|string|max:5000',
            'test_event_code' => 'nullable|string|max:255',
        ]);

        $group = 'integration.meta-pixel';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'pixel_id'], ['value' => Crypt::encryptString($request->pixel_id)]);

        if ($request->filled('access_token') && ! str_contains($request->access_token, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'access_token'], ['value' => Crypt::encryptString($request->access_token)]);
        }

        if ($request->filled('test_event_code')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'test_event_code'], ['value' => Crypt::encryptString($request->test_event_code)]);
        } else {
            ThemeSetting::where('group', $group)->where('key', 'test_event_code')->delete();
        }

        return redirect()->back()->with('success', 'Meta Pixel settings saved successfully.');
    }

    private function updateSnapchatPixel(Request $request)
    {
        $request->strictValidate([
            'enabled' => 'nullable|boolean',
            'pixel_id' => 'required|string|max:255',
            'access_token' => 'nullable|string|max:5000',
        ]);

        $group = 'integration.snapchat-pixel';

        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'pixel_id'], ['value' => Crypt::encryptString($request->pixel_id)]);

        if ($request->filled('access_token') && ! str_contains($request->access_token, '****')) {
            ThemeSetting::updateOrCreate(['group' => $group, 'key' => 'access_token'], ['value' => Crypt::encryptString($request->access_token)]);
        }

        return redirect()->back()->with('success', 'Snapchat Pixel settings saved successfully.');
    }

    // ── Zoho Books OAuth ───────────────────────────────────────────────────────

    public function zohoOAuthRedirect(Request $request)
    {
        $group = 'integration.zoho-books';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');
        
        $clientId = $this->maybeDecrypt($rows->get('client_id')?->value ?? '');
        $dataCenter = $rows->get('data_center')?->value ?? '.com';
        
        if (!$clientId) {
            return redirect()->back()->with('error', 'Please save your Client ID first.');
        }

        $redirectUri = route('admin.online-store.integrations.zoho-books.callback');
        $scope = 'ZohoBooks.fullaccess.all';
        $authUrl = "https://accounts.zoho{$dataCenter}/oauth/v2/auth?scope={$scope}&client_id={$clientId}&response_type=code&access_type=offline&redirect_uri={$redirectUri}&prompt=consent";
        
        return redirect()->away($authUrl);
    }

    public function zohoOAuthCallback(Request $request)
    {
        $code = $request->query('code');
        $error = $request->query('error');
        
        if ($error) {
            return redirect()->route('admin.online-store.integrations.show', 'zoho-books')->with('error', 'Zoho OAuth failed: ' . $error);
        }
        
        if (!$code) {
            return redirect()->route('admin.online-store.integrations.show', 'zoho-books')->with('error', 'No authorization code received.');
        }

        $group = 'integration.zoho-books';
        $rows = ThemeSetting::where('group', $group)->get()->keyBy('key');
        
        $clientId = $this->maybeDecrypt($rows->get('client_id')?->value ?? '');
        $clientSecret = $this->maybeDecrypt($rows->get('client_secret')?->value ?? '');
        $dataCenter = $rows->get('data_center')?->value ?? '.com';
        
        $redirectUri = route('admin.online-store.integrations.zoho-books.callback');
        
        try {
            $response = Http::asForm()->post("https://accounts.zoho{$dataCenter}/oauth/v2/token", [
                'grant_type' => 'authorization_code',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'code' => $code,
            ]);
            
            $data = $response->json();
            
            if (isset($data['error'])) {
                return redirect()->route('admin.online-store.integrations.show', 'zoho-books')->with('error', 'Failed to get access token: ' . ($data['error_description'] ?? $data['error']));
            }
            
            if (isset($data['refresh_token'])) {
                ThemeSetting::updateOrCreate(
                    ['group' => $group, 'key' => 'refresh_token'],
                    ['value' => Crypt::encryptString($data['refresh_token']), 'type' => 'string']
                );
            }
            
            // Try fetching organizations to select one automatically
            $accessToken = $data['access_token'];
            $orgResponse = Http::withToken($accessToken)->get("https://www.zohoapis{$dataCenter}/books/v3/organizations");
            
            if ($orgResponse->successful() && isset($orgResponse->json()['organizations'])) {
                $orgs = $orgResponse->json()['organizations'];
                if (count($orgs) > 0) {
                    $orgId = $orgs[0]['organization_id'];
                    ThemeSetting::updateOrCreate(
                        ['group' => $group, 'key' => 'organization_id'],
                        ['value' => Crypt::encryptString($orgId), 'type' => 'string']
                    );
                }
            }
            
            return redirect()->route('admin.online-store.integrations.show', 'zoho-books')->with('success', 'Zoho Books connected successfully!');
            
        } catch (\Exception $e) {
            return redirect()->route('admin.online-store.integrations.show', 'zoho-books')->with('error', 'Connection failed: ' . $e->getMessage());
        }
    }

    public function syncZohoPastOrders(Request $request)
    {
        $count = \App\Models\Order::whereNull('zoho_books_id')
            ->whereNotIn('status', ['pending', 'cancelled', 'failed'])
            ->update([
                'zoho_sync_attempts' => 0,
                'zoho_sync_error' => null
            ]);
        
        return response()->json(['success' => true, 'message' => "Successfully queued {$count} past orders. The cron job will sync them shortly."]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function maybeDecrypt(?string $value): string
    {
        if (! $value) {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Exception) {
            return $value; // Return as-is if not encrypted
        }
    }

    private function maskedSecret(?string $encryptedValue): string
    {
        if (! $encryptedValue) {
            return '';
        }
        try {
            $plain = Crypt::decryptString($encryptedValue);

            return substr($plain, 0, 4).str_repeat('*', max(0, strlen($plain) - 8)).substr($plain, -4);
        } catch (\Exception) {
            return '****';
        }
    }
}
