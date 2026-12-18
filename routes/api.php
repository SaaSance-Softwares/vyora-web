<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CouponApiController;
use App\Http\Controllers\Api\DeliveryPinApiController;
use App\Http\Controllers\Api\GiftCardApiController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PayPalPaymentController;
use App\Http\Controllers\Api\StripePaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\ShortlinkApiController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('throttle:public_api')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);
    Route::get('/skus/{id}/price-history', [ProductController::class, 'priceHistory']);
    Route::post('/subscribe', [NewsletterController::class, 'subscribe'])->middleware('throttle:5,1');
    Route::get('/search', [SearchController::class, 'index']);
    Route::get('/search-suggestions', [SearchController::class, 'suggestions']);
    Route::get('/categories', function () {
        return Category::with([
            'children.children' => function ($q) {
                $q->orderBy('sort_order');
            },
        ])->whereNull('parent_id')->orderBy('sort_order')->get();
    });
    Route::post('/checkout', [OrderController::class, 'store']);

    Route::post('/payment/initiate', [PaymentController::class, 'initiate']);
    Route::post('/payment/verify', [PaymentController::class, 'verify']);
    Route::post('/payment/failed', [PaymentController::class, 'failed']);
    Route::post('/payment/rma/{rma}/initiate', [PaymentController::class, 'initiateRmaPayment']);
    Route::post('/payment/rma/{rma}/verify', [PaymentController::class, 'verifyRmaPayment']);

    Route::post('/payments/stripe/initiate', [StripePaymentController::class, 'initiate']);
    Route::post('/payments/stripe/verify', [StripePaymentController::class, 'verify']);
    Route::post('/payments/paypal/initiate', [PayPalPaymentController::class, 'initiate']);
    Route::post('/payments/paypal/capture', [PayPalPaymentController::class, 'capture']);
});

// Auth
Route::middleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
])->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle.auth.backoff');
    Route::post('/register/send-otp', [AuthController::class, 'sendRegistrationOtp'])->middleware('throttle.otp.backoff');
    Route::post('/register/verify-otp', [AuthController::class, 'verifyRegistrationOtp'])->middleware('throttle.auth.backoff');
    
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle.auth.backoff');
    Route::post('/login/send-otp', [AuthController::class, 'sendLoginOtp'])->middleware('throttle.otp.backoff');
    Route::post('/login/verify-otp', [AuthController::class, 'verifyLoginOtp'])->middleware('throttle.auth.backoff');

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle.otp.backoff');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle.auth.backoff');
});

Route::middleware(['auth:sanctum', 'throttle:authenticated_api'])->group(function () {
    // Reviews API
    Route::post('/products/{product}/reviews', [\App\Http\Controllers\Frontend\ReviewController::class, 'store']);
    Route::put('/reviews/{review}', [\App\Http\Controllers\Frontend\ReviewController::class, 'update']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/cart', [\App\Http\Controllers\Api\CartController::class, 'get']);
    Route::get('/my-orders', [OrderController::class, 'index']);

    Route::post('/my-orders/{uuid}/cancel', [\App\Http\Controllers\Api\UserOrderActionController::class, 'cancel']);
    Route::post('/my-orders/{uuid}/return', [\App\Http\Controllers\Api\UserOrderActionController::class, 'returnOrder']);
    Route::post('/my-orders/{uuid}/exchange', [\App\Http\Controllers\Api\UserOrderActionController::class, 'exchange']);
    Route::delete('/return-requests/{id}', [\App\Http\Controllers\Api\UserOrderActionController::class, 'cancelReturnRequest']);


    // Wishlist
    Route::get('/wishlist', [\App\Http\Controllers\Api\WishlistController::class, 'get']);
    Route::post('/wishlist/sync', [\App\Http\Controllers\Api\WishlistController::class, 'sync']);

    // DPDP User Management
    Route::put('/user/consent', [UserController::class, 'updateConsent']);
    Route::post('/user/delete-account/otp', [UserController::class, 'sendDeleteOtp'])->middleware('throttle.otp.backoff');
    Route::delete('/user/delete-account', [UserController::class, 'deleteAccount'])->middleware('throttle.auth.backoff');

    // Account
    Route::put('/account/profile', [AccountController::class, 'updateProfile']);
    Route::put('/account/password', [AccountController::class, 'updatePassword']);
    Route::get('/account/addresses', [AccountController::class, 'listAddresses']);
    Route::post('/account/addresses', [AccountController::class, 'storeAddress']);
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress']);
    Route::delete('/account/addresses/{address}', [AccountController::class, 'deleteAddress']);
    Route::put('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress']);

    // Gift Cards – Authenticated
    Route::get('/gift-cards/my-cards', [GiftCardApiController::class, 'myCards']);
    Route::get('/gift-cards/wallet', [GiftCardApiController::class, 'walletSummary']);
    Route::post('/gift-cards/lookup-user', [GiftCardApiController::class, 'lookupUser'])->middleware('throttle:10,1');
    Route::post('/gift-cards/assign', [GiftCardApiController::class, 'assignCard']);
    Route::post('/gift-cards/activate', [GiftCardApiController::class, 'activateAfterPurchase']);
    Route::post('/gift-cards/validate', [GiftCardApiController::class, 'validateCode'])->middleware('throttle:15,1');
    Route::post('/gift-cards/share-email', [GiftCardApiController::class, 'shareEmail'])->middleware('throttle:5,1');

    // Refer & Earn – Authenticated
    Route::get('/referrals/dashboard', [\App\Http\Controllers\Api\ReferralApiController::class, 'dashboard']);
    Route::post('/referrals/accept-invite', [\App\Http\Controllers\Api\ReferralApiController::class, 'acceptInvite']);
    Route::post('/referrals/request-access', [\App\Http\Controllers\Api\ReferralApiController::class, 'requestAccess']);
    Route::get('/referrals/check-code', [\App\Http\Controllers\Api\ReferralApiController::class, 'checkCode']);
    Route::post('/referrals/update-code', [\App\Http\Controllers\Api\ReferralApiController::class, 'updateCode']);
    Route::post('/referrals/payout-details', [\App\Http\Controllers\Api\ReferralApiController::class, 'savePayoutDetails']);
    Route::get('/referrals/mini-store/options', [\App\Http\Controllers\Api\ReferralApiController::class, 'miniStoreOptions']);
    Route::post('/referrals/mini-store', [\App\Http\Controllers\Api\ReferralApiController::class, 'saveMiniStore']);
    Route::post('/referrals/redeem', [\App\Http\Controllers\Api\ReferralApiController::class, 'redeem']);
});

