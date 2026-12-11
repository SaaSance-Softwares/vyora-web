<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\LegalPage;
use App\Models\Order;
use App\Models\Product;
use App\Services\ProductSeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PageController extends Controller
{
    private function getDefaultOgImage()
    {
        $favicon = \App\Models\ThemeSetting::where('key', 'favicon')->value('value');
        if ($favicon) return url($favicon);
        
        $logo = \App\Models\ThemeSetting::where('key', 'main_logo')->value('value');
        if ($logo) return url($logo);

        return url('/favicon.ico');
    }

    public function home(Request $request)
    {
        $page = CmsPage::where('is_home', true)->where('is_active', true)->first();

        if (! $page) {
            return Inertia::render('Home', [
                'page' => null,
                'content' => null,
            ]);
        }

        return Inertia::render('Home', [
            'page' => $page,
            'content' => $request->has('preview') && $request->preview === 'true' ? $page->draft_content : $page->content,
            'layout' => $page->layout ?? 'default',
        ])->withViewData([
            'og_title' => $page->meta_title ?: $page->title,
            'og_description' => $page->meta_description ?: '',
            'og_image' => $page->meta_image ? url($page->meta_image) : $this->getDefaultOgImage(),
            'og_url' => url()->current(),
        ]);
    }

    public function show(Request $request, $slug)
    {
        $page = CmsPage::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $viewData = [
            'og_title' => $page->meta_title ?: $page->title,
            'og_description' => $page->meta_description ?: '',
            'og_image' => $page->meta_image ? (str_starts_with($page->meta_image, 'http') ? $page->meta_image : url($page->meta_image)) : $this->getDefaultOgImage(),
            'og_url' => url()->current(),
        ];

        if ($page->is_about_page) {
            $viewData['json_ld'] = [
                "@context" => "https://schema.org",
                "@type" => "AboutPage",
                "name" => $page->title,
                "description" => $page->meta_description,
                "url" => url()->current(),
                "mainEntity" => [
                    "@type" => "Organization",
                    "name" => config('app.name', 'Vyora'),
                ]
            ];
            
            // Add a dumb bot fallback of the text
            $botText = "";
            $contentArray = $request->has('preview') && $request->preview === 'true' ? $page->draft_content : $page->content;
            if (is_array($contentArray) && !empty($contentArray['blocks'])) {
                foreach ($contentArray['blocks'] as $block) {
                    if ($block['type'] === 'text' && !empty($block['data']['text'])) {
                        $botText .= "<p>" . strip_tags($block['data']['text']) . "</p>";
                    } else if ($block['type'] === 'header' && !empty($block['data']['text'])) {
                        $botText .= "<h2>" . strip_tags($block['data']['text']) . "</h2>";
                    }
                }
            }
            if ($botText) {
                $viewData['bot_html'] = $botText;
            }
        }

        return Inertia::render('CmsPage', [
            'page' => $page,
            'content' => $request->has('preview') && $request->preview === 'true' ? $page->draft_content : $page->content,
            'layout' => $page->layout ?? 'default',
        ])->withViewData($viewData);
    }

    public function legal($slug)
    {
        $page = LegalPage::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return Inertia::render('LegalPage', [
            'page' => $page,
        ]);
    }

    public function search()
    {
        return Inertia::render('Shop/Search');
    }

    public function shop(\Illuminate\Http\Request $request)
    {
        $products = Product::where('is_active', true)->paginate(12);
        $categories = Category::whereNull('parent_id')->with('children')->get();
        $collections = Collection::all();

        $ogTitle = 'Shop All';
        $ogDescription = 'Browse our complete collection of products.';
        $ogImage = $this->getDefaultOgImage();

        if ($request->has('category')) {
            $cat = Category::where('slug', $request->category)->first();
            if ($cat) {
                $ogTitle = $cat->meta_title ?: $cat->name;
                $ogDescription = $cat->meta_description ?: ($cat->description ? strip_tags($cat->description) : "Shop {$cat->name} at our store.");
                $ogImage = $cat->social_image ? url($cat->social_image) : $ogImage;
            }
        } elseif ($request->has('collection')) {
            $col = Collection::where('slug', $request->collection)->first();
            if ($col) {
                $ogTitle = $col->social_title ?: $col->name;
                $ogDescription = $col->social_description ?: ($col->description ? strip_tags($col->description) : "Shop the {$col->name} collection.");
                $ogImage = $col->social_image ? url($col->social_image) : $ogImage;
            }
        }

        return Inertia::render('Shop/Index', [
            'products' => $products,
            'categories' => $categories,
            'collections' => $collections,
        ])->withViewData([
            'og_title' => $ogTitle,
            'og_description' => $ogDescription,
            'og_image' => $ogImage,
            'og_url' => url()->current(),
        ]);
    }

    public function product(Request $request, $slug, ProductSeoService $seoService)
    {
        $product = Product::where('slug', $slug)
            ->with(['images', 'skus.color', 'skus.size', 'sizeChart', 'categories', 'productType', 'reviews' => function($q) { $q->where('is_approved', true); }, 'reviews.user', 'reviews.images', 'deliveryTimeline', 'faqs'])
            ->firstOrFail();

        $product->increment('view_count');

        $productResource = (new ProductResource($product))->resolve($request);
        $productData = json_decode(json_encode($productResource), true);

        $availableColors = $seoService->getAvailableColors($product);
        $formattedColors = $seoService->formatColorList($availableColors);
        $initialColor = $seoService->resolveSelectedColor($product, $request->query('color'));

        $botHtml = "<h2>{$product->name}</h2>";
        if (!empty($productData['brand'])) {
            $botHtml .= "<p>Brand: {$productData['brand']}</p>";
        }
        $botHtml .= "<p>" . strip_tags($productData['short_description'] ?? '') . "</p>";
        if ($formattedColors !== '') {
            $botHtml .= "<p><strong>Available Colours:</strong> " . e($formattedColors) . ".</p>";
        }
        $botHtml .= "<div>" . $product->long_description . "</div>";
        if (!empty($productData['use_case'])) {
            $botHtml .= "<p><strong>Use Case:</strong> {$productData['use_case']}</p>";
        }
        if ($product->skus) {
            $botHtml .= "<ul>";
            foreach ($product->skus as $sku) {
                $botHtml .= "<li>" . ($sku->color ? $sku->color->name : '') . " " . ($sku->size ? $sku->size->name : '') . " - ₹" . $sku->price . "</li>";
            }
            $botHtml .= "</ul>";
        }
        
        if (!empty($productData['reviews'])) {
            $botHtml .= "<h2>Customer Reviews</h2>";
            foreach ($productData['reviews'] as $r) {
                $botHtml .= "<div>";
                $botHtml .= "<p><strong>Rating:</strong> " . ($r['rating'] ?? 5) . " / 5</p>";
                $botHtml .= "<p><strong>By:</strong> " . ($r['user']['name'] ?? 'Customer') . "</p>";
                if (!empty($r['comment'])) {
                    $botHtml .= "<p>" . strip_tags($r['comment']) . "</p>";
                }
                $botHtml .= "</div>";
            }
        }

        $canonicalUrl = url()->current();
        $jsonLd = $seoService->buildStructuredData(
            $product,
            $productData,
            $canonicalUrl,
            $this->getDefaultOgImage()
        );

        $fallbackDescription = trim(strip_tags($productData['short_description'] ?? $productData['name'] ?? ''));
        if ($formattedColors !== '' && !str_contains(mb_strtolower($fallbackDescription), 'available in')) {
            $fallbackDescription = rtrim($fallbackDescription, '. ') . ". Available in {$formattedColors}.";
        }
        $ogDescription = !empty($productData['seo']['description'])
            ? $productData['seo']['description']
            : $fallbackDescription;

        $primaryCategory = $product->categories->first();
        $relatedQuery = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->with(['skus.color', 'skus.size', 'images', 'categories']);
        if ($primaryCategory) {
            $relatedQuery->whereHas('categories', fn ($q) => $q->where('categories.id', $primaryCategory->id));
        }
        $relatedProducts = \App\Http\Resources\ProductListResource::collection(
            $relatedQuery->latest()->take(4)->get()
        )->resolve();
        $relatedTitle = $primaryCategory ? 'More ' . $primaryCategory->name : 'You May Also Like';

        $now = now();
        $productCoupons = \App\Models\Coupon::where('is_active', true)
            ->where('show_on_product_page', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->get();

        return Inertia::render('Product/Show', [
            'product' => $productResource,
            'initialColor' => $initialColor,
            'relatedProducts' => $relatedProducts,
            'relatedTitle' => $relatedTitle,
            'coupons' => $productCoupons,
        ])->withViewData([
            'og_title' => !empty($productData['seo']['title']) ? $productData['seo']['title'] : ($productData['name'] ?? $product->name),
            'og_description' => $ogDescription,
            'meta_keywords' => $productData['seo']['keywords'] ?? '',
            'og_image' => !empty($productData['image']) ? $productData['image'] : $this->getDefaultOgImage(),
            'preload_image' => !empty($productData['image']) ? $productData['image'] : null,
            'og_url' => $canonicalUrl,
            'json_ld' => $jsonLd,
            'bot_html' => $botHtml,
        ]);
    }

    public function category($slug)
    {
        $category = Category::with('faqs')->where('slug', $slug)->firstOrFail();
        $products = Product::whereHas('categories', function ($q) use ($category) {
            $q->where('category_id', $category->id);
        })->where('is_active', true)->paginate(12);

        $category->meta_title = html_entity_decode((string) $category->meta_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $category->meta_description = html_entity_decode((string) $category->meta_description, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Inertia::render('Category/Show', [
            'category' => $category,
            'products' => $products,
        ])->withViewData([
            'og_title' => $category->meta_title ?: $category->name,
            'og_description' => html_entity_decode($category->meta_description ?: ($category->description ? strip_tags($category->description) : "Shop {$category->name} at our store."), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'meta_keywords' => $category->meta_keywords ?? '',
            'og_image' => $category->social_image ? url($category->social_image) : $this->getDefaultOgImage(),
            'og_url' => url()->current(),
        ]);
    }

    public function collection($slug)
    {
        $collection = Collection::with('faqs')->where('slug', $slug)->firstOrFail();
        $products = Product::whereHas('collections', function ($q) use ($collection) {
            $q->where('collection_id', $collection->id);
        })->where('is_active', true)->paginate(12);

        $collection->social_title = html_entity_decode($collection->social_title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collection->social_description = html_entity_decode($collection->social_description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collection->name = html_entity_decode($collection->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Inertia::render('Collection/Show', [
            'collection' => $collection,
            'products' => $products,
        ])->withViewData([
            'og_title' => $collection->social_title ?: $collection->name,
            'og_description' => $collection->social_description ?: ($collection->description ? strip_tags($collection->description) : "Shop the {$collection->name} collection."),
            'og_image' => $collection->social_image ? url($collection->social_image) : $this->getDefaultOgImage(),
            'og_url' => url()->current(),
            'meta_keywords' => $collection->meta_keywords,
        ]);
    }

    public function cart()
    {
        return Inertia::render('Cart');
    }

    public function checkout()
    {
        return Inertia::render('Checkout');
    }

    public function thankYou($uuid)
    {
        $order = Order::with(['items.product', 'items.sku.color', 'items.sku.size', 'shippingAddress', 'user'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return Inertia::render('Checkout/ThankYou', [
            'order' => $order,
        ]);
    }

    public function wishlist()
    {
        return Inertia::render('Wishlist');
    }
}
