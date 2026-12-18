<?php

namespace App\Http\Resources;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $minPrice = $this->skus->min('price') ?? 0;
        $mrp = $this->skus->max('mrp') ?? 0;

        // Fetch Magic Coupon once per request
        static $magicCoupon = null;
        static $magicCouponFetched = false;

        if (! $magicCouponFetched) {
            $magicCoupon = Coupon::where('is_active', true)
                ->where('is_default_magic', true)
                ->where(function ($q) {
                    $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
                })
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                })
                ->first();
            $magicCouponFetched = true;
        }

        $computeCouponPrice = function (float $price, float $itemMrp) use ($magicCoupon): ?float {
            if (! $magicCoupon || $price <= 0) {
                return null;
            }

            // Exclude sale items check
            if ($magicCoupon->exclude_sale_items && $itemMrp > $price) {
                return null;
            }

            // Min cart value for the single item
            if ($magicCoupon->min_cart_value > 0 && $price < $magicCoupon->min_cart_value) {
                return null;
            }

            // Product/Category inclusions and exclusions
            if (! empty($magicCoupon->applicable_product_ids) && ! in_array($this->id, $magicCoupon->applicable_product_ids)) {
                return null;
            }
            if (! empty($magicCoupon->excluded_product_ids) && in_array($this->id, $magicCoupon->excluded_product_ids)) {
                return null;
            }
            if (! empty($magicCoupon->applicable_category_ids)) {
                $productCategoryIds = $this->categories->pluck('id')->toArray();
                if (empty(array_intersect($productCategoryIds, $magicCoupon->applicable_category_ids))) {
                    return null;
                }
            }

            $discount = 0;
            if ($magicCoupon->type === 'percentage') {
                $discount = $price * ($magicCoupon->discount_amount / 100);
                if ($magicCoupon->max_discount_amount > 0 && $discount > $magicCoupon->max_discount_amount) {
                    $discount = $magicCoupon->max_discount_amount;
                }
            } elseif ($magicCoupon->type === 'fixed') {
                $discount = $magicCoupon->discount_amount;
            }

            return $discount > 0 ? (float) max(0, $price - $discount) : null;
        };

        $couponPrice = $computeCouponPrice((float) $minPrice, (float) $mrp);

        $imageUrl = $this->image_url;
        // The product model lacks video_url accessor, we must construct it if video is just a filename
        $videoUrl = null;
        if ($this->video_url) {
            $path = $this->video_url;
            if (str_starts_with($path, 'http')) {
                $videoUrl = $path;
            } else {
                $cleanPath = ltrim($path, '/');
                if (str_starts_with($cleanPath, 'storage/') || str_starts_with($cleanPath, 'uploads/')) {
                    $videoUrl = asset($cleanPath);
                } else {
                    $videoUrl = asset('storage/'.$cleanPath);
                }
            }
        }

        if ($request->filled('category')) {
            $this->loadMissing('categoryMasterImages');
            $requestedSlugs = explode(',', $request->category);
            $matchedCategories = $this->categories->whereIn('slug', $requestedSlugs);

            foreach ($matchedCategories as $cat) {
                $catImage = null;
                $current = $cat;

                // Walk up the category tree to find an image/video
                while ($current && ! $catImage) {
                    $catImage = $this->categoryMasterImages->where('category_id', $current->id)->first();
                    $current = $current->parent;
                }

                if ($catImage) {
                    if ($catImage->image_path) {
                        $imageUrl = $catImage->image_url;
                    }
                    if ($catImage->video_path) {
                        $videoUrl = $catImage->video_url;
                    }
                    if ($catImage->image_path || $catImage->video_path) {
                        break;
                    }
                }
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'long_description' => $this->long_description,
            'brand' => $this->brand_name,
            'product_type' => $this->productType?->name,
            'fit' => $this->fit?->name,
            'fabric' => $this->fabric?->name,
            'tax_class' => $this->tax_class,

            // Global List Properties mapping securely
            'price' => (float) $minPrice,
            'price_formatted' => '₹'.number_format($minPrice),
            'mrp' => (float) $mrp,
            'coupon_price' => $couponPrice ? (float) $couponPrice : null,
            'discount_percentage' => ($mrp > $minPrice) ? round((($mrp - $minPrice) / $mrp) * 100) : 0,
            'image' => $imageUrl,
            'video' => $videoUrl,
            'category' => $this->categories->first()?->name ?? 'General',
            'is_new' => $this->created_at->diffInDays(now()) < 7,
            'is_featured' => (bool) $this->is_featured,
            'is_returnable' => (bool) $this->is_returnable,
            'return_days' => $this->return_days,
            'is_exchangeable' => (bool) $this->is_exchangeable,
            'exchange_days' => $this->exchange_days,

            'delivery_timeline' => $this->deliveryTimeline ? [
                'min_days' => $this->deliveryTimeline->min_days,
                'max_days' => $this->deliveryTimeline->max_days,
                'formatted_date' => now()->addDays($this->deliveryTimeline->max_days)->format('jS F'),
                'show_to_user' => $this->deliveryTimeline->show_to_user,
            ] : null,

            // Categories
            'categories' => $this->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug]),

            // Images — ordered by sort_order via the model relation
            'images' => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url, // uses accessor
                'is_primary' => $img->is_primary,
                'color_id' => $img->color_id,
                'sort_order' => $img->sort_order,
                'media_type' => $img->media_type,
            ]),

            // SKUs (Variants)
            'variants' => $this->skus->map(fn ($sku) => [
                'id' => $sku->id,
                'code' => $sku->code ?? $sku->sku,
                'price' => (float) $sku->price,
                'mrp' => (float) $sku->mrp,
                'coupon_price' => $computeCouponPrice((float) $sku->price, (float) $sku->mrp),
                'stock' => $sku->stock,
                // Attributes for this SKU (e.g. Color: Red, Size: L)
                'attributes' => collect([
                    $sku->color ? [
                        'id' => $sku->color->id,
                        'name' => 'Color',
                        'value' => $sku->color->name,
                        'code' => $sku->color->name, // Using name as code for now, or hex if needed by frontend
                        'meta' => $sku->color->hex_code,
                    ] : null,
                    $sku->size ? [
                        'id' => $sku->size->id,
                        'name' => 'Size',
                        'value' => $sku->size->name,
                        'code' => $sku->size->code ?? $sku->size->name,
                        'meta' => null,
                    ] : null,
                ])->filter()->values(),
            ]),

            // SEO
            'seo' => [
                'title' => $this->seo_title,
                'keywords' => $this->seo_keywords,
                'description' => $this->seo_description,
            ],

            // Size Chart
            'size_chart' => $this->sizeChart->first() ? [
                'id' => $this->sizeChart->first()->id,
                'name' => $this->sizeChart->first()->name,
                'description' => $this->sizeChart->first()->description,
                'measurements' => $this->sizeChart->first()->data?->table_data ?? [],
            ] : null,

            // Reviews
            'reviews_summary' => [
                'average_rating' => $this->reviews->avg('rating') ? round($this->reviews->avg('rating'), 1) : 0,
                'total_reviews' => $this->reviews->count(),
            ],
            'reviews' => $this->reviews->map(fn ($r) => [
                'id' => $r->id,
                'user' => [
                    'name' => $r->user?->name ?? $r->reviewer_name ?? 'Verified Buyer',
                ],
                'rating' => $r->rating,
                'comment' => $r->comment,
                'admin_reply' => $r->admin_reply,
                'created_at' => $r->created_at->format('M d, Y'),
                'images' => $r->images->map(fn ($img) => [
                    'id' => $img->id,
                    'url' => str_starts_with($img->image_path, 'storage/') || str_starts_with($img->image_path, 'uploads/') ? asset($img->image_path) : asset('storage/'.$img->image_path),
                ]),
            ]),
            
            // FAQs
            'faqs' => $this->relationLoaded('faqs') ? $this->faqs->map(fn($f) => [
                'id' => $f->id,
                'question' => $f->question,
                'answer' => $f->answer,
            ]) : [],
        ];
    }
}