Route::middleware('throttle:public_api')->group(function () {
    // Refer & Earn – Public click tracking
    Route::post('/referrals/track', [\App\Http\Controllers\Api\ReferralApiController::class, 'trackVisit']);
    // Orders
    Route::get('/my-orders/{uuid}', [\App\Http\Controllers\Api\OrderController::class, 'show'])->middleware('throttle:20,1');
    // Settings
    Route::get('/settings', [SettingsController::class, 'index']);

    // CMS Pages
    Route::get('/home-page', [PageController::class, 'home']);
    Route::get('/pages/{slug}', [PageController::class, 'show']);

    // Legal & DPDP Mandate Pages
    Route::get('/legal-pages', function() {
        return \App\Models\LegalPage::where('is_published', true)
            ->select(['id', 'title', 'slug', 'is_mandatory', 'updated_at'])
            ->get();
    });
    Route::get('/legal-pages/{slug}', function($slug) {
        return \App\Models\LegalPage::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();
    });

    // Coupons
    Route::get('/coupons/public', [CouponApiController::class, 'getActivePublicCoupons']);
    Route::post('/coupons/apply', [CouponApiController::class, 'applyCoupon'])->middleware('throttle:20,1');

    // Gift Cards – Public
    Route::get('/gift-cards/purchasable', [GiftCardApiController::class, 'getPurchasableOptions']);
    Route::get('/gift-cards/share/{token}', [GiftCardApiController::class, 'resolveShareToken']);

    // Payment Webhooks
    Route::post('/webhooks/razorpay', [PaymentController::class, 'handleWebhook']);
    Route::post('/webhooks/stripe', [StripePaymentController::class, 'handleWebhook']);
    Route::post('/webhooks/paypal', [PayPalPaymentController::class, 'handleWebhook']);

    // WhatsApp Webhook
    Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle']);

    // Webhooks
    Route::post('/webhooks/qikink', [WebhookController::class, 'handleQikink']);
    Route::post('/webhooks/shipping-partner', [WebhookController::class, 'handleShiprocket']);

    // Shortlinks
    Route::get('/shortlinks/{short_code}', [ShortlinkApiController::class, 'resolve']);

    // Tracking
    Route::post('/tracking/meta-event', [TrackingController::class, 'metaEvent']);
    Route::post('/tracking/snapchat-event', [TrackingController::class, 'snapchatEvent']);

    // System Status
    Route::get('/maintenance-status', function () {
        return response()->json([
            'maintenance' => file_exists(storage_path('framework/down')),
        ]);
    });

    // Localization
    Route::get('/localization/countries', [\App\Http\Controllers\Api\LocalizationApiController::class, 'getActiveCountries']);
    Route::get('/localization/postal-code/{country_id}/{postal_code}', [\App\Http\Controllers\Api\LocalizationApiController::class, 'lookupPostalCode']);

    // Delivery Pincode Check
    Route::post('/check-delivery', [DeliveryPinApiController::class, 'check']);
    Route::post('/cart/sync', [\App\Http\Controllers\Api\CartController::class, 'sync'])->middleware('throttle:30,1');
    Route::get('/cart/recommendations', [\App\Http\Controllers\Api\CartRecommendationController::class, 'index']);

    // Personalized User Product Activity (Recently Viewed & Cart Abandonment)
    Route::post('/user-activity/track', [\App\Http\Controllers\Api\UserActivityController::class, 'track']);
    Route::post('/user-activity/sync', [\App\Http\Controllers\Api\UserActivityController::class, 'sync']);
    Route::get('/user-activity/recommendations', [\App\Http\Controllers\Api\UserActivityController::class, 'recommendations']);

    Route::get('/debug-wa', function() {
        return response()->json([
            'conversations' => \App\Models\WhatsappConversation::count(),
            'messages' => \App\Models\WhatsappMessage::count(),
            'recent' => \App\Models\WhatsappMessage::orderBy('id', 'desc')->take(5)->get()
        ]);
    });
});

