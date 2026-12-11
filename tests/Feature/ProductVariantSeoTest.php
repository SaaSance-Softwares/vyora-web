<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Size;
use App\Models\Sku;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductVariantSeoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();
    }

    private function createMinimalSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('theme_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->nullable();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('product_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('delivery_timelines', function (Blueprint $table) {
            $table->id();
            $table->integer('min_days')->default(2);
            $table->integer('max_days')->default(5);
            $table->boolean('show_to_user')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_type_id')->nullable();
            $table->unsignedBigInteger('delivery_timeline_id')->nullable();
            $table->unsignedBigInteger('fit_id')->nullable();
            $table->unsignedBigInteger('fabric_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('long_description')->nullable();
            $table->string('brand_name')->nullable();
            $table->string('preview_image')->nullable();
            $table->string('video_url')->nullable();
            $table->json('tags')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->text('seo_keywords')->nullable();
            $table->string('use_case')->nullable();
            $table->string('tax_class')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_returnable')->default(true);
            $table->integer('return_days')->nullable();
            $table->boolean('is_exchangeable')->default(true);
            $table->integer('exchange_days')->nullable();
            $table->boolean('on_sale')->default(false);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();
        });

        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('hex_code');
            $table->timestamps();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->timestamps();
        });

        Schema::create('skus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('short_code')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('mrp', 10, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('sku_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sku_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->decimal('mrp', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('color_id')->nullable();
            $table->unsignedBigInteger('attribute_value_id')->nullable();
            $table->string('image_path');
            $table->string('media_type')->default('image');
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('product_id');
        });

        Schema::create('size_charts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('product_size_chart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('size_chart_id');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('rating')->default(5);
            $table->text('comment')->nullable();
            $table->text('admin_reply')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('faqable_type');
            $table->unsignedBigInteger('faqable_id');
            $table->string('question');
            $table->text('answer');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default_magic')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedHoodieProduct(): Product
    {
        $product = Product::create([
            'name' => 'Plain Cotton Hoodie',
            'slug' => 'plain-cotton-hoodie',
            'short_description' => '<p>Heavyweight 400 GSM combed cotton hoodie.</p>',
            'long_description' => '<p>Designed for everyday streetwear comfort.</p>',
            'brand_name' => 'Dope Style',
            'preview_image' => 'products/hoodie-main.jpg',
            'is_active' => true,
        ]);

        $black = Color::create(['name' => 'Black', 'hex_code' => '#000000']);
        $white = Color::create(['name' => 'White', 'hex_code' => '#FFFFFF']);
        $grey = Color::create(['name' => 'Grey', 'hex_code' => '#808080']);
        $lightPink = Color::create(['name' => 'Light Pink', 'hex_code' => '#FFB6C1']);

        $sizeS = Size::create(['name' => 'S', 'code' => 'S']);
        $sizeM = Size::create(['name' => 'M', 'code' => 'M']);

        ProductImage::create([
            'product_id' => $product->id,
            'color_id' => $black->id,
            'image_path' => 'products/hoodie-black.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'color_id' => $lightPink->id,
            'image_path' => 'products/hoodie-light-pink.jpg',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        Sku::create([
            'product_id' => $product->id,
            'color_id' => $black->id,
            'size_id' => $sizeS->id,
            'code' => 'DS-PCH-BLK-S',
            'price' => 1499,
            'mrp' => 1999,
            'stock' => 10,
        ]);

        Sku::create([
            'product_id' => $product->id,
            'color_id' => $white->id,
            'size_id' => $sizeM->id,
            'code' => 'DS-PCH-WHT-M',
            'price' => 1499,
            'mrp' => 1999,
            'stock' => 5,
        ]);

        // Completely out of stock colour -> should NOT appear in Available Colours
        Sku::create([
            'product_id' => $product->id,
            'color_id' => $grey->id,
            'size_id' => $sizeM->id,
            'code' => 'DS-PCH-GRY-M',
            'price' => 1499,
            'mrp' => 1999,
            'stock' => 0,
        ]);

        Sku::create([
            'product_id' => $product->id,
            'color_id' => $lightPink->id,
            'size_id' => $sizeS->id,
            'code' => 'DS-PCH-LPK-S',
            'price' => 1599,
            'mrp' => 1999,
            'stock' => 8,
        ]);

        return $product;
    }

    public function test_product_page_renders_product_group_json_ld_available_colors_and_clean_canonical(): void
    {
        $product = $this->seedHoodieProduct();

        $response = $this->get('/product/plain-cotton-hoodie?color=light-pink');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Canonical URL must remain clean parent URL without ?color= query param
        $expectedCanonical = url('/product/plain-cotton-hoodie');
        $this->assertStringContainsString(
            '<link rel="canonical" href="' . $expectedCanonical . '" />',
            $html
        );

        // Available Colours in crawlable noscript HTML excludes out-of-stock Grey
        $this->assertStringContainsString(
            '<strong>Available Colours:</strong> Black, White and Light Pink.',
            $html
        );
        $this->assertStringNotContainsString(
            'Available Colours:</strong> Black, White, Grey',
            $html
        );

        // Inertia page props include resolved initialColor
        $response->assertInertia(fn ($page) => $page
            ->component('Product/Show')
            ->where('initialColor', 'Light Pink')
        );

        // Extract JSON-LD blocks and verify exactly one ProductGroup schema exists
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $schemas = collect($matches[1])
            ->map(fn ($raw) => json_decode(trim($raw), true))
            ->filter();

        $productGroupSchemas = $schemas->where('@type', 'ProductGroup')->values();
        $productSchemas = $schemas->where('@type', 'Product')->values();

        $this->assertCount(1, $productGroupSchemas);
        $this->assertCount(0, $productSchemas);

        $pg = $productGroupSchemas->first();
        $this->assertSame('Plain Cotton Hoodie', $pg['name']);
        $this->assertSame((string) $product->id, $pg['productGroupID']);
        $this->assertSame(['https://schema.org/color', 'https://schema.org/size'], $pg['variesBy']);
        $this->assertCount(4, $pg['hasVariant']);

        $pinkVariant = collect($pg['hasVariant'])->firstWhere('sku', 'DS-PCH-LPK-S');
        $this->assertNotNull($pinkVariant);
        $this->assertSame('Light Pink', $pinkVariant['color']);
        $this->assertSame('S', $pinkVariant['size']);
        $this->assertStringContainsString('hoodie-light-pink.jpg', $pinkVariant['image']);
        $this->assertSame(1599, $pinkVariant['offers']['price']);
        $this->assertSame('INR', $pinkVariant['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $pinkVariant['offers']['availability']);

        $greyVariant = collect($pg['hasVariant'])->firstWhere('sku', 'DS-PCH-GRY-M');
        $this->assertNotNull($greyVariant);
        $this->assertSame('https://schema.org/OutOfStock', $greyVariant['offers']['availability']);
    }

    public function test_non_variant_product_preserves_product_schema(): void
    {
        $product = Product::create([
            'name' => 'Dope Style Tote Bag',
            'slug' => 'dope-style-tote-bag',
            'short_description' => 'Canvas everyday tote bag.',
            'brand_name' => 'Dope Style',
            'preview_image' => 'products/tote.jpg',
            'is_active' => true,
        ]);

        Sku::create([
            'product_id' => $product->id,
            'code' => 'DS-TOTE-01',
            'price' => 499,
            'mrp' => 699,
            'stock' => 12,
        ]);

        $response = $this->get('/product/dope-style-tote-bag');
        $response->assertStatus(200);

        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $schemas = collect($matches[1])
            ->map(fn ($raw) => json_decode(trim($raw), true))
            ->filter();

        $this->assertCount(1, $schemas->where('@type', 'Product'));
        $this->assertCount(0, $schemas->where('@type', 'ProductGroup'));
        $this->assertSame('DS-TOTE-01', $schemas->firstWhere('@type', 'Product')['sku']);
    }

    public function test_google_merchant_feed_outputs_variant_items(): void
    {
        Cache::forget('merchant_feed_xml_v3');
        $product = $this->seedHoodieProduct();

        $response = $this->get('/google-merchant-feed.xml');
        $response->assertStatus(200);

        $xml = $response->getContent();
        $this->assertStringContainsString('<g:id>DS-PCH-LPK-S</g:id>', $xml);
        $this->assertStringContainsString('<g:item_group_id>' . $product->id . '</g:item_group_id>', $xml);
        $this->assertStringContainsString('<g:color>Light Pink</g:color>', $xml);
        $this->assertStringContainsString('<g:size>S</g:size>', $xml);
        $this->assertStringContainsString('hoodie-light-pink.jpg', $xml);
    }
}
