<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewInvite;
use App\Models\SearchQuery;
use App\Models\Size;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalysisEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_analysis_page_renders_new_growth_analytics_and_csv_exports(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $vip = User::factory()->create([
            'role' => 'user',
            'name' => '=CMD("vip")',
            'email' => 'vip@example.com',
        ]);

        $order = Order::create([
            'user_id' => $vip->id,
            'order_number' => 'ORD-ANA-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'total_amount' => 2500,
        ]);

        $product = Product::create(['name' => 'Hoodie', 'slug' => 'hoodie-'.uniqid(), 'is_active' => true]);
        Review::create(['product_id' => $product->id, 'user_id' => $vip->id, 'order_id' => $order->id, 'rating' => 5, 'is_approved' => true]);
        ReviewInvite::create(['order_id' => $order->id, 'token' => 'tok-ana-1', 'expires_at' => now()->addDays(7), 'sent_at' => now(), 'completed_at' => now()]);

        GiftCard::create([
            'card_number' => 'GC-ANA-1',
            'code' => hash('sha256', 'GC-ANA-1'),
            'amount' => 1000,
            'used_amount' => 250,
            'remaining_amount' => 750,
            'status' => 'partially_used',
        ]);

        SearchQuery::create([
            'query' => '=linen jacket',
            'normalized_query' => 'linen jacket',
            'count' => 12,
            'results_count' => 0,
        ]);

        // 1. Page renders Section 8 cleanly
        $res = $this->actingAs($admin)->get('/occ/analysis');
        $res->assertOk()
            ->assertSee('Customer Retention')
            ->assertSee('Abandoned Cart Funnel')
            ->assertSee('Refer &amp; Earn ROI', false)
            ->assertSee('Reviews &amp; WA Invites', false)
            ->assertSee('Gift Card Liability')
            ->assertSee('Missed Search Demand')
            ->assertSee('=linen jacket');

        // 2. Zero-result searches CSV export neutralizes formula injection
        $zsCsv = $this->actingAs($admin)
            ->get('/occ/analysis/export?section=zero_searches')
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString("'=linen jacket", $zsCsv);

        // 3. VIP customers CSV export neutralizes formula injection
        $vipCsv = $this->actingAs($admin)
            ->get('/occ/analysis/export?section=vip_customers')
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString("'=CMD(\"\"vip\"\")", $vipCsv);
    }

    public function test_analysis_shows_most_and_least_sold_color_and_size_for_selected_product(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $black = Color::create(['name' => 'Black', 'hex_code' => '#000000']);
        $blue = Color::create(['name' => 'Blue', 'hex_code' => '#0000FF']);
        $green = Color::create(['name' => 'Green', 'hex_code' => '#00FF00']);
        $sizeS = Size::create(['name' => 'S', 'code' => 'S']);
        $sizeM = Size::create(['name' => 'M', 'code' => 'M']);
        $sizeL = Size::create(['name' => 'L', 'code' => 'L']);

        $abc = Product::create(['name' => 'Product ABC', 'slug' => 'product-abc-'.uniqid(), 'is_active' => true]);
        $skuBM = Sku::create(['product_id' => $abc->id, 'code' => 'ABC-B-M', 'color_id' => $black->id, 'size_id' => $sizeM->id, 'price' => 500, 'stock' => 10]);
        $skuBL = Sku::create(['product_id' => $abc->id, 'code' => 'ABC-BL-L', 'color_id' => $blue->id, 'size_id' => $sizeL->id, 'price' => 500, 'stock' => 10]);
        Sku::create(['product_id' => $abc->id, 'code' => 'ABC-G-S', 'color_id' => $green->id, 'size_id' => $sizeS->id, 'price' => 500, 'stock' => 10]);

        $order = Order::create([
            'order_number' => 'ORD-ABC-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'online',
            'total_amount' => 3500,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $abc->id, 'sku_id' => $skuBM->id, 'product_name' => 'Product ABC', 'quantity' => 5, 'price' => 500, 'total' => 2500]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $abc->id, 'sku_id' => $skuBL->id, 'product_name' => 'Product ABC', 'quantity' => 2, 'price' => 500, 'total' => 1000]);

        $res = $this->actingAs($admin)->get("/occ/analysis?product_id={$abc->id}");
        $res->assertOk()
            ->assertViewHas('productVariantBreakdown', function ($breakdown) {
                return $breakdown['product_name'] === 'Product ABC'
                    && $breakdown['most_sold_color']->label === 'Black'
                    && (int) $breakdown['most_sold_color']->net_units === 5
                    && $breakdown['least_sold_color']->label === 'Green'
                    && (int) $breakdown['least_sold_color']->net_units === 0
                    && $breakdown['most_sold_size']->label === 'M'
                    && (int) $breakdown['most_sold_size']->net_units === 5
                    && $breakdown['least_sold_size']->label === 'S'
                    && (int) $breakdown['least_sold_size']->net_units === 0;
            });
    }
}