// Mobile App API Routes
Route::prefix('mobile')->middleware('mobile.verify')->group(function () {
    // Public Over-The-Air (OTA) UI Configuration
    Route::get('/ui-config', function () {
        $savedConfigJson = \App\Models\ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
        $uiConfig = $savedConfigJson ? json_decode($savedConfigJson, true) : null;
        $defaultConfig = \App\Http\Controllers\Admin\MobileAppController::defaultUiConfig();
        if (!is_array($uiConfig) || empty($uiConfig)) {
            $uiConfig = $defaultConfig;
        } else {
            if (!isset($uiConfig['header'])) {
                $uiConfig['header'] = $defaultConfig['header'];
            }
            if (!isset($uiConfig['home_sections'])) {
                $uiConfig['home_sections'] = $defaultConfig['home_sections'];
            }
            if (!isset($uiConfig['explore_menu'])) {
                $uiConfig['explore_menu'] = $defaultConfig['explore_menu'];
            }
        }

        // Dynamically inject live store navbar menu if sync is enabled or items empty
        $syncWithNavbar = $uiConfig['explore_menu']['sync_with_store_navbar'] ?? true;
        if ($syncWithNavbar || empty($uiConfig['explore_menu']['items'])) {
            $uiConfig['explore_menu']['items'] = \App\Http\Controllers\Admin\MobileAppController::getFormattedExploreMenu();
        }

        $uiVersion = \App\Models\ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_version')->value('value') ?? '1000';
        $lastPublishedAt = \App\Models\ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'last_published_at')->value('value');
        $isAlgoliaEnabled = \App\Models\ThemeSetting::where('group', 'integration.algolia')->where('key', 'enabled')->value('value') === '1';
        $mainLogoVal = \App\Models\ThemeSetting::where('group', 'logos')->where('key', 'main_logo')->value('value');
        $mainLogoUrl = $mainLogoVal ? asset(ltrim($mainLogoVal, '/')) : null;

        return response()->json([
            'success' => true,
            'ui_version' => (int)$uiVersion,
            'last_published_at' => $lastPublishedAt,
            'algolia_available' => $isAlgoliaEnabled,
            'main_logo_url' => $mainLogoUrl,
            'config' => $uiConfig,
        ]);
    });

    Route::get('/ui-config/version', function () {
        $uiVersion = \App\Models\ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_version')->value('value') ?? '1000';
        $lastPublishedAt = \App\Models\ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'last_published_at')->value('value');

        return response()->json([
            'ui_version' => (int)$uiVersion,
            'last_published_at' => $lastPublishedAt,
        ]);
    });

    Route::post('/login', [\App\Http\Controllers\Api\Mobile\AuthController::class, 'login'])->middleware('throttle.auth.backoff');
    
    Route::middleware(['auth:sanctum', 'mobile.admin'])->group(function () {
        Route::post('/logout', [\App\Http\Controllers\Api\Mobile\AuthController::class, 'logout']);
        Route::get('/dashboard', [\App\Http\Controllers\Api\Mobile\DashboardController::class, 'index']);
        Route::get('/subscription', [\App\Http\Controllers\Api\Mobile\DashboardController::class, 'subscription']);
        Route::get('/orders', [\App\Http\Controllers\Api\Mobile\OrderController::class, 'index']);
        Route::get('/orders/{id}', [\App\Http\Controllers\Api\Mobile\OrderController::class, 'show']);
        Route::post('/fcm-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'store']);

        // Mobile WhatsApp Chat
        Route::prefix('whatsapp')->group(function () {
            Route::get('/conversations', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'conversations']);
            Route::get('/unread-count', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'unreadCount']);
            Route::get('/templates', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'templates']);
            Route::get('/customers', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'searchCustomers']);
            Route::post('/conversations/start', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'startConversation']);
            Route::get('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'messages']);
            Route::post('/conversations/{conversation}/send', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'sendMessage']);
            Route::post('/conversations/{conversation}/send-template', [\App\Http\Controllers\Api\Mobile\WhatsAppController::class, 'sendTemplate']);
        });
    });
});

