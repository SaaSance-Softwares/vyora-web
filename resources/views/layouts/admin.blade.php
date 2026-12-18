<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }} Admin</title>
    
    @php
        $faviconUrl = \Illuminate\Support\Facades\Cache::remember('site_favicon', 86400, function() {
            return \App\Models\ThemeSetting::where('group', 'logos')->where('key', 'favicon')->value('value');
        });
    @endphp
    @if($faviconUrl)
        <link rel="icon" href="{{ asset($faviconUrl) }}">
    @endif

    <!-- PWA Setup -->
    <link rel="manifest" href="{{ route('admin.manifest') }}">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="{{ asset('favicon.ico') }}">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register("{{ asset('sw.js') }}").then(function(registration) {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
    </style>
    @stack('styles')
</head>

@php
    $pendingReviewsCount = \App\Models\Review::where('is_approved', false)->count();
    $isWhatsappEnabled = \App\Models\ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'enabled')->value('value') === '1';
    $isTwilioEnabled = \App\Models\ThemeSetting::where('group', 'integration.twilio')->where('key', 'enabled')->value('value') === '1';
    $isSmtpEnabled = \App\Models\ThemeSetting::where('group', 'integration.smtp')->where('key', 'enabled')->value('value') === '1';
    $hasWhatsappUnread = $isWhatsappEnabled && \App\Models\WhatsappMessage::where('direction', 'inbound')->where('status', '!=', 'read')->exists();
    $mobileAppKey = \App\Models\ThemeSetting::where('group', 'mobile_app')->where('key', 'api_key')->value('value');
    $isMobileAppBuildEnabled = !empty($mobileAppKey) && \App\Models\ThemeSetting::where('group', 'mobile_app')->where('key', 'build_enabled')->value('value') === '1';
    $isPosEnabled = \App\Models\ThemeSetting::where('group', 'pos_settings')->where('key', 'pos_enabled')->value('value') === '1';

    $analysisUrl = Route::has('admin.analysis.index') ? route('admin.analysis.index') : url(config('app.admin_path', 'occ').'/analysis');
    $widgetUrl = Route::has('admin.online-store.widget-customisation.index')
        ? route('admin.online-store.widget-customisation.index')
        : (Route::has('admin.online-store.pdp-settings.index')
            ? route('admin.online-store.pdp-settings.index')
            : url(config('app.admin_path', 'admin').'/online-store/widget-customisation'));
    $cartDrawerUrl = Route::has('admin.online-store.cart-drawer.index')
        ? route('admin.online-store.cart-drawer.index')
        : url(config('app.admin_path', 'admin').'/online-store/cart-drawer');

    $activeGroup = null;
    if (request()->routeIs('admin.orders.*', 'admin.returns.*', 'admin.customers.*', 'admin.abandoned-carts.*', 'admin.reviews.*')) {
        $activeGroup = 'sales';
    } elseif (request()->routeIs('admin.whatsapp.*', 'admin.sms-templates.*', 'admin.email-templates.*')) {
        $activeGroup = 'comms';
    } elseif (request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.collections.*', 'admin.attributes.*', 'admin.size-charts.*', 'admin.upload')) {
        $activeGroup = 'catalog';
    } elseif (request()->routeIs('admin.online-store.marketing.*', 'admin.online-store.coupons.*', 'admin.online-store.gift-cards.*', 'admin.online-store.referrals.*', 'admin.newsletter-subscribers.*')) {
        $activeGroup = 'marketing';
    } elseif (request()->routeIs('admin.online-store.navbar-settings.*', 'admin.online-store.footer-settings.*', 'admin.online-store.mnpages.*', 'admin.online-store.product-card-settings.*', 'admin.online-store.widget-customisation.*', 'admin.online-store.pdp-settings.*', 'admin.online-store.cart-drawer.*', 'admin.online-store.policy-settings.*', 'admin.legal-pages.*', 'admin.online-store.custom-code.*')) {
        $activeGroup = 'storefront';
    } elseif (request()->routeIs('admin.online-store.general-settings.*', 'admin.online-store.tax-shipping.*', 'admin.order-statuses.*', 'admin.online-store.delivery-timelines.*', 'admin.online-store.delivery-pins.*', 'admin.online-store.localization.*', 'admin.online-store.auth-settings.*', 'admin.settings.redirects.*', 'admin.online-store.integrations.*')) {
        $activeGroup = 'store_config';
    } elseif (request()->routeIs('admin.mobile-app.*')) {
        $activeGroup = 'mobile_app';
    } elseif (request()->routeIs('admin.pos-analysis.*', 'admin.pos-settings.*', 'admin.pos-markets.*')) {
        $activeGroup = 'pos';
    } elseif (request()->routeIs('admin.settings.*')) {
        $activeGroup = 'system';
    }

    $adminSearchItems = [
        ['title' => 'Dashboard', 'section' => 'Overview', 'url' => route('admin.dashboard'), 'keywords' => 'home stats overview'],
        ['title' => 'Analysis', 'section' => 'Overview', 'url' => $analysisUrl, 'keywords' => 'analytics traffic revenue'],
        ['title' => 'Orders', 'section' => 'Sales & Customers', 'url' => route('admin.orders.index'), 'keywords' => 'sales shipments invoices'],
        ['title' => 'Returns (RMA)', 'section' => 'Sales & Customers', 'url' => route('admin.returns.index'), 'keywords' => 'refunds exchanges rma'],
        ['title' => 'Customers', 'section' => 'Sales & Customers', 'url' => route('admin.customers.index'), 'keywords' => 'users buyers accounts'],
        ['title' => 'Abandoned Carts', 'section' => 'Sales & Customers', 'url' => route('admin.abandoned-carts.index'), 'keywords' => 'checkout recovery'],
        ['title' => 'Reviews', 'section' => 'Sales & Customers', 'url' => route('admin.reviews.index'), 'keywords' => 'ratings moderation'],
        ['title' => 'Products', 'section' => 'Catalog & Inventory', 'url' => route('admin.products.index'), 'keywords' => 'items catalog skus'],
        ['title' => 'Categories', 'section' => 'Catalog & Inventory', 'url' => route('admin.categories.index'), 'keywords' => 'taxonomy'],
        ['title' => 'Collections', 'section' => 'Catalog & Inventory', 'url' => route('admin.collections.index'), 'keywords' => 'curated groups'],
        ['title' => 'Attributes', 'section' => 'Catalog & Inventory', 'url' => route('admin.attributes.index'), 'keywords' => 'colors sizes variants'],
        ['title' => 'Size Charts', 'section' => 'Catalog & Inventory', 'url' => route('admin.size-charts.index'), 'keywords' => 'measurements fit'],
        ['title' => 'Bulk Upload', 'section' => 'Catalog & Inventory', 'url' => route('admin.upload'), 'keywords' => 'csv import'],
        ['title' => 'WhatsApp Marketing', 'section' => 'Marketing & Growth', 'url' => route('admin.online-store.marketing.whatsapp.index'), 'keywords' => 'campaigns broadcast'],
        ['title' => 'Coupons', 'section' => 'Marketing & Growth', 'url' => route('admin.online-store.coupons.index'), 'keywords' => 'discounts promo codes'],
        ['title' => 'Gift Cards', 'section' => 'Marketing & Growth', 'url' => route('admin.online-store.gift-cards.index'), 'keywords' => 'vouchers'],
        ['title' => 'Refer & Earn', 'section' => 'Marketing & Growth', 'url' => route('admin.online-store.referrals.index'), 'keywords' => 'referrals affiliates'],
        ['title' => 'Email Subscribers', 'section' => 'Marketing & Growth', 'url' => route('admin.newsletter-subscribers.index'), 'keywords' => 'newsletter'],
        ['title' => 'Search Queries', 'section' => 'Marketing & Growth', 'url' => route('admin.online-store.marketing.search-queries.index'), 'keywords' => 'search analytics'],
        ['title' => 'Menu / Nav Bar', 'section' => 'Storefront Design', 'url' => route('admin.online-store.navbar-settings.index'), 'keywords' => 'header navigation links'],
        ['title' => 'Footer', 'section' => 'Storefront Design', 'url' => route('admin.online-store.footer-settings.index'), 'keywords' => 'footer links'],
        ['title' => 'Pages', 'section' => 'Storefront Design', 'url' => route('admin.online-store.mnpages.index'), 'keywords' => 'page builder home landing'],
        ['title' => 'Product Card', 'section' => 'Storefront Design', 'url' => route('admin.online-store.product-card-settings.index'), 'keywords' => 'grid card design'],
        ['title' => 'Widget Customisation', 'section' => 'Storefront Design', 'url' => $widgetUrl, 'keywords' => 'pdp widgets'],
        ['title' => 'Cart Offcanvas', 'section' => 'Storefront Design', 'url' => $cartDrawerUrl, 'keywords' => 'cart drawer upsell'],
        ['title' => 'Short PDP Policies', 'section' => 'Storefront Design', 'url' => route('admin.online-store.policy-settings.index'), 'keywords' => 'shipping returns badges'],
        ['title' => 'Legal & Policy Pages', 'section' => 'Storefront Design', 'url' => route('admin.legal-pages.index'), 'keywords' => 'privacy terms'],
        ['title' => 'Custom Code', 'section' => 'Storefront Design', 'url' => route('admin.online-store.custom-code.index'), 'keywords' => 'scripts head css'],
        ['title' => 'Store Settings', 'section' => 'Store Configuration', 'url' => route('admin.online-store.general-settings.index'), 'keywords' => 'general logo favicon fonts typography colors'],
        ['title' => 'Tax & Shipping', 'section' => 'Store Configuration', 'url' => route('admin.online-store.tax-shipping.index'), 'keywords' => 'gst rates delivery charges'],
        ['title' => 'Order Statuses', 'section' => 'Store Configuration', 'url' => route('admin.order-statuses.index'), 'keywords' => 'workflow'],
        ['title' => 'Delivery Timelines', 'section' => 'Store Configuration', 'url' => route('admin.online-store.delivery-timelines.index'), 'keywords' => 'eta shipping days'],
        ['title' => 'Delivery PINs', 'section' => 'Store Configuration', 'url' => route('admin.online-store.delivery-pins.index'), 'keywords' => 'pincodes serviceability'],
        ['title' => 'Localization', 'section' => 'Store Configuration', 'url' => route('admin.online-store.localization.index'), 'keywords' => 'currency timezone'],
        ['title' => 'Auth Settings', 'section' => 'Store Configuration', 'url' => route('admin.online-store.auth-settings.index'), 'keywords' => 'login otp google'],
        ['title' => '301 Redirects', 'section' => 'Store Configuration', 'url' => route('admin.settings.redirects.index'), 'keywords' => 'seo urls'],
        ['title' => 'Integrations', 'section' => 'Store Configuration', 'url' => route('admin.online-store.integrations.index'), 'keywords' => 'meta pixel clarity razorpay shiprocket'],
        ['title' => 'API & Security Keys', 'section' => 'Mobile App', 'url' => route('admin.mobile-app.keys'), 'keywords' => 'mobile tokens'],
        ['title' => 'App UI Customisation', 'section' => 'Mobile App', 'url' => route('admin.mobile-app.ui'), 'keywords' => 'mobile theme'],
        ['title' => 'App Home Page', 'section' => 'Mobile App', 'url' => route('admin.mobile-app.home-designer'), 'keywords' => 'mobile layout'],
        ['title' => 'Point of Sale Setting', 'section' => 'Point of Sale', 'url' => route('admin.pos-settings.index'), 'keywords' => 'pos'],
        ['title' => 'Admin Setting', 'section' => 'System & Admin', 'url' => route('admin.settings.index'), 'keywords' => 'profile password'],
        ['title' => 'Admin User Setting', 'section' => 'System & Admin', 'url' => route('admin.settings.users'), 'keywords' => 'staff roles'],
        ['title' => 'Cron Jobs', 'section' => 'System & Admin', 'url' => route('admin.settings.cron'), 'keywords' => 'scheduler'],
        ['title' => 'System Logs', 'section' => 'System & Admin', 'url' => route('admin.settings.logs'), 'keywords' => 'errors debug'],
        ['title' => 'System Updates', 'section' => 'System & Admin', 'url' => route('admin.settings.update.index'), 'keywords' => 'version upgrade'],
        ['title' => 'Project Vyora', 'section' => 'System & Admin', 'url' => route('admin.settings.vyora'), 'keywords' => 'about license'],
    ];
    if ($isWhatsappEnabled) {
        $adminSearchItems[] = ['title' => 'WhatsApp Chat', 'section' => 'Communications', 'url' => route('admin.whatsapp.index'), 'keywords' => 'inbox messages'];
        $adminSearchItems[] = ['title' => 'WhatsApp Templates', 'section' => 'Communications', 'url' => route('admin.whatsapp.templates.index'), 'keywords' => 'templates'];
    }
    if ($isTwilioEnabled) {
        $adminSearchItems[] = ['title' => 'SMS Templates', 'section' => 'Communications', 'url' => route('admin.sms-templates.index'), 'keywords' => 'twilio sms'];
    }
    if ($isSmtpEnabled) {
        $adminSearchItems[] = ['title' => 'Email Templates', 'section' => 'Communications', 'url' => route('admin.email-templates.index'), 'keywords' => 'smtp mail'];
    }
    if ($isMobileAppBuildEnabled) {
        $adminSearchItems[] = ['title' => 'App Dashboard', 'section' => 'Mobile App', 'url' => route('admin.mobile-app.dashboard'), 'keywords' => 'mobile overview'];
        $adminSearchItems[] = ['title' => 'App Analytics', 'section' => 'Mobile App', 'url' => route('admin.mobile-app.analytics'), 'keywords' => 'mobile stats'];
    }
    if ($isPosEnabled) {
        $adminSearchItems[] = ['title' => 'POS Analysis', 'section' => 'Point of Sale', 'url' => route('admin.pos-analysis.index'), 'keywords' => 'pos stats'];
        $adminSearchItems[] = ['title' => 'Store & Inventory', 'section' => 'Point of Sale', 'url' => route('admin.pos-markets.index'), 'keywords' => 'pos stores'];
    }
@endphp

<body class="bg-gray-100 antialiased" x-data="adminNavShell({{ Js::from($adminSearchItems) }}, {{ Js::from($activeGroup) }})" @keydown.window="handleGlobalKeydown($event)">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full z-40">
            <div class="px-4 pt-4 pb-3 border-b border-gray-100 flex-shrink-0 space-y-3">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2.5 px-1">
                    <div class="bg-black p-1.5 rounded-lg">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </div>
                    <span class="text-lg font-bold tracking-tight text-gray-900">Admin</span>
                </a>

                <button
                    type="button"
                    @click="openSearch()"
                    class="w-full flex items-center justify-between px-2.5 py-1.5 text-xs text-gray-500 bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-lg transition-colors"
                >
                    <span class="flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <span>Quick search...</span>
                    </span>
                    <kbd x-text="shortcutLabel" class="px-1.5 py-0.5 text-[10px] font-medium text-gray-400 bg-white border border-gray-200 rounded whitespace-nowrap">Ctrl + K</kbd>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5 custom-scrollbar">
                <!-- Pinned Top Links -->
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2.5 px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ $analysisUrl }}" class="flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ (request()->routeIs('admin.analysis.*') || request()->is('*/analysis*')) ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                    <span class="flex items-center space-x-2.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        <span>Analysis</span>
                    </span>
                    <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-700 rounded">Beta</span>
                </a>

                <!-- Recents Dropdown -->
                <div x-show="recents.length > 0" x-cloak class="pt-1">
                    <button
                        type="button"
                        @click="toggleGroup('recents')"
                        class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="font-medium">Recents</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('recents') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('recents')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <template x-for="item in recents.slice(0, 4)" :key="item.url">
                            <a :href="item.url" class="block px-2.5 py-1.5 rounded-md text-xs text-gray-600 hover:bg-gray-50 hover:text-gray-900 truncate" x-text="item.title"></a>
                        </template>
                    </div>
                </div>

                <div class="my-2 border-t border-gray-100"></div>

                <!-- 1. Sales & Customers -->
                <div>
                    <button type="button" @click="toggleGroup('sales')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'sales' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            <span>Sales &amp; Customers</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            @if($pendingReviewsCount > 0)
                                <span class="bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">{{ $pendingReviewsCount }}</span>
                            @endif
                            <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('sales') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </span>
                    </button>
                    <div x-show="isOpen('sales')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.orders.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.orders.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Orders</a>
                        <a href="{{ route('admin.returns.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.returns.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Returns (RMA)</a>
                        <a href="{{ route('admin.customers.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.customers.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Customers</a>
                        <a href="{{ route('admin.abandoned-carts.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.abandoned-carts.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Abandoned Carts</a>
                        <a href="{{ route('admin.reviews.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.reviews.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                            <span>Reviews</span>
                            @if($pendingReviewsCount > 0)
                                <span class="bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">{{ $pendingReviewsCount }}</span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- 2. Catalog & Inventory -->
                <div>
                    <button type="button" @click="toggleGroup('catalog')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'catalog' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            <span>Catalog &amp; Inventory</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('catalog') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('catalog')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.products.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.products.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Products</a>
                        <a href="{{ route('admin.categories.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.categories.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Categories</a>
                        <a href="{{ route('admin.collections.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.collections.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Collections</a>
                        <a href="{{ route('admin.attributes.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.attributes.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Attributes</a>
                        <a href="{{ route('admin.size-charts.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.size-charts.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Size Charts</a>
                        <a href="{{ route('admin.upload') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.upload') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Bulk Upload</a>
                    </div>
                </div>

                <!-- 3. Communications -->
                @if($isWhatsappEnabled || $isTwilioEnabled || $isSmtpEnabled)
                <div>
                    <button type="button" @click="toggleGroup('comms')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'comms' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            <span>Communications</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            @if($hasWhatsappUnread)
                                <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                            @endif
                            <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('comms') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </span>
                    </button>
                    <div x-show="isOpen('comms')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        @if($isWhatsappEnabled)
                        <a href="{{ route('admin.whatsapp.index') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.whatsapp.index', 'admin.whatsapp.messages') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                            <span>WhatsApp Chat</span>
                            @if($hasWhatsappUnread)<span class="w-2 h-2 bg-red-500 rounded-full"></span>@endif
                        </a>
                        <a href="{{ route('admin.whatsapp.templates.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.whatsapp.templates.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">WhatsApp Templates</a>
                        @endif
                        @if($isTwilioEnabled)
                        <a href="{{ route('admin.sms-templates.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.sms-templates.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">SMS Templates</a>
                        @endif
                        @if($isSmtpEnabled)
                        <a href="{{ route('admin.email-templates.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.email-templates.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Email Templates</a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- 4. Marketing & Growth -->
                <div>
                    <button type="button" @click="toggleGroup('marketing')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'marketing' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                            <span>Marketing &amp; Growth</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('marketing') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('marketing')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.online-store.marketing.whatsapp.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.marketing.whatsapp.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">WhatsApp Marketing</a>
                        <a href="{{ route('admin.online-store.coupons.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.coupons.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Coupons</a>
                        <a href="{{ route('admin.online-store.gift-cards.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.gift-cards.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Gift Cards</a>
                        <a href="{{ route('admin.online-store.referrals.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.referrals.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Refer &amp; Earn</a>
                        <a href="{{ route('admin.newsletter-subscribers.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.newsletter-subscribers.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Email Subscribers</a>
                        <a href="{{ route('admin.online-store.marketing.search-queries.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.marketing.search-queries.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Search Queries</a>
                    </div>
                </div>

                <!-- 5. Storefront Design -->
                <div>
                    <button type="button" @click="toggleGroup('storefront')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'storefront' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            <span>Storefront Design</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('storefront') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('storefront')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.online-store.navbar-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.navbar-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Menu / Nav Bar</a>
                        <a href="{{ route('admin.online-store.footer-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.footer-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Footer</a>
                        <a href="{{ route('admin.online-store.mnpages.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.mnpages.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Pages</a>
                        <a href="{{ route('admin.online-store.product-card-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.product-card-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Product Card</a>
                        <a href="{{ $widgetUrl }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.widget-customisation.*') || request()->routeIs('admin.online-store.pdp-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Widget Customisation</a>
                        <a href="{{ $cartDrawerUrl }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.cart-drawer.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Cart Offcanvas</a>
                        <a href="{{ route('admin.online-store.policy-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.policy-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Short PDP Policies</a>
                        <a href="{{ route('admin.legal-pages.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.legal-pages.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Legal &amp; Policy Pages</a>
                        <a href="{{ route('admin.online-store.custom-code.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.custom-code.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Custom Code</a>
                    </div>
                </div>

                <!-- 6. Store Configuration -->
                <div>
                    <button type="button" @click="toggleGroup('store_config')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'store_config' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>Store Configuration</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('store_config') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('store_config')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.online-store.general-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.general-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Store Settings</a>
                        <a href="{{ route('admin.online-store.tax-shipping.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.tax-shipping.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Tax &amp; Shipping</a>
                        <a href="{{ route('admin.order-statuses.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.order-statuses.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Order Statuses</a>
                        <a href="{{ route('admin.online-store.delivery-timelines.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.delivery-timelines.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Delivery Timelines</a>
                        <a href="{{ route('admin.online-store.delivery-pins.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.delivery-pins.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Delivery PINs</a>
                        <a href="{{ route('admin.online-store.localization.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.localization.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Localization</a>
                        <a href="{{ route('admin.online-store.auth-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.auth-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Auth Settings</a>
                        <a href="{{ route('admin.settings.redirects.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.redirects.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">301 Redirects</a>
                        <a href="{{ route('admin.online-store.integrations.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.online-store.integrations.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Integrations</a>
                    </div>
                </div>

                <!-- 7. Mobile App -->
                <div>
                    <button type="button" @click="toggleGroup('mobile_app')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'mobile_app' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                            <span>Mobile App</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            @if(!empty($mobileAppKey))
                                <span class="w-2 h-2 rounded-full {{ $isMobileAppBuildEnabled ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                            @endif
                            <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('mobile_app') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </span>
                    </button>
                    <div x-show="isOpen('mobile_app')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.mobile-app.keys') }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.mobile-app.keys*') || request()->routeIs('admin.mobile-app.index') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                            <span>API &amp; Security Keys</span>
                            @if(!empty($mobileAppKey))
                                <span class="w-1.5 h-1.5 rounded-full {{ $isMobileAppBuildEnabled ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                            @endif
                        </a>
                        <a href="{{ route('admin.mobile-app.ui') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.mobile-app.ui*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">App UI Customisation</a>
                        <a href="{{ route('admin.mobile-app.home-designer') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.mobile-app.home-designer*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">App Home Page</a>
                        @if($isMobileAppBuildEnabled)
                        <a href="{{ route('admin.mobile-app.dashboard') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.mobile-app.dashboard') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">App Dashboard</a>
                        <a href="{{ route('admin.mobile-app.analytics') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.mobile-app.analytics') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">App Analytics</a>
                        @endif
                    </div>
                </div>

                <!-- 8. Point of Sale -->
                <div>
                    <button type="button" @click="toggleGroup('pos')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'pos' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Point of Sale</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('pos') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('pos')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        @if($isPosEnabled)
                        <a href="{{ route('admin.pos-analysis.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.pos-analysis.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">POS Analysis</a>
                        @endif
                        <a href="{{ route('admin.pos-settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.pos-settings.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Point of Sale Setting</a>
                        @if($isPosEnabled)
                        <a href="{{ route('admin.pos-markets.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.pos-markets.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Store &amp; Inventory</a>
                        @endif
                    </div>
                </div>

                <!-- 9. System & Admin -->
                <div>
                    <button type="button" @click="toggleGroup('system')" class="w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-[13px] transition-colors {{ $activeGroup === 'system' ? 'text-black font-semibold bg-gray-50' : 'text-gray-700 hover:bg-gray-50 font-medium' }}">
                        <span class="flex items-center space-x-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            <span>System &amp; Admin</span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150" :class="isOpen('system') ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                    <div x-show="isOpen('system')" x-cloak class="ml-4 pl-2.5 border-l border-gray-200 space-y-0.5 mt-0.5 mb-1">
                        <a href="{{ route('admin.settings.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.index') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Admin Setting</a>
                        <a href="{{ route('admin.settings.users') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.users') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Admin User Setting</a>
                        <a href="{{ route('admin.settings.cron') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.cron') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Cron Jobs</a>
                        <a href="{{ route('admin.settings.logs') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.logs') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">System Logs</a>
                        <a href="{{ route('admin.settings.update.index') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.update.*') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">System Updates</a>
                        <a href="{{ route('admin.settings.vyora') }}" class="block px-2.5 py-1.5 rounded-md text-xs {{ request()->routeIs('admin.settings.vyora') ? 'bg-gray-100 text-black font-semibold' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">Project Vyora</a>
                    </div>
                </div>
            </nav>

            <div class="p-3 border-t border-gray-100 flex-shrink-0">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center space-x-2.5 px-2.5 py-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        <span class="text-xs font-medium">Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main -->
        <div class="flex-1 ml-64 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-30">
                <h2 class="text-lg font-bold text-gray-800 truncate">@yield('header')</h2>
                <div class="flex items-center space-x-5">
                    @if(isset($globalUpdateAvailable) && $globalUpdateAvailable)
                    <a href="{{ route('admin.settings.update.index') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors border border-emerald-200 shadow-sm active:scale-95">
                        <span class="flex h-2 w-2 relative">
                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                          <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        Update Available
                    </a>
                    @endif

                    <button type="button" onclick="window.location.reload()" class="relative hidden sm:inline-flex items-center justify-center w-9 h-9 text-gray-500 hover:text-gray-900 hover:bg-gray-100 rounded-full transition-colors active:scale-95" title="Refresh Page">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    </button>

                    @if(\App\Models\ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'enabled')->value('value') === '1' && Route::has('admin.whatsapp.index') && Route::has('admin.whatsapp.unread-count'))
                    <a href="{{ route('admin.whatsapp.index') }}" x-data="{ unread: 0, poll() { fetch('{{ route('admin.whatsapp.unread-count') }}').then(r => r.json()).then(d => this.unread = d.count); setTimeout(() => this.poll(), 5000); } }" x-init="poll()" class="relative hidden sm:inline-flex items-center justify-center w-9 h-9 text-gray-500 hover:text-[#1DA851] hover:bg-[#25D366]/10 rounded-full transition-colors active:scale-95" title="WhatsApp Messages">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"></path></svg>
                        <span x-show="unread > 0" x-transition x-text="unread" style="display: none;" class="absolute top-0 right-0 transform translate-x-1/4 -translate-y-1/4 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full shadow border-2 border-white"></span>
                    </a>
                    @endif

                    @if(Route::has('admin.notifications.index'))
                    <div
                        x-data="{
                            open: false,
                            unread: 0,
                            items: [],
                            loading: false,
                            async load() {
                                try {
                                    const res = await fetch('{{ route('admin.notifications.index') }}', { headers: { 'Accept': 'application/json' } });
                                    if (!res.ok) return;
                                    const data = await res.json();
                                    this.unread = data.unread_count ?? 0;
                                    this.items = data.items ?? [];
                                } catch (e) {}
                            },
                            init() {
                                this.load();
                                setInterval(() => this.load(), 15000);
                            },
                            async markAllRead() {
                                try {
                                    await fetch('{{ route('admin.notifications.read-all') }}', {
                                        method: 'POST',
                                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                                    });
                                    this.unread = 0;
                                    this.items = this.items.map(i => ({ ...i, is_read: true }));
                                } catch (e) {}
                            },
                            async openItem(item) {
                                if (!item.is_read) {
                                    try {
                                        await fetch('{{ url(config('app.admin_path', 'occ') . '/notifications') }}/' + item.id + '/read', {
                                            method: 'POST',
                                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                                        });
                                        item.is_read = true;
                                        this.unread = Math.max(0, this.unread - 1);
                                    } catch (e) {}
                                }
                                if (item.url) {
                                    window.location.href = item.url;
                                }
                            },
                            badgeClass(type) {
                                if (type === 'new_order') return 'bg-emerald-100 text-emerald-700';
                                if (type === 'return_request') return 'bg-amber-100 text-amber-700';
                                if (type === 'abandoned_cart') return 'bg-purple-100 text-purple-700';
                                if (type === 'order_cancelled') return 'bg-rose-100 text-rose-700';
                                return 'bg-blue-100 text-blue-700';
                            },
                            badgeLabel(type) {
                                if (type === 'new_order') return 'Order';
                                if (type === 'return_request') return 'Return';
                                if (type === 'abandoned_cart') return 'Cart';
                                if (type === 'order_cancelled') return 'Cancelled';
                                if (type === 'new_review') return 'Review';
                                return 'Alert';
                            }
                        }"
                        @click.away="open = false"
                        class="relative"
                    >
                        <button
                            type="button"
                            @click="open = !open; if (open) load();"
                            class="relative inline-flex items-center justify-center w-9 h-9 text-gray-500 hover:text-gray-900 hover:bg-gray-100 rounded-full transition-colors active:scale-95"
                            title="Notifications"
                            aria-label="Notifications"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            <span
                                x-show="unread > 0"
                                x-transition
                                x-text="unread > 99 ? '99+' : unread"
                                style="display: none;"
                                class="absolute top-0 right-0 transform translate-x-1/4 -translate-y-1/4 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full shadow border-2 border-white"
                            ></span>
                        </button>

                        <div
                            x-show="open"
                            x-transition
                            style="display: none;"
                            class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-50"
                        >
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-gray-900">Notifications</span>
                                    <span x-show="unread > 0" x-text="unread + ' new'" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-red-50 text-red-600"></span>
                                </div>
                                <button
                                    type="button"
                                    x-show="unread > 0"
                                    @click="markAllRead()"
                                    class="text-xs font-semibold text-gray-600 hover:text-black transition-colors"
                                >
                                    Mark all read
                                </button>
                            </div>

                            <div class="max-h-96 overflow-y-auto divide-y divide-gray-100">
                                <template x-if="items.length === 0">
                                    <div class="px-4 py-8 text-center text-xs text-gray-500">
                                        All caught up! No notifications yet.
                                    </div>
                                </template>
                                <template x-for="item in items" :key="item.id">
                                    <button
                                        type="button"
                                        @click="openItem(item)"
                                        class="w-full text-left px-4 py-3 hover:bg-gray-50 transition-colors flex items-start gap-3"
                                        :class="{ 'bg-blue-50/40': !item.is_read }"
                                    >
                                        <span
                                            class="mt-0.5 shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide"
                                            :class="badgeClass(item.type)"
                                            x-text="badgeLabel(item.type)"
                                        ></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-xs font-bold text-gray-900 truncate" x-text="item.title"></p>
                                                <span x-show="!item.is_read" class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>
                                            </div>
                                            <p class="text-xs text-gray-600 mt-0.5 line-clamp-2" x-text="item.message"></p>
                                            <p class="text-[11px] text-gray-400 mt-1" x-text="item.time_ago"></p>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    @endif

                    <a href="{{ url('/') }}" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors border border-slate-200 shadow-sm active:scale-95">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        Visit Store
                    </a>
                    <div class="flex items-center space-x-3 border-l border-gray-200 pl-5">
                        <span class="text-sm text-gray-700 font-semibold hidden sm:block">{{ auth()->user()->name ?? 'Admin' }}</span>
                        <div class="w-8 h-8 bg-black rounded-full flex items-center justify-center text-white text-xs font-bold shadow-sm">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</div>
                    </div>
                </div>
            </header>

            <main class="p-8">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition.duration.500ms
                         class="mb-8 p-4 rounded-lg bg-green-50 border border-green-100 flex items-start text-green-800">
                        <svg class="w-5 h-5 mr-3 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                @endif
                
                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition.duration.500ms
                         class="mb-8 p-4 rounded-lg bg-red-50 border border-red-100 flex items-start text-red-800">
                        <svg class="w-5 h-5 mr-3 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm">
                        <div class="flex items-center mb-2">
                            <svg class="w-5 h-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="font-bold text-red-700 text-sm">Action Required</span>
                        </div>
                        <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    <!-- Quick Search Command Palette Modal -->
    <div
        x-show="searchOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-start justify-center pt-[12vh] px-4 bg-black/40 backdrop-blur-[1px]"
        @click.self="closeSearch()"
    >
        <div class="w-full max-w-xl bg-white rounded-xl shadow-2xl border border-gray-200 overflow-hidden" @click.stop>
            <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-100">
                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input
                    type="text"
                    x-ref="searchInput"
                    x-model="searchQuery"
                    @input="selectedIndex = 0"
                    @keydown.arrow-down.prevent="moveSelection(1)"
                    @keydown.arrow-up.prevent="moveSelection(-1)"
                    @keydown.enter.prevent="selectCurrent()"
                    @keydown.escape.prevent="closeSearch()"
                    placeholder="Search pages, settings, and features..."
                    class="w-full text-sm text-gray-900 placeholder-gray-400 focus:outline-none bg-transparent"
                >
                <button type="button" @click="closeSearch()" class="px-1.5 py-0.5 text-[11px] font-medium text-gray-500 bg-gray-100 hover:bg-gray-200 border border-gray-200 rounded">Esc</button>
            </div>

            <div class="max-h-80 overflow-y-auto p-2 custom-scrollbar">
                <div x-show="!searchQuery.trim() && recents.length > 0" class="px-2.5 pt-1.5 pb-1 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Recents</div>
                <div x-show="!searchQuery.trim() && recents.length === 0" class="px-2.5 pt-1.5 pb-1 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Quick Jump</div>
                <div x-show="searchQuery.trim()" class="px-2.5 pt-1.5 pb-1 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Results</div>

                <template x-if="filteredItems.length === 0">
                    <div class="px-4 py-8 text-center text-sm text-gray-500">No matching admin pages found.</div>
                </template>

                <template x-for="(item, idx) in filteredItems" :key="item.url + '-' + idx">
                    <a
                        :href="item.url"
                        @mouseenter="selectedIndex = idx"
                        :class="selectedIndex === idx ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-50'"
                        class="flex items-center justify-between px-3 py-2 rounded-lg text-sm transition-colors"
                    >
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-medium truncate" x-text="item.title"></span>
                            <span class="text-gray-300">—</span>
                            <span class="text-xs text-gray-500 truncate" x-text="item.section"></span>
                        </div>
                        <span x-show="selectedIndex === idx" class="text-gray-400 text-xs shrink-0 ml-2">→</span>
                    </a>
                </template>
            </div>

            <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex items-center gap-4 text-[11px] text-gray-500">
                <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 bg-white border border-gray-200 rounded text-[10px]">↑</kbd><kbd class="px-1 py-0.5 bg-white border border-gray-200 rounded text-[10px]">↓</kbd> to navigate</span>
                <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 bg-white border border-gray-200 rounded text-[10px]">↵</kbd> to select</span>
            </div>
        </div>
    </div>

    <script>
        function adminNavShell(items, activeGroup) {
            return {
                items: items || [],
                openGroup: activeGroup || null,
                searchOpen: false,
                searchQuery: '',
                selectedIndex: 0,
                recents: [],
                shortcutLabel: (typeof navigator !== 'undefined' && /Mac|iPhone|iPod|iPad/i.test((navigator.userAgentData && navigator.userAgentData.platform) || navigator.platform || navigator.userAgent || ''))
                    ? 'Cmd + K'
                    : 'Ctrl + K',
                init() {
                    try {
                        this.recents = JSON.parse(localStorage.getItem('vyora_admin_recents') || '[]');
                    } catch (e) {
                        this.recents = [];
                    }
                    const currentPath = window.location.pathname;
                    const matched = this.items.find(i => {
                        try {
                            return new URL(i.url, window.location.origin).pathname === currentPath;
                        } catch (e) {
                            return false;
                        }
                    });
                    if (matched) {
                        const updated = [matched, ...this.recents.filter(r => r.url !== matched.url)].slice(0, 6);
                        this.recents = updated;
                        try {
                            localStorage.setItem('vyora_admin_recents', JSON.stringify(updated));
                        } catch (e) {}
                    }
                },
                isOpen(group) {
                    return this.openGroup === group;
                },
                toggleGroup(group) {
                    this.openGroup = this.openGroup === group ? null : group;
                },
                openSearch() {
                    this.searchOpen = true;
                    this.searchQuery = '';
                    this.selectedIndex = 0;
                    this.$nextTick(() => {
                        this.$refs.searchInput && this.$refs.searchInput.focus();
                    });
                },
                closeSearch() {
                    this.searchOpen = false;
                },
                handleGlobalKeydown(e) {
                    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        this.searchOpen ? this.closeSearch() : this.openSearch();
                    } else if (e.key === 'Escape' && this.searchOpen) {
                        this.closeSearch();
                    }
                },
                get filteredItems() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) {
                        return this.recents.length > 0 ? this.recents.slice(0, 6) : this.items.slice(0, 8);
                    }
                    return this.items.filter(item =>
                        item.title.toLowerCase().includes(q) ||
                        item.section.toLowerCase().includes(q) ||
                        (item.keywords && item.keywords.toLowerCase().includes(q))
                    ).slice(0, 12);
                },
                moveSelection(delta) {
                    const len = this.filteredItems.length;
                    if (!len) return;
                    this.selectedIndex = (this.selectedIndex + delta + len) % len;
                },
                selectCurrent() {
                    const target = this.filteredItems[this.selectedIndex];
                    if (target && target.url) {
                        window.location.href = target.url;
                    }
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            const sidebarNav = document.querySelector('aside nav');
            if (sidebarNav) {
                const savedScrollTop = sessionStorage.getItem('sidebar-scroll');
                if (savedScrollTop !== null) {
                    sidebarNav.scrollTop = parseInt(savedScrollTop, 10);
                } else {
                    const activeLink = sidebarNav.querySelector('a.bg-gray-100');
                    if (activeLink) {
                        activeLink.scrollIntoView({ block: 'nearest', behavior: 'instant' });
                    }
                }
                sidebarNav.addEventListener('scroll', function() {
                    sessionStorage.setItem('sidebar-scroll', sidebarNav.scrollTop);
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>