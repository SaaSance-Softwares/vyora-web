<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductListResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('is_active', true)
            ->with(['skus.color', 'images', 'categories.parent.parent', 'categoryMasterImages']);

        // Slugs filter
        if ($request->has('slugs')) {
            $slugs = explode(',', $request->slugs);
            $query->whereIn('slug', $slugs);
            if (! empty($slugs)) {
                $orderByRaw = 'CASE slug ';
                foreach ($slugs as $index => $slug) {
                    $orderByRaw .= "WHEN '".addslashes($slug)."' THEN $index ";
                }
                $orderByRaw .= 'ELSE '.count($slugs).' END';
                $query->orderByRaw($orderByRaw);
            }
        }

        // Category filter (Dynamic - includes deep descendants)
        if ($request->filled('category')) {
            $categorySlugs = explode(',', $request->category);

            // Fetch the requested categories
            $categoriesToSearch = Category::whereIn('slug', $categorySlugs)->get();
            $allCategoryIds = [];

            foreach ($categoriesToSearch as $cat) {
                $allCategoryIds[] = $cat->id;
                // Add 1st level children
                $children = $cat->children()->pluck('id')->toArray();
                $allCategoryIds = array_merge($allCategoryIds, $children);

                // Add 2nd level children
                foreach ($cat->children as $child) {
                    $allCategoryIds = array_merge($allCategoryIds, $child->children()->pluck('id')->toArray());
                }
            }
            $allCategoryIds = array_unique($allCategoryIds);

            if (! empty($allCategoryIds)) {
                $query->whereHas('categories', function ($q) use ($allCategoryIds) {
                    $q->whereIn('categories.id', $allCategoryIds);
                });
            } else {
                // If the slug doesn't match any category, still apply filter to return nothing
                $query->whereHas('categories', function ($q) use ($categorySlugs) {
                    $q->whereIn('slug', $categorySlugs);
                });
            }
        }

        // Collection filter (with smart virtual fallback for built-in presets)
        $virtualSortOverride = null;
        if ($request->filled('collection')) {
            $collectionSlugs = array_filter(explode(',', $request->collection));
            $matchingCollectionsCount = \App\Models\Collection::whereIn('slug', $collectionSlugs)->count();

            if ($matchingCollectionsCount > 0) {
                $query->whereHas('collections', function ($q) use ($collectionSlugs) {
                    $q->whereIn('slug', $collectionSlugs);
                });
            } elseif (count($collectionSlugs) === 1) {
                $preset = $collectionSlugs[0];
                if (in_array($preset, ['best_sellers', 'top_sellers', 'best_seller'])) {
                    $virtualSortOverride = 'top_sellers';
                } elseif ($preset === 'featured') {
                    $virtualSortOverride = 'featured';
                } elseif ($preset === 'new_arrivals') {
                    $virtualSortOverride = 'new';
                } else {
                    $query->whereHas('collections', function ($q) use ($collectionSlugs) {
                        $q->whereIn('slug', $collectionSlugs);
                    });
                }
            }
        }

        $baseQueryForFilters = clone $query;

        // Price Filter (via SKUs)
        if ($request->filled('min_price')) {
            $query->whereHas('skus', function ($q) use ($request) {
                $q->where('price', '>=', $request->min_price);
            });
        }
        if ($request->filled('max_price')) {
            $query->whereHas('skus', function ($q) use ($request) {
                $q->where('price', '<=', $request->max_price);
            });
        }

        // Size & Color (via SKUs)
        if ($request->filled('size') || $request->filled('color') || $request->filled('in_stock')) {
            $query->whereHas('skus', function ($q) use ($request) {
                if ($request->filled('in_stock') && $request->in_stock == '1') {
                    $q->where('stock', '>', 0);
                }
                if ($request->filled('size')) {
                    // try to match size by name or id, assuming ids or names passed
                    $sizes = explode(',', $request->size);
                    $q->whereHas('size', function ($sq) use ($sizes) {
                        $sq->whereIn('name', $sizes);
                    });
                }
                if ($request->filled('color')) {
                    $colors = explode(',', $request->color);
                    $q->whereHas('color', function ($cq) use ($colors) {
                        $cq->whereIn('name', $colors);
                    });
                }
            });
        }

        // Fit & Fabric (Custom Attributes)
        if ($request->filled('fit') || $request->filled('fabric')) {
            if ($request->filled('fit')) {
                $fits = explode(',', $request->fit);
                $query->whereHas('fit', function ($q) use ($fits) {
                    $q->whereIn('name', $fits);
                });
            }
            if ($request->filled('fabric')) {
                $fabrics = explode(',', $request->fabric);
                $query->whereHas('fabric', function ($q) use ($fabrics) {
                    $q->whereIn('name', $fabrics);
                });
            }
        }

        // Sorting
        $sort = $virtualSortOverride ?? $request->input('sort', 'new');

        // For price sorting, we join the skus table to get the minimum price per product
        if ($sort === 'price_low_high' || $sort === 'price_high_low') {
            $query->addSelect([
                'min_sku_price' => Sku::selectRaw('min(price)')
                    ->whereColumn('product_id', 'products.id'),
            ]);
        }

        switch ($sort) {
            case 'price_low_high':
                $query->orderBy('min_sku_price', 'asc');
                break;
            case 'price_high_low':
                $query->orderBy('min_sku_price', 'desc');
                break;
            case 'a_z':
                $query->orderBy('name', 'asc');
                break;
            case 'z_a':
                $query->orderBy('name', 'desc');
                break;
            case 'top_sellers':
            case 'best_seller':
            case 'best_sellers':
                $query->addSelect([
                    'total_sales_qty' => \App\Models\OrderItem::selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->whereNotIn('orders.status', ['cancelled', 'failed'])
                        ->where(function ($q) {
                            $q->whereColumn('order_items.product_id', 'products.id')
                              ->orWhereIn('order_items.sku_id', function ($sub) {
                                  $sub->select('id')->from('skus')->whereColumn('skus.product_id', 'products.id');
                              });
                        }),
                    'last_purchased_at' => \App\Models\OrderItem::selectRaw('MAX(order_items.created_at)')
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->whereNotIn('orders.status', ['cancelled', 'failed'])
                        ->where(function ($q) {
                            $q->whereColumn('order_items.product_id', 'products.id')
                              ->orWhereIn('order_items.sku_id', function ($sub) {
                                  $sub->select('id')->from('skus')->whereColumn('skus.product_id', 'products.id');
                              });
                        }),
                ])
                ->orderByDesc('total_sales_qty')
                ->orderByDesc('last_purchased_at')
                ->latest();
                break;
            case 'top_viewed':
                if (Schema::hasColumn('products', 'view_count')) {
                    $query->orderByDesc('view_count');
                }
                $query->latest();
                break;
            case 'featured':
                if (Schema::hasColumn('products', 'is_featured')) {
                    $query->orderByDesc('is_featured');
                }
                $query->latest();
                break;
            case 'new':
            default:
                if (! $request->has('slugs')) {
                    $query->latest();
                }
                break;
        }

        $limit = $request->input('limit', 20);
        $products = $query->withAvg(['reviews' => fn($q) => $q->where('is_approved', true)], 'rating')
                          ->withCount(['reviews' => fn($q) => $q->where('is_approved', true)])
                          ->paginate($limit);

        return ProductListResource::collection($products)->additional([
            'filters' => [
                'fits' => \App\Models\Fit::all()->map(function($f) use ($baseQueryForFilters) {
                    $q = clone $baseQueryForFilters;
                    $count = $q->where('fit_id', $f->id)->count();
                    return ['name' => $f->name, 'count' => $count];
                })->filter(function($f) {
                    return $f['count'] > 0;
                })->values()->toArray(),
                
                'fabrics' => \App\Models\Fabric::all()->map(function($f) use ($baseQueryForFilters) {
                    $q = clone $baseQueryForFilters;
                    $count = $q->where('fabric_id', $f->id)->count();
                    return ['name' => $f->name, 'count' => $count];
                })->filter(function($f) {
                    return $f['count'] > 0;
                })->values()->toArray(),
                
                'sizes' => \App\Models\Size::all()->map(function($size) use ($baseQueryForFilters) {
                    $q = clone $baseQueryForFilters;
                    $count = $q->whereHas('skus', function($sq) use ($size) {
                            $sq->where('size_id', $size->id);
                        })->count();
                    return ['name' => $size->name, 'count' => $count];
                })->filter(function($s) {
                    return $s['count'] > 0;
                })->values()->toArray(),
                
                'colors' => (
                    \App\Models\Attribute::whereRaw('LOWER(name) = ?', ['color'])->first()?->values?->map(function($v) use ($baseQueryForFilters) {
                        $q = clone $baseQueryForFilters;
                        $count = $q->whereHas('skus.attributeValues', function($sq) use ($v) {
                                $sq->where('attribute_values.id', $v->id);
                            })->count();
                        return ['name' => $v->value, 'hex' => $v->meta_value, 'count' => $count];
                    }) 
                    ?? \App\Models\Color::all()->map(function($c) use ($baseQueryForFilters) {
                        $q = clone $baseQueryForFilters;
                        $count = $q->whereHas('skus', function($sq) use ($c) {
                                $sq->where('color_id', $c->id);
                            })->count();
                        return ['name' => $c->name, 'hex' => $c->hex_code, 'count' => $count];
                    })
                )->filter(function($c) {
                    return $c['count'] > 0;
                })->values()->toArray(),
            ]
        ]);
    }
    public function show(Request $request, $slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['skus.attributeValues.attribute', 'images', 'categories.parent.parent', 'productType', 'sizeChart.data', 'categoryMasterImages'])
            ->firstOrFail();

        if ($request->filled('category')) {
            $requestedSlugs = explode(',', $request->category);
            $matchedCategories = $product->categories->whereIn('slug', $requestedSlugs);

            foreach ($matchedCategories as $cat) {
                $catImage = null;
                $current = $cat;

                // Walk up the category tree to find an image
                while ($current && ! $catImage) {
                    $catImage = $product->categoryMasterImages->where('category_id', $current->id)->first();
                    $current = $current->parent;
                }

                if ($catImage && ($catImage->image_path || $catImage->video_path)) {
                    // Force override the appended attribute dynamically
                    if ($catImage->video_path) {
                        $product->video_url = $catImage->video_url;
                    }
                    if ($catImage->image_path) {
                        $product->image_url = $catImage->image_url;
                        $product->preview_image = $catImage->image_path;
                    }
                    break;
                }
            }
        }

        // Increment view count for analytics
        $product->increment('view_count');

        return new ProductResource($product);
    }

    public function priceHistory($id)
    {
        $history = \App\Models\SkuPriceHistory::where('sku_id', $id)
            ->where('created_at', '>=', now()->subDays(30))
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($history);
    }
}
