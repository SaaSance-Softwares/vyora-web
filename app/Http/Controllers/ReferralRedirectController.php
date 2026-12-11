<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductListResource;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Product;
use App\Models\Referrer;
use App\Models\ThemeSetting;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;

class ReferralRedirectController extends Controller
{
    public function __construct(private ReferralService $referralService) {}

    public function track(Request $request, string $code)
    {
        $targetPath = $request->query('to', '/');
        if (! str_starts_with($targetPath, '/')) {
            $targetPath = '/';
        }
        $redirectUrl = url($targetPath);

        // Serve exact homepage OG tags directly to social/link-preview crawlers
        // without inflating click counts
        $ua = strtolower((string) $request->userAgent());
        if ($this->isPreviewBot($ua)) {
            $og = $this->getHomeOgData($request->fullUrl());

            return response(
                '<!DOCTYPE html><html lang="en"><head>'
                .'<meta charset="utf-8">'
                .'<title>'.e($og['title']).'</title>'
                .'<meta property="og:type" content="website">'
                .'<meta property="og:title" content="'.e($og['title']).'">'
                .'<meta property="og:description" content="'.e($og['description']).'">'
                .'<meta property="og:image" content="'.e($og['image']).'">'
                .'<meta property="og:url" content="'.e($og['url']).'">'
                .'<meta name="twitter:card" content="summary_large_image">'
                .'<meta name="twitter:title" content="'.e($og['title']).'">'
                .'<meta name="twitter:description" content="'.e($og['description']).'">'
                .'<meta name="twitter:image" content="'.e($og['image']).'">'
                .'</head><body></body></html>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8']
            );
        }

        $settings = $this->referralService->getSettings();

        $referrer = $this->referralService->recordClick(
            code: $code,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
            landingUrl: $request->fullUrl(),
            sessionId: $request->session()->getId(),
        );

        if ($referrer) {
            $minutes = $settings['attribution_days'] * 24 * 60;

            return redirect($redirectUrl)->cookie(
                'vyora_ref',
                $referrer->referral_code,
                $minutes,
                '/',
                null,
                $request->isSecure(),
                false // readable by frontend JS if needed
            );
        }

        return redirect($redirectUrl);
    }

    public function miniStore(Request $request, string $code)
    {
        $referrer = Referrer::with('user:id,name')
            ->where('referral_code', strtoupper(trim($code)))
            ->where('status', 'active')
            ->first();

        if (! $referrer || ! $referrer->mini_store_enabled) {
            return redirect(url('/'));
        }

        $ua = strtolower((string) $request->userAgent());
        $settings = $this->referralService->getSettings();

        if (! $this->isPreviewBot($ua)) {
            $this->referralService->recordClick(
                code: $referrer->referral_code,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
                landingUrl: $request->fullUrl(),
                sessionId: $request->session()->getId(),
            );

            $minutes = $settings['attribution_days'] * 24 * 60;
            Cookie::queue(
                'vyora_ref',
                $referrer->referral_code,
                $minutes,
                '/',
                null,
                $request->isSecure(),
                false
            );
        }

        $catIds = $referrer->store_category_ids ?? [];
        $categories = ! empty($catIds)
            ? Category::whereIn('id', $catIds)->where('is_active', true)->get(['id', 'name', 'slug', 'image'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'image_url' => $c->image_url,
                ])->values()
            : collect();

        $prodIds = $referrer->store_product_ids ?? [];
        $products = ! empty($prodIds)
            ? Product::whereIn('id', $prodIds)
                ->where('is_active', true)
                ->with(['images', 'skus.color', 'skus.size', 'categories'])
                ->get()
            : collect();

        $formattedProducts = $products->map(function ($product) use ($request) {
            $base = (new ProductListResource($product))->toArray($request);
            $base['category_ids'] = $product->categories->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray();
            $base['categories'] = $product->categories->pluck('name')->values()->toArray();
            $base['sizes'] = $product->skus
                ->filter(fn ($sku) => (int) ($sku->stock_quantity ?? 1) > 0)
                ->pluck('size')
                ->unique('id')
                ->filter()
                ->pluck('name')
                ->values()
                ->toArray();

            if (empty($base['sizes'])) {
                $base['sizes'] = $product->skus
                    ->pluck('size')
                    ->unique('id')
                    ->filter()
                    ->pluck('name')
                    ->values()
                    ->toArray();
            }

            return $base;
        })->values();

        $homeOg = $this->getHomeOgData($request->fullUrl());
        $storeTitle = $referrer->store_title ?: (($referrer->user?->name ?: 'Creator')."'s Store");

        return Inertia::render('Referral/MiniStore', [
            'store' => [
                'referral_code' => $referrer->referral_code,
                'tracking_url' => $referrer->tracking_url,
                'title' => $storeTitle,
                'bio' => $referrer->store_bio ?: '',
                'avatar_url' => $referrer->avatar_url ? url($referrer->avatar_url) : null,
                'banner_url' => $referrer->banner_url ? url($referrer->banner_url) : null,
                'creator_name' => $referrer->user?->name ?: 'Creator',
            ],
            'categories' => $categories,
            'products' => $formattedProducts,
        ])->withViewData([
            'og_title' => $storeTitle,
            'og_description' => $referrer->store_bio ?: $homeOg['description'],
            'og_image' => $referrer->banner_url ? url($referrer->banner_url) : ($referrer->avatar_url ? url($referrer->avatar_url) : $homeOg['image']),
            'og_url' => $request->fullUrl(),
        ]);
    }

    private function isPreviewBot(string $ua): bool
    {
        foreach ([
            'whatsapp',
            'facebookexternalhit',
            'facebot',
            'twitterbot',
            'telegrambot',
            'slackbot',
            'linkedinbot',
            'discordbot',
            'applebot',
            'pinterest',
            'vkshare',
            'embedly',
        ] as $bot) {
            if (str_contains($ua, $bot)) {
                return true;
            }
        }

        return false;
    }

    private function getHomeOgData(string $currentUrl): array
    {
        $page = CmsPage::where('is_home', true)->where('is_active', true)->first();
        $storeName = ThemeSetting::where('key', 'store_name')->value('value') ?: config('app.name', 'Vyora');

        $favicon = ThemeSetting::where('key', 'favicon')->value('value');
        $logo = ThemeSetting::where('key', 'main_logo')->value('value');
        $defaultImage = $favicon ? url($favicon) : ($logo ? url($logo) : url('/favicon.ico'));

        return [
            'title' => $page ? ($page->meta_title ?: $page->title) : $storeName,
            'description' => $page ? ($page->meta_description ?: '') : '',
            'image' => ($page && $page->meta_image) ? url($page->meta_image) : $defaultImage,
            'url' => $currentUrl,
        ];
    }
}
