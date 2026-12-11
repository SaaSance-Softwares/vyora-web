<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @php
            $gaEnabled = false;
            $gaId = '';
            $pixelEnabled = false;
            $pixelId = '';
            $snapchatPixelEnabled = false;
            $snapchatPixelId = '';
            $gscEnabled = false;
            $gscVerificationCode = '';
            $salesIqEnabled = false;
            $salesIqUrl = '';
            $salesIqDelayMs = 6000;
            $storeName = config('app.name', 'Vyora');
            $faviconUrl = asset('favicon.ico');
            $customCodeHeader = '';
            $customCodeBody = '';
            $customCodeFooter = '';
            $headingFont = 'Inter';
            $bodyFont = 'Inter';
            $headingFontFile = '';
            $bodyFontFile = '';

            $cachedTheme = [];
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('theme_settings')) {
                    $cachedTheme = \Illuminate\Support\Facades\Cache::remember('storefront_app_blade_settings', 300, function () {
                        $rows = \App\Models\ThemeSetting::whereIn('key', [
                            'store_name', 'custom_code_header', 'custom_code_body', 'custom_code_footer',
                            'support_email', 'support_phone', 'social_instagram', 'social_facebook', 'social_youtube',
                            'heading_font', 'body_font', 'heading_font_file', 'body_font_file',
                        ])->orWhereIn('group', [
                            'pos_settings', 'logos',
                            'integration.google-analytics', 'integration.meta-pixel',
                            'integration.snapchat-pixel', 'integration.google-search-console',
                            'integration.zoho-salesiq',
                        ])->get(['group', 'key', 'value']);

                        $byKey = [];
                        $byGroupKey = [];
                        foreach ($rows as $row) {
                            $byKey[$row->key] = $row->value;
                            $byGroupKey[$row->group . '.' . $row->key] = $row->value;
                        }
                        return ['byKey' => $byKey, 'byGroupKey' => $byGroupKey];
                    });
                }
            } catch (\Exception $e) {}

            $tsKey = fn (string $k, $default = null) => $cachedTheme['byKey'][$k] ?? $default;
            $tsGroupKey = fn (string $g, string $k, $default = null) => $cachedTheme['byGroupKey'][$g . '.' . $k] ?? $default;

            // Detect POS or Admin route — skip all tracking/chat/custom scripts on POS & Admin
            $posUrl = ltrim((string) $tsGroupKey('pos_settings', 'pos_url', 'pos'), '/') ?: 'pos';
            $isPosRoute = request()->is($posUrl) || request()->is($posUrl . '/*') || request()->routeIs('pos.*');
            $adminPath = ltrim((string) config('app.admin_path', 'admin'), '/');
            $isAdminRoute = ($adminPath !== '' && (request()->is($adminPath) || request()->is($adminPath . '/*')))
                || request()->is('admin') || request()->is('admin/*')
                || request()->routeIs('admin.*');
            $skipTracking = $isPosRoute || $isAdminRoute;

            $headingFont = $tsKey('heading_font') ?: 'Inter';
            $bodyFont = $tsKey('body_font') ?: 'Inter';
            $headingFontFile = $tsKey('heading_font_file') ?: '';
            $bodyFontFile = $tsKey('body_font_file') ?: '';

            if (!$skipTracking && !empty($cachedTheme)) {
                try {
                    if ($dbStoreName = $tsKey('store_name')) {
                        $storeName = $dbStoreName;
                    }

                    if ($dbFavicon = $tsGroupKey('logos', 'favicon')) {
                        $faviconUrl = asset($dbFavicon);
                    }

                    $gaEnabled = $tsGroupKey('integration.google-analytics', 'enabled') === '1';
                    if ($gaEnabled && ($encGa = $tsGroupKey('integration.google-analytics', 'measurement_id'))) {
                        $gaId = \Illuminate\Support\Facades\Crypt::decryptString($encGa);
                    }

                    $pixelEnabled = $tsGroupKey('integration.meta-pixel', 'enabled') === '1';
                    if ($pixelEnabled && ($encPixel = $tsGroupKey('integration.meta-pixel', 'pixel_id'))) {
                        $pixelId = \Illuminate\Support\Facades\Crypt::decryptString($encPixel);
                    }

                    $snapchatPixelEnabled = $tsGroupKey('integration.snapchat-pixel', 'enabled') === '1';
                    if ($snapchatPixelEnabled && ($encSnap = $tsGroupKey('integration.snapchat-pixel', 'pixel_id'))) {
                        $snapchatPixelId = \Illuminate\Support\Facades\Crypt::decryptString($encSnap);
                    }

                    $gscEnabled = $tsGroupKey('integration.google-search-console', 'enabled') === '1';
                    if ($gscEnabled && ($encGsc = $tsGroupKey('integration.google-search-console', 'site_verification_code'))) {
                        $gscVerificationCode = \Illuminate\Support\Facades\Crypt::decryptString($encGsc);
                    }

                    $salesIqEnabled = $tsGroupKey('integration.zoho-salesiq', 'enabled') === '1';
                    if ($salesIqEnabled && ($encSalesIq = $tsGroupKey('integration.zoho-salesiq', 'widget_url'))) {
                        $salesIqUrl = \Illuminate\Support\Facades\Crypt::decryptString($encSalesIq);
                    }
                    $salesIqDelayMs = max(0, (int) $tsGroupKey('integration.zoho-salesiq', 'delay_seconds', 6)) * 1000;

                    $deferSalesIq = function (?string $html): string {
                        if (! $html) return '';
                        return (string) preg_replace(
                            '/\bsrc=(["\'])(https?:\/\/[^"\']*salesiq\.[^"\']*)\1/i',
                            'data-delayed-src=$1$2$1',
                            $html
                        );
                    };
                    $customCodeHeader = $deferSalesIq($tsKey('custom_code_header', ''));
                    $customCodeBody   = $deferSalesIq($tsKey('custom_code_body', ''));
                    $customCodeFooter = $deferSalesIq($tsKey('custom_code_footer', ''));

                    // AEO Organization Schema variables
                    $orgEmail    = $tsKey('support_email');
                    $orgPhone    = $tsKey('support_phone');
                    $socialInsta = $tsKey('social_instagram');
                    $socialFb    = $tsKey('social_facebook');
                    $socialYt    = $tsKey('social_youtube');

                    $orgSameAs = array_filter([$socialInsta, $socialFb, $socialYt]);

                    $homeUrl = rtrim(url('/'), '/') . '/';
                    $hostName = request()->getHost();

                    $globalOrgSchema = [
                        "@context" => "https://schema.org",
                        "@type" => "Organization",
                        "name" => $storeName,
                        "url" => $homeUrl,
                        "logo" => $faviconUrl
                    ];

                    $websiteSchema = [
                        "@context" => "https://schema.org",
                        "@type" => "WebSite",
                        "name" => $storeName,
                        "alternateName" => array_values(array_unique(array_filter([
                            str_replace(' ', '', $storeName),
                            $hostName,
                        ]))),
                        "url" => $homeUrl,
                        "potentialAction" => [
                            "@type" => "SearchAction",
                            "target" => rtrim(url('/'), '/') . '/search?q={search_term_string}',
                            "query-input" => "required name=search_term_string"
                        ]
                    ];
                    if ($orgEmail) $globalOrgSchema['email'] = $orgEmail;
                    if ($orgPhone) $globalOrgSchema['telephone'] = $orgPhone;
                    if (!empty($orgSameAs)) $globalOrgSchema['sameAs'] = array_values($orgSameAs);
                } catch (\Exception $e) {
                    // Ignore errors during migration or missing DB
                }
            }
        @endphp

        <title inertia>{{ isset($og_title) && $og_title && !str_contains($og_title, $storeName) ? $og_title . ' - ' . $storeName : ($og_title ?? $storeName) }}</title>
        
        <link rel="canonical" href="{{ url()->current() }}" />
        
        <meta head-key="description" name="description" inertia content="{{ $og_description ?? 'Shop the latest streetwear and fashion at ' . $storeName }}" />
        @if(isset($meta_keywords) && $meta_keywords)
            <meta head-key="keywords" name="keywords" inertia content="{{ $meta_keywords }}" />
        @endif
        
        <meta property="og:site_name" content="{{ $storeName }}" />
        <meta name="application-name" content="{{ $storeName }}" />
        <meta name="apple-mobile-web-app-title" content="{{ $storeName }}" />
        <meta head-key="og:title" property="og:title" inertia content="{{ $og_title ?? $storeName }}" />
        <meta head-key="og:description" property="og:description" inertia content="{{ $og_description ?? 'Shop the latest streetwear and fashion at ' . $storeName }}" />
        <meta head-key="twitter:description" name="twitter:description" inertia content="{{ $og_description ?? 'Shop the latest streetwear and fashion at ' . $storeName }}" />
        
        @if(isset($og_image) && $og_image)
            <meta property="og:image" content="{{ $og_image }}" />
            <meta name="twitter:image" content="{{ $og_image }}" />
            <meta name="twitter:card" content="summary_large_image" />
        @else
            <meta property="og:image" content="{{ $faviconUrl }}" />
            <meta name="twitter:image" content="{{ $faviconUrl }}" />
            <meta name="twitter:card" content="summary" />
        @endif
        
        <meta property="og:url" content="{{ $og_url ?? url()->current() }}" />
        
                <!-- Google Search Console optimized static favicons (generated automatically on upload) -->
        <link rel="icon" type="image/png" sizes="192x192" href="/favicon.png">
        <link rel="shortcut icon" href="/favicon.ico">
        <!-- Fallback for dynamic hashing if needed -->
        <link rel="icon" href="{{ $faviconUrl }}">

        @if(isset($preload_image) && $preload_image)
            <link rel="preload" as="image" href="{{ $preload_image }}" fetchpriority="high" />
        @endif

        <!-- Fonts (self-hosted or non-blocking Google Fonts) -->
        @php
            $googleFontFamilies = collect([
                $headingFontFile ? null : $headingFont,
                $bodyFontFile ? null : $bodyFont,
            ])->filter()->unique();

            $fontQuery = $googleFontFamilies
                ->map(fn ($f) => 'family=' . str_replace(' ', '+', $f) . ':wght@400;500;600;700')
                ->implode('&');
        @endphp
        @if($headingFontFile)
            @php $headingExt = strtolower(pathinfo($headingFontFile, PATHINFO_EXTENSION)) ?: 'woff2'; @endphp
            <link rel="preload" as="font" type="font/{{ $headingExt }}" href="{{ asset($headingFontFile) }}" crossorigin>
        @endif
        @if($bodyFontFile && $bodyFontFile !== $headingFontFile)
            @php $bodyExt = strtolower(pathinfo($bodyFontFile, PATHINFO_EXTENSION)) ?: 'woff2'; @endphp
            <link rel="preload" as="font" type="font/{{ $bodyExt }}" href="{{ asset($bodyFontFile) }}" crossorigin>
        @endif
        @if($headingFontFile || $bodyFontFile)
            <style>
                @if($headingFontFile)
                @php $headingExt = strtolower(pathinfo($headingFontFile, PATHINFO_EXTENSION)) ?: 'woff2'; @endphp
                @font-face {
                    font-family: '{{ $headingFont }}';
                    src: url('{{ asset($headingFontFile) }}') format('{{ $headingExt }}');
                    font-weight: 100 900;
                    font-style: normal;
                    font-display: swap;
                }
                @endif
                @if($bodyFontFile && ($bodyFont !== $headingFont || !$headingFontFile))
                @php $bodyExt = strtolower(pathinfo($bodyFontFile, PATHINFO_EXTENSION)) ?: 'woff2'; @endphp
                @font-face {
                    font-family: '{{ $bodyFont }}';
                    src: url('{{ asset($bodyFontFile) }}') format('{{ $bodyExt }}');
                    font-weight: 100 900;
                    font-style: normal;
                    font-display: swap;
                }
                @endif
            </style>
        @endif
        @if($fontQuery !== '')
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $fontQuery }}&display=swap" media="print" onload="this.media='all'">
            <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $fontQuery }}&display=swap"></noscript>
        @endif

        @if($gscEnabled && $gscVerificationCode)
            <meta name="google-site-verification" content="{{ $gscVerificationCode }}" />
        @endif

        <script>
            function initTrackingScripts() {
                const consentRaw = localStorage.getItem('cookie_consent');
                let consent = {};
                if (consentRaw && consentRaw !== 'essential') {
                    try {
                        consent = JSON.parse(consentRaw);
                    } catch(e) {
                        if (consentRaw === 'all') {
                            consent = { google_analytics: true, meta_pixel: true, snapchat_pixel: true };
                        }
                    }
                }

                @if($gaEnabled && $gaId)
                window.dataLayer = window.dataLayer || [];
                window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };
                var gaConsentState = consent.google_analytics ? 'granted' : 'denied';
                var gaConsentPayload = {
                    analytics_storage: gaConsentState,
                    ad_storage: gaConsentState,
                    ad_user_data: gaConsentState,
                    ad_personalization: gaConsentState
                };

                if (!window.gaInitialized) {
                    window.gaInitialized = true;
                    window.gtag('consent', 'default', {
                        ...gaConsentPayload,
                        wait_for_update: 500
                    });
                    let ga = document.createElement('script');
                    ga.async = true;
                    ga.crossOrigin = 'anonymous';
                    ga.src = "https://www.googletagmanager.com/gtag/js?id={{ $gaId }}";
                    document.head.appendChild(ga);
                    window.gtag('js', new Date());
                    window.gtag('config', '{{ $gaId }}');
                } else {
                    window.gtag('consent', 'update', gaConsentPayload);
                }
                @endif

                @if($pixelEnabled && $pixelId)
                if (consent.meta_pixel && !window.metaInitialized) {
                    window.metaInitialized = true;
                    !function(f,b,e,v,n,t,s)
                    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
                    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
                    n.queue=[];t=b.createElement(e);t.async=!0;
                    t.src=v;s=b.getElementsByTagName(e)[0];
                    s.parentNode.insertBefore(t,s)}(window, document,'script',
                    'https://connect.facebook.net/en_US/fbevents.js');
                    fbq('init', '{{ $pixelId }}');
                    fbq('track', 'PageView');
                    if (Array.isArray(window.__pendingFbqEvents)) {
                        window.__pendingFbqEvents.forEach(function(evt) {
                            fbq(evt[0], evt[1], evt[2], evt[3]);
                        });
                        window.__pendingFbqEvents = [];
                    }
                }
                @endif

                @if($snapchatPixelEnabled && $snapchatPixelId)
                if (consent.snapchat_pixel && !window.snapInitialized) {
                    window.snapInitialized = true;
                    (function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function()
                    {a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};
                    a.queue=[];var s='script';r=t.createElement(s);r.async=!0;
                    r.src=n;var u=t.getElementsByTagName(s)[0];
                    u.parentNode.insertBefore(r,u);})(window,document,
                    'https://sc-static.net/scevent.min.js');
                    snaptr('init', '{{ $snapchatPixelId }}');
                    snaptr('track', 'PAGE_VIEW');
                    if (Array.isArray(window.__pendingSnapEvents)) {
                        window.__pendingSnapEvents.forEach(function(evt) {
                            snaptr(evt[0], evt[1], evt[2]);
                        });
                        window.__pendingSnapEvents = [];
                    }
                }
                @endif
            }
            
            // Load tracking scripts 1.2s after page load (or immediately when user accepts consent)
            function scheduleTrackingInit() {
                setTimeout(initTrackingScripts, 1200);
            }

            if (document.readyState === 'complete') {
                scheduleTrackingInit();
            } else {
                window.addEventListener('load', scheduleTrackingInit, { once: true });
            }

            // Run immediately when user grants/updates consent
            window.addEventListener('cookie_consent_updated', function() {
                initTrackingScripts();
            });

            // Delay heavy chat widgets (Zoho SalesIQ integration or Custom Code) until first interaction or configured delay
            (function() {
                var loaded = false;
                function loadDelayedWidgets() {
                    if (loaded) return;
                    loaded = true;
                    @if(!$skipTracking && $salesIqEnabled && $salesIqUrl)
                    if (!document.getElementById('zsiqscript')) {
                        window.$zoho = window.$zoho || {};
                        window.$zoho.salesiq = window.$zoho.salesiq || { ready: function() {} };
                        var ziq = document.createElement('script');
                        ziq.id = 'zsiqscript';
                        ziq.src = @json($salesIqUrl);
                        ziq.async = true;
                        document.body.appendChild(ziq);
                    }
                    @endif
                    document.querySelectorAll('script[data-delayed-src]').forEach(function(el) {
                        var s = document.createElement('script');
                        s.src = el.getAttribute('data-delayed-src');
                        s.async = true;
                        if (el.id) s.id = el.id;
                        document.body.appendChild(s);
                        el.remove();
                    });
                }
                var delayMs = {{ (int) $salesIqDelayMs }};
                ['pointerdown', 'keydown', 'touchstart'].forEach(function(evt) {
                    window.addEventListener(evt, loadDelayedWidgets, { once: true, passive: true });
                });
                if (document.readyState === 'complete') {
                    setTimeout(loadDelayedWidgets, delayMs);
                } else {
                    window.addEventListener('load', function() { setTimeout(loadDelayedWidgets, delayMs); }, { once: true });
                }
            })();
        </script>

        <!-- Scripts -->
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead

        @if(isset($globalOrgSchema))
            <script type="application/ld+json">
                {!! json_encode($globalOrgSchema) !!}
            </script>
            <script type="application/ld+json">
                {!! json_encode($websiteSchema) !!}
            </script>
        @endif
        
        @if(isset($json_ld) && $json_ld)
            <script type="application/ld+json">
                {!! is_array($json_ld) ? json_encode($json_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $json_ld !!}
            </script>
        @endif

        {!! $customCodeHeader ?? '' !!}
    </head>
    <body class="font-sans antialiased">
        {!! $customCodeBody ?? '' !!}
        
        @if(isset($bot_html) && $bot_html)
            <noscript>
                {!! $bot_html !!}
            </noscript>
        @endif

        @inertia
        
        {!! $customCodeFooter ?? '' !!}
    </body>
</html>
