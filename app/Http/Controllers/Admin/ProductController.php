<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Size;
use App\Models\Fit;
use App\Models\Fabric;
use App\Models\SizeChart;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Models\DeliveryTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['skus', 'categories'])->withCount('orderItems as purchase_count')->latest();

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'draft') {
                $query->where('is_active', false);
            } elseif ($status === 'low_stock') {
                $query->whereHas('skus', fn ($q) => $q->where('stock', '>', 0)->where('stock', '<=', 5));
            } elseif ($status === 'out_of_stock') {
                $query->whereHas('skus', fn ($q) => $q->where('stock', 0));
            }
        }

        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhereHas('skus', function ($sq) use ($search) {
                        $sq->where('code', 'like', '%' . $search . '%');
                    });
            });
        }

        $products = $query->paginate(15)->withQueryString();

        $totalProducts = Product::count();
        $activeProducts = Product::where('is_active', true)->count();

        $stats = [
            'all' => $totalProducts,
            'total' => $totalProducts,
            'active' => $activeProducts,
            'draft' => $totalProducts - $activeProducts,
            'low_stock' => Sku::where('stock', '>', 0)->where('stock', '<=', 5)->count(),
            'out_of_stock' => Sku::where('stock', 0)->count(),
            'low_stock_products' => Product::whereHas('skus', fn ($q) => $q->where('stock', '>', 0)->where('stock', '<=', 5))->count(),
            'out_of_stock_products' => Product::whereHas('skus', fn ($q) => $q->where('stock', 0))->count(),
        ];

        $sizeCharts = \App\Models\SizeChart::all();
        $fits = \App\Models\Fit::all();
        $fabrics = \App\Models\Fabric::all();
        $productTypes = \App\Models\ProductType::all();
        $categories = \App\Models\Category::whereNull('parent_id')->with('children.children')->get();
        $collections = \App\Models\Collection::all();
        $deliveryTimelines = \App\Models\DeliveryTimeline::all();
        $qikinkEnabled = \App\Models\ThemeSetting::where('group', 'integration.qikink')->where('key', 'enabled')->value('value') == '1';
        
        $taxRows = \App\Models\ThemeSetting::where('group', 'tax_shipping')->get()->keyBy('key');
        $taxes = json_decode($taxRows->get('taxes')?->value ?? '[{"id":"t1","name":"GST 5%","rate":5},{"id":"t2","name":"GST 18%","rate":18}]', true);

        return view('admin.products.index', compact('products', 'stats', 'sizeCharts', 'fits', 'fabrics', 'productTypes', 'categories', 'collections', 'deliveryTimelines', 'qikinkEnabled', 'taxes'));
    }

    public function search(Request $request)
    {
        $query = $request->get('query');
        $products = Product::where('name', 'like', "%{$query}%")
            ->select('id', 'name', 'preview_image')
            ->limit(20)
            ->get();

        // Transform image URL
        $products->transform(function ($product) {
            $product->image_url = $product->preview_image ? '/'.$product->preview_image : null;

            return $product;
        });

        return response()->json($products);
    }

    public function analytics(Product $product)
    {
        $product->loadMissing('orderItems.order');
        
        $viewCount = $product->view_count;
        $purchaseCount = $product->orderItems->count();
        
        // Count items in returned/cancelled orders
        $returnCount = $product->orderItems->filter(function($item) {
            return in_array($item->order->status, ['returned', 'cancelled', 'refunded']);
        })->count();

        // Revenue (sum of total for items in completed/delivered/shipped orders)
        $revenue = $product->orderItems->filter(function($item) {
            return in_array($item->order->status, ['completed', 'delivered', 'shipped']);
        })->sum('total');

        $conversionRate = $viewCount > 0 ? round(($purchaseCount / $viewCount) * 100, 2) : 0;
        $returnRate = $purchaseCount > 0 ? round(($returnCount / $purchaseCount) * 100, 2) : 0;

        return view('admin.products.analytics', compact(
            'product', 'viewCount', 'purchaseCount', 'returnCount', 
            'revenue', 'conversionRate', 'returnRate'
        ));
    }

    public function create()
    {
        $categories = Category::whereNull('parent_id')->with('children.children')->get();
        $collections = Collection::where('is_active', true)->get();
        $productTypes = ProductType::all();
        $sizeCharts = SizeChart::where('is_active', true)->orderBy('name')->get();
        $colors = Color::orderBy('name')->get();
        $sizes = Size::orderBy('name')->get();
        $fits = Fit::orderBy('name')->get();
        $fabrics = Fabric::orderBy('name')->get();

        $taxRows = ThemeSetting::where('group', 'tax_shipping')->get()->keyBy('key');
        $taxes = json_decode($taxRows->get('taxes')?->value ?? '[{"id":"t1","name":"GST 5%","rate":5},{"id":"t2","name":"GST 18%","rate":18}]', true);
        
        $deliveryTimelines = DeliveryTimeline::orderBy('created_at', 'desc')->get();

        return view('admin.products.create', compact('categories', 'collections', 'productTypes', 'sizeCharts', 'colors', 'sizes', 'fits', 'fabrics', 'taxes', 'deliveryTimelines'));
    }

    public function store(Request $request)
    {
        // Enforce slug formatting
        $request->merge([
            'slug' => Str::slug($request->slug ?? $request->name),
        ]);

        $request->strictValidate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug',
            'brand_name' => 'nullable|string|max:255',
            'short_description' => 'nullable|string|max:5000',
            'use_case' => 'nullable|string|max:255',
            'long_description' => 'nullable|string|max:5000',
            'product_type_id' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:5000',
            'seo_keywords' => 'nullable|string|max:1000',
            'is_returnable' => 'boolean',
            'return_days' => 'nullable|integer|min:0',
            'is_exchangeable' => 'boolean',
            'exchange_days' => 'nullable|integer|min:0',
            'on_sale' => 'boolean',
            'is_featured' => 'boolean',
            'use_qikink' => 'boolean',
            'tax_class' => 'nullable|string|max:255',
            'delivery_timeline_id' => 'nullable|exists:delivery_timelines,id',
            'fit_id' => 'nullable|exists:fits,id',
            'fabric_id' => 'nullable|exists:fabrics,id',
            'categories' => 'nullable|array',
            'categories.*' => 'string|max:255',
            'collections' => 'nullable|array',
            'collections.*' => 'string|max:255',
            'size_chart_id' => 'nullable|string|max:255',
            'new_skus' => 'nullable|array|max:100',
            'new_skus.*' => 'array',
            'new_skus.*.code' => 'nullable|string|max:255',
            'new_skus.*.price' => 'nullable|numeric',
            'new_skus.*.mrp' => 'nullable|numeric',
            'new_skus.*.stock' => 'nullable|integer',
            'new_skus.*.color_id' => 'nullable|string|max:255',
            'new_skus.*.size' => 'nullable|string|max:255',
            'new_skus.*.design_sku' => 'nullable|string|max:255',
            'new_skus.*.product_sku' => 'nullable|string|max:255',
            'new_skus.*.weight' => 'nullable|numeric',
            'new_skus.*.width' => 'nullable|numeric',
            'new_skus.*.height' => 'nullable|numeric',
            'new_skus.*.length' => 'nullable|numeric',
            'redirect_tab' => 'nullable|string|max:255',
            'preview_image' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'required_with:faqs|string|max:1000',
            'faqs.*.answer' => 'required_with:faqs|string',
        ]);

        // Create product
        $data = [
            'name' => $request->name,
            'slug' => $request->slug,
            'brand_name' => $request->brand_name,
            'short_description' => $request->short_description,
            'use_case' => $request->use_case,
            'long_description' => $request->long_description,
            'product_type_id' => $request->product_type_id,
            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'seo_keywords' => $request->seo_keywords,
            'is_active' => false, // Products are inactive by default until admin activates
            'is_featured' => $request->has('is_featured'),
            'is_returnable' => $request->has('is_returnable'),
            'return_days' => $request->return_days ?? 7,
            'is_exchangeable' => $request->has('is_exchangeable'),
            'exchange_days' => $request->exchange_days ?? 7,
            'on_sale' => $request->has('on_sale'),
            'use_qikink' => $request->has('use_qikink'),
            'tax_class' => $request->tax_class,
            'delivery_timeline_id' => $request->delivery_timeline_id,
            'fit_id' => $request->fit_id,
            'fabric_id' => $request->fabric_id,
        ];

        // Handle preview image upload
        if ($request->hasFile('preview_image')) {
            $file = $request->file('preview_image');
            $fileName = time().'_'.$file->getClientOriginalName();
            $relativePath = 'storage/products/preview';
            $destinationPath = public_path($relativePath);
            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $fileName);
            $data['preview_image'] = "{$relativePath}/{$fileName}";
        }

        $product = Product::create($data);

        // Sync associations
        if ($request->has('categories')) {
            $product->categories()->sync($request->categories);
        }

        if ($request->has('collections')) {
            $product->collections()->sync($request->collections);
        }

        if ($request->filled('size_chart_id')) {
            $product->sizeChart()->sync([$request->size_chart_id]);
        }

        // Create new SKUs if provided
        if ($request->has('new_skus')) {
            foreach ($request->new_skus as $newSku) {
                if (! empty($newSku['code']) && isset($newSku['stock'])) {
                    $sizeId = null;
                    if (! empty($newSku['size'])) {
                        $size = Size::firstOrCreate(
                            ['name' => trim($newSku['size'])],
                            ['code' => strtoupper(trim($newSku['size']))]
                        );
                        $sizeId = $size->id;
                    }

                    $product->skus()->create([
                        'code' => $newSku['code'],
                        'price' => $newSku['price'] ?: 0,
                        'mrp' => ! empty($newSku['mrp']) ? $newSku['mrp'] : null,
                        'purchase_price' => ! empty($newSku['purchase_price']) ? $newSku['purchase_price'] : null,
                        'stock' => $newSku['stock'],
                        'color_id' => $newSku['color_id'] ?: null,
                        'size_id' => $sizeId,
                    ]);
                }
            }
        }

        if ($request->has('faqs') && is_array($request->faqs)) {
            foreach ($request->faqs as $index => $faqData) {
                if (!empty($faqData['question']) && !empty($faqData['answer'])) {
                    $product->faqs()->create([
                        'question' => $faqData['question'],
                        'answer' => $faqData['answer'],
                        'sort_order' => $index
                    ]);
                }
            }
        }

        $tab = $request->input('redirect_tab', 'info');

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created successfully')
            ->withFragment($tab);
    }

    public function edit(Product $product)
    {
        $product->load([
            'skus.color',
            'skus.size',
            'categories',
            'collections',
            'images' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'images.color',
            'productType',
            'categoryMasterImages',
            'shortlinks',
        ]);

        $categories = Category::whereNull('parent_id')->with('children.children')->get();
        $collections = Collection::where('is_active', true)->get();
        $productTypes = ProductType::all();
        
        $rootCategories = collect();
        foreach ($product->categories as $category) {
            $current = $category;
            while ($current->parent_id != null) {
                $current = $current->parent;
            }
            if (!$rootCategories->contains('id', $current->id)) {
                $rootCategories->push($current);
            }
        }
        $productCategories = $rootCategories;

        // Get unique colors from product SKUs
        $productColors = $product->skus->pluck('color')->unique('id')->filter();

        // Group images by color_id
        $mediaByColor = $product->images->groupBy('color_id');

        // Get all active size charts
        $sizeCharts = SizeChart::where('is_active', true)->orderBy('name')->get();

        // Get available attributes for new variants
        $colors = Color::orderBy('name')->get();
        $sizes = Size::orderBy('name')->get();
        $fits = Fit::orderBy('name')->get();
        $fabrics = Fabric::orderBy('name')->get();

        $taxRows = ThemeSetting::where('group', 'tax_shipping')->get()->keyBy('key');
        $taxes = json_decode($taxRows->get('taxes')?->value ?? '[{"id":"t1","name":"GST 5%","rate":5},{"id":"t2","name":"GST 18%","rate":18}]', true);
        
        $deliveryTimelines = DeliveryTimeline::orderBy('created_at', 'desc')->get();

        return view('admin.products.edit', compact('product', 'categories', 'collections', 'productTypes', 'productColors', 'mediaByColor', 'sizeCharts', 'colors', 'sizes', 'fits', 'fabrics', 'productCategories', 'taxes', 'deliveryTimelines'));
    }

    public function update(Request $request, Product $product)
    {
        // Enforce slug formatting
        $request->merge([
            'slug' => Str::slug($request->slug),
        ]);

        $request->strictValidate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug,'.$product->id,
            'brand_name' => 'nullable|string|max:255',
            'short_description' => 'nullable|string|max:5000',
            'use_case' => 'nullable|string|max:255',
            'long_description' => 'nullable|string|max:5000',
            'product_type_id' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:5000',
            'seo_keywords' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'is_returnable' => 'boolean',
            'return_days' => 'nullable|integer|min:0',
            'is_exchangeable' => 'boolean',
            'exchange_days' => 'nullable|integer|min:0',
            'on_sale' => 'boolean',
            'is_featured' => 'boolean',
            'use_qikink' => 'boolean',
            'tax_class' => 'nullable|string|max:255',
            'delivery_timeline_id' => 'nullable|exists:delivery_timelines,id',
            'fit_id' => 'nullable|exists:fits,id',
            'fabric_id' => 'nullable|exists:fabrics,id',
            'categories' => 'nullable|array',
            'categories.*' => 'string|max:255',
            'collections' => 'nullable|array',
            'collections.*' => 'string|max:255',
            'size_chart_id' => 'nullable|string|max:255',
            'skus' => 'nullable|array|max:100',
            'skus.*' => 'array',
            'skus.*.code' => 'required|string|max:255',
            'skus.*.price' => 'required|numeric|min:0|max:9999999',
            'skus.*.mrp' => 'nullable|numeric|min:0|max:9999999',
            'skus.*.stock' => 'required|integer|min:0|max:999999',
            'skus.*.design_sku' => 'nullable|string|max:255',
            'skus.*.product_sku' => 'nullable|string|max:255',
            'skus.*.weight' => 'nullable|numeric',
            'skus.*.width' => 'nullable|numeric',
            'skus.*.height' => 'nullable|numeric',
            'skus.*.length' => 'nullable|numeric',
            'new_skus' => 'nullable|array|max:100',
            'new_skus.*' => 'array',
            'new_skus.*.code' => 'nullable|string|max:255',
            'new_skus.*.price' => 'nullable|numeric',
            'new_skus.*.mrp' => 'nullable|numeric',
            'new_skus.*.stock' => 'nullable|integer',
            'new_skus.*.color_id' => 'nullable|string|max:255',
            'new_skus.*.size' => 'nullable|string|max:255',
            'new_skus.*.design_sku' => 'nullable|string|max:255',
            'new_skus.*.product_sku' => 'nullable|string|max:255',
            'new_skus.*.weight' => 'nullable|numeric',
            'new_skus.*.width' => 'nullable|numeric',
            'new_skus.*.height' => 'nullable|numeric',
            'new_skus.*.length' => 'nullable|numeric',
            'redirect_tab' => 'nullable|string|max:255',
            'preview_image' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'required_with:faqs|string|max:1000',
            'faqs.*.answer' => 'required_with:faqs|string',
        ]);

        // Update basic product details
        // Update basic product details
        $data = [
            'name' => $request->name,
            'slug' => $request->slug,
            'brand_name' => $request->brand_name,
            'short_description' => $request->short_description,
            'use_case' => $request->use_case,
            'long_description' => $request->long_description,
            'product_type_id' => $request->product_type_id,
            'seo_title' => $request->seo_title,
            'seo_description' => $request->seo_description,
            'seo_keywords' => $request->seo_keywords,
            'is_active' => $request->has('is_active'),
            'is_featured' => $request->has('is_featured'),
            'is_returnable' => $request->has('is_returnable'),
            'return_days' => $request->return_days ?? 7,
            'is_exchangeable' => $request->has('is_exchangeable'),
            'exchange_days' => $request->exchange_days ?? 7,
            'on_sale' => $request->has('on_sale'),
            'use_qikink' => $request->has('use_qikink'),
            'tax_class' => $request->tax_class,
            'delivery_timeline_id' => $request->delivery_timeline_id,
            'fit_id' => $request->fit_id,
            'fabric_id' => $request->fabric_id,
        ];

        // Handle Master Image Upload
        if ($request->hasFile('preview_image')) {

            // Delete old image if exists
            if ($product->preview_image) {
                $oldPath = public_path("/{$product->preview_image}");
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $file = $request->file('preview_image');
            $fileName = time().'_'.$file->getClientOriginalName();
            $relativePath = 'storage/products/preview';
            $destinationPath = public_path($relativePath);
            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $fileName);
            $data['preview_image'] = "{$relativePath}/{$fileName}";
        } elseif ($request->file('preview_image') && ! $request->file('preview_image')->isValid()) {
            $file = $request->file('preview_image');
            $msg = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Media should be less than 2 MB.'
                : 'Upload failed: '.$file->getErrorMessage();

            return redirect()->back()
                ->withInput()
                ->withFragment($request->input('redirect_tab', 'media'))
                ->withErrors(['preview_image' => $msg]);
        }

        $product->update($data);

        // Sync Associations
        if ($request->has('categories')) {
            $product->categories()->sync($request->categories);
        } else {
            $product->categories()->detach();
        }

        if ($request->has('collections')) {
            $product->collections()->sync($request->collections);
        } else {
            $product->collections()->detach();
        }

        // Sync Size Chart (one product can have only one size chart)
        if ($request->filled('size_chart_id')) {
            $product->sizeChart()->sync([$request->size_chart_id]);
        } else {
            $product->sizeChart()->detach();
        }

        // Update SKUs
        if ($request->has('skus')) {
            foreach ($request->skus as $skuId => $skuData) {
                // Ensure we only update SKUs belonging to this product
                $sku = $product->skus()->find($skuId);
                if ($sku) {
                    $skuDataToUpdate = [
                        'code' => $skuData['code'],
                        'price' => $skuData['price'],
                        'stock' => $skuData['stock'],
                        'design_sku' => $skuData['design_sku'] ?? null,
                        'product_sku' => $skuData['product_sku'] ?? null,
                        'weight' => isset($skuData['weight']) && $skuData['weight'] !== '' ? $skuData['weight'] : null,
                        'width' => isset($skuData['width']) && $skuData['width'] !== '' ? $skuData['width'] : null,
                        'height' => isset($skuData['height']) && $skuData['height'] !== '' ? $skuData['height'] : null,
                        'length' => isset($skuData['length']) && $skuData['length'] !== '' ? $skuData['length'] : null,
                    ];
                    if (array_key_exists('mrp', $skuData)) {
                        $skuDataToUpdate['mrp'] = $skuData['mrp'] !== null && $skuData['mrp'] !== '' ? $skuData['mrp'] : null;
                    }
                    if (array_key_exists('purchase_price', $skuData)) {
                        $skuDataToUpdate['purchase_price'] = $skuData['purchase_price'] !== null && $skuData['purchase_price'] !== '' ? $skuData['purchase_price'] : null;
                    }
                    $sku->update($skuDataToUpdate);
                }
            }
        }

        // Create new SKUs
        if ($request->has('new_skus')) {
            foreach ($request->new_skus as $newSku) {
                // Validate basic required fields for a new SKU
                if (! empty($newSku['code']) && isset($newSku['stock'])) {
                    // Handle manual size entry - find or create the size
                    $sizeId = null;
                    if (! empty($newSku['size'])) {
                        $size = Size::firstOrCreate(
                            ['name' => trim($newSku['size'])],
                            ['code' => strtoupper(trim($newSku['size']))]
                        );
                        $sizeId = $size->id;
                    }

                    $product->skus()->create([
                        'code' => $newSku['code'],
                        'price' => $newSku['price'] ?: 0,
                        'mrp' => ! empty($newSku['mrp']) ? $newSku['mrp'] : null,
                        'purchase_price' => ! empty($newSku['purchase_price']) ? $newSku['purchase_price'] : null,
                        'stock' => $newSku['stock'],
                        'color_id' => $newSku['color_id'] ?: null,
                        'size_id' => $sizeId,
                        'design_sku' => $newSku['design_sku'] ?? null,
                        'product_sku' => $newSku['product_sku'] ?? null,
                        'weight' => isset($newSku['weight']) && $newSku['weight'] !== '' ? $newSku['weight'] : null,
                        'width' => isset($newSku['width']) && $newSku['width'] !== '' ? $newSku['width'] : null,
                        'height' => isset($newSku['height']) && $newSku['height'] !== '' ? $newSku['height'] : null,
                        'length' => isset($newSku['length']) && $newSku['length'] !== '' ? $newSku['length'] : null,
                    ]);
                }
            }
        }

        if ($request->has('faqs')) {
            $product->faqs()->delete();
            if (is_array($request->faqs)) {
                foreach ($request->faqs as $index => $faqData) {
                    if (!empty($faqData['question']) && !empty($faqData['answer'])) {
                        $product->faqs()->create([
                            'question' => $faqData['question'],
                            'answer' => $faqData['answer'],
                            'sort_order' => $index
                        ]);
                    }
                }
            }
        }

        $tab = $request->input('redirect_tab', 'info');

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product updated successfully')
            ->withFragment($tab);
    }

    public function export()
    {
        $products = Product::with(['skus', 'productType'])->latest()->get();

        $taxRows = \App\Models\ThemeSetting::where('group', 'tax_shipping')->get()->keyBy('key');
        $taxes = json_decode($taxRows->get('taxes')?->value ?? '[]', true);
        $taxesCollection = collect($taxes);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_export_' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($products, $taxesCollection) {
            $file = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($file, [
                'Product Name', 
                'Available SKUs', 
                'HSN', 
                'Short Description', 
                'Price', 
                'GST Rate'
            ]);

            foreach ($products as $product) {
                $skus = $product->skus->pluck('code')->filter()->join(', ');
                $hsn = $product->productType ? $product->productType->hsn_code : '';
                
                $price = '';
                if ($product->skus->isNotEmpty()) {
                    $minPrice = $product->skus->min('price');
                    $maxPrice = $product->skus->max('price');
                    $price = $minPrice == $maxPrice ? $minPrice : $minPrice . ' - ' . $maxPrice;
                }

                $gstRate = '';
                if ($product->tax_class) {
                    $tax = $taxesCollection->firstWhere('id', $product->tax_class);
                    if ($tax) {
                        $gstRate = $tax['rate'] . '%';
                    }
                }

                \App\Support\CsvHelper::putCsv($file, [
                    $product->name,
                    $skus,
                    $hsn,
                    $product->short_description,
                    $price,
                    $gstRate
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportZohoBooks()
    {
        $products = Product::with(['skus.size', 'skus.color', 'productType'])->latest()->get();

        $taxRows = \App\Models\ThemeSetting::where('group', 'tax_shipping')->get()->keyBy('key');
        $taxes = json_decode($taxRows->get('taxes')?->value ?? '[]', true);
        $taxesCollection = collect($taxes);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="zoho_books_items_' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($products, $taxesCollection) {
            $file = fopen('php://output', 'w');
            
            // Standard columns for Zoho Books Items
            fputcsv($file, [
                'Item Name', 
                'SKU', 
                'HSN/SAC', 
                'Description', 
                'Rate', 
                'Product Type',
                'Account',
                'Usage unit',
                'Purchase Rate',
                'Item Type',
                'Purchase Account',
                'Status'
            ]);

            foreach ($products as $product) {
                $hsn = $product->productType ? $product->productType->hsn_code : '';
                
                // Description without HTML tags
                $description = strip_tags($product->short_description ?? $product->long_description ?? '');
                // Clean up excessive whitespace/newlines just in case
                $description = preg_replace('/\s+/', ' ', $description);

                foreach ($product->skus as $sku) {
                    $itemName = $product->name;
                    $sizeName = $sku->size ? $sku->size->name : '';
                    $colorName = $sku->color ? $sku->color->name : '';
                    
                    $attributes = array_filter([$sizeName, $colorName]);
                    if (!empty($attributes)) {
                        $itemName .= ' - ' . implode(' - ', $attributes);
                    }

                    \App\Support\CsvHelper::putCsv($file, [
                        $itemName,                   // Item Name
                        $sku->code,                  // SKU
                        $hsn,                        // HSN/SAC
                        trim($description),          // Description (without HTML tags)
                        $sku->price,                 // Rate (Price)
                        'goods',                     // Product Type
                        'Sales',                     // Account
                        'pcs',                       // Usage unit
                        $sku->purchase_price ?? '',  // Purchase Rate
                        'Sales and Purchases',       // Item Type
                        'Cost of Goods Sold',        // Purchase Account
                        'Active'                     // Status
                    ]);
                }
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function destroy(Product $product)
    {
        // Check if product has any orders
        // Assuming relationship or direct query. Let's use direct query to be safe if relation is missing.
        $hasOrders = DB::table('order_items')->where('product_id', $product->id)->exists();

        if ($hasOrders) {
            return back()->with('error', 'Cannot delete product: There are existing purchases associated with it.');
        }

        // Proceed to delete
        // Detach relations first if needed, but cascade usually handles it.
        // Explicitly ensuring SKUs are handled if cascade is missing, but migration said cascade.
        // Let's just delete the product.
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'product_ids' => 'required|string',
        ]);

        // Convert comma-separated string to array
        $productIds = array_filter(explode(',', $request->product_ids));
        
        if (empty($productIds)) {
            return back()->with('error', 'No products selected.');
        }

        $updateData = [];

        $fields = ['fit_id', 'fabric_id', 'product_type_id', 'delivery_timeline_id', 'tax_class', 'return_days', 'exchange_days'];
        foreach ($fields as $field) {
            if ($request->filled($field)) {
                $updateData[$field] = $request->$field;
            }
        }
        
        $boolFields = ['is_active', 'is_featured', 'is_returnable', 'is_exchangeable', 'on_sale', 'use_qikink'];
        foreach ($boolFields as $field) {
            if ($request->filled($field) && $request->$field !== 'leave') {
                $updateData[$field] = $request->$field === '1';
            }
        }

        if (!empty($updateData)) {
            Product::whereIn('id', $productIds)->update($updateData);
        }

        $products = Product::whereIn('id', $productIds)->get();

        if ($request->filled('size_chart_id')) {
            foreach ($products as $product) {
                $product->sizeChart()->sync([$request->size_chart_id]);
            }
        }

        if ($request->filled('categories')) {
            foreach ($products as $product) {
                // If they check multiple checkboxes, it replaces the product's categories
                $product->categories()->sync($request->categories);
            }
        }

        if ($request->filled('collections')) {
            foreach ($products as $product) {
                $product->collections()->sync($request->collections);
            }
        }

        return back()->with('success', count($productIds) . ' products updated successfully.');
    }
}