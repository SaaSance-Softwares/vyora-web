<?php

namespace Tests\Feature;

use App\Mail\DynamicOrderStatusEmail;
use App\Models\Address;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SearchQuery;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoredXssAndSanitizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dynamic_order_status_email_escapes_customer_xss_payloads(): void
    {
        $user = User::factory()->create([
            'name' => 'Alex <script>alert(1)</script><img src=x onerror=alert(2)>',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-XSS-1',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);

        $template = new EmailTemplate([
            'name' => 'Order Confirmed',
            'subject' => 'Order {order_number} for {customer_name}',
            'body' => '<p>Hello {customer_name}, order {order_number} is confirmed.</p>',
        ]);

        $mailable = new DynamicOrderStatusEmail($order, $template);

        $this->assertStringNotContainsString('<script>', $mailable->parsedBody);
        $this->assertStringNotContainsString('<img src=x', $mailable->parsedBody);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $mailable->parsedBody);
    }

    public function test_product_review_strips_html_and_xss_payloads(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-REV-1', 'price' => 500, 'stock' => 5]);

        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-REV-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Tee',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 5,
            'comment' => '<script>alert(1)</script>Great quality!<img src=x onerror=alert(1)>',
            'order_id' => $order->id,
        ]);

        $res->assertStatus(200);
        $review = Review::firstOrFail();
        $this->assertStringNotContainsString('<script>', $review->comment);
        $this->assertStringNotContainsString('<img', $review->comment);
        $this->assertStringContainsString('Great quality!', $review->comment);
    }

    public function test_search_queries_and_admin_order_views_escape_xss_payloads(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        // 1. Search API strips tags when storing SearchQuery
        $this->getJson('/api/search?q=' . urlencode('<script>alert(1)</script>hoodie'))->assertOk();
        $sq = SearchQuery::first();
        if ($sq) {
            $this->assertStringNotContainsString('<script>', $sq->query);
        }

        // Even if a raw XSS payload exists in SearchQuery, admin Blade escapes it
        SearchQuery::create([
            'query' => '<img src=x onerror=alert(9)>',
            'normalized_query' => 'img',
            'count' => 1,
            'results_count' => 0,
        ]);
        $sqView = $this->actingAs($admin)->get('/occ/online-store/marketing/search-queries');
        $sqView->assertOk();
        $this->assertStringNotContainsString('<img src=x onerror=alert(9)>', $sqView->getContent());
        $this->assertStringContainsString('&lt;img src=x onerror=alert(9)&gt;', $sqView->getContent());

        // 2. Admin order details view escapes XSS in address & notes
        $address = Address::create([
            'name' => '<script>alert("xss")</script>',
            'email' => 'xss@example.com',
            'phone' => '9876543210',
            'address_line1' => '<img src=x onerror=alert(1)>',
            'city' => 'Delhi',
            'state' => 'DL',
            'zip_code' => '110001',
            'country' => 'IN',
            'type' => 'shipping',
        ]);
        $order = Order::create([
            'order_number' => 'ORD-XSS-VIEW',
            'shipping_address_id' => $address->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);

        $orderView = $this->actingAs($admin)->get("/occ/orders/{$order->id}");
        $orderView->assertOk();
        $content = $orderView->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $content);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $content);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $content);
    }
}
