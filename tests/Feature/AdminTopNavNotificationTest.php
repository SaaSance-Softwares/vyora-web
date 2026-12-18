<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosLocation;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTopNavNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_checkout_pos_order_return_cancel_and_abandoned_cart_create_admin_notifications(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Alex']);
        $cashier = User::factory()->create(['role' => 'pos_cashier']);

        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-NOTIF-1', 'price' => 500, 'stock' => 20]);
        $location = PosLocation::create(['name' => 'Main', 'slug' => 'main', 'is_active' => true]);

        // 1. Online Checkout -> new_order
        $this->actingAs($customer, 'sanctum')->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => $customer->email, 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
            'payment_method' => 'cod',
        ])->assertStatus(201);

        // 2. POS Order -> new_order (duplicate UUID must not duplicate notification)
        $posUuid = (string) Str::uuid();
        $posPayload = [
            'orders' => [[
                'uuid' => $posUuid,
                'location_id' => $location->id,
                'total_amount' => 500,
                'payment_method' => 'cash',
                'created_at' => now()->toIso8601String(),
                'items' => [[
                    'product_id' => $product->id,
                    'sku_id' => $sku->id,
                    'name' => 'Tee',
                    'qty' => 1,
                    'price' => 500,
                ]],
            ]],
        ];
        $this->actingAs($cashier)->postJson('/pos/api/orders', $posPayload)->assertOk();
        $this->actingAs($cashier)->postJson('/pos/api/orders', $posPayload)->assertOk();

        // 3. Return Request -> return_request
        $deliveredOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-RET-NOTIF',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);
        $deliveredItem = OrderItem::create([
            'order_id' => $deliveredOrder->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Tee',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);
        $this->actingAs($customer, 'sanctum')->postJson("/api/my-orders/{$deliveredOrder->uuid}/return", [
            'reason' => 'Too small',
            'items' => [['id' => $deliveredItem->id, 'quantity' => 1]],
        ])->assertOk();

        // 4. Order Cancel -> order_cancelled
        $pendingOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-CAN-NOTIF',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);
        $this->actingAs($customer, 'sanctum')->postJson("/api/my-orders/{$pendingOrder->uuid}/cancel")->assertOk();

        // 5. Abandoned Cart (idle > 2h) -> surfaced automatically by /occ/notifications
        $cart = Cart::create([
            'cart_token' => (string) Str::uuid(),
            'user_id' => $customer->id,
            'status' => 'active',
        ]);
        CartItem::create([
            'cart_id' => $cart->id,
            'sku_id' => $sku->id,
            'quantity' => 1,
            'price' => 500,
        ]);
        Cart::where('id', $cart->id)->update(['updated_at' => now()->subHours(3)]);

        $feed = $this->actingAs($admin)->getJson('/occ/notifications');
        $feed->assertOk();
        $this->assertSame(5, $feed->json('unread_count'));

        $types = collect($feed->json('items'))->pluck('type')->all();
        $this->assertContains('new_order', $types);
        $this->assertContains('return_request', $types);
        $this->assertContains('order_cancelled', $types);
        $this->assertContains('abandoned_cart', $types);

        // 6. Mark single as read -> unread_count drops to 4
        $firstId = $feed->json('items.0.id');
        $this->actingAs($admin)
            ->postJson("/occ/notifications/{$firstId}/read")
            ->assertOk()
            ->assertJson(['unread_count' => 4]);

        // 7. Mark all as read -> unread_count drops to 0
        $this->actingAs($admin)
            ->postJson('/occ/notifications/read-all')
            ->assertOk()
            ->assertJson(['unread_count' => 0]);
        $this->assertSame(0, AdminNotification::where('is_read', false)->count());
    }

    public function test_non_admin_cannot_access_admin_notifications(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'has_consented_to_terms' => true]);
        $this->actingAs($customer)->get('/occ/notifications')->assertRedirect(route('admin.login'));

        $cashier = User::factory()->create(['role' => 'pos_cashier', 'has_consented_to_terms' => true]);
        $this->actingAs($cashier)->get('/occ/notifications')->assertRedirect(route('admin.login'));
    }

    public function test_notification_edge_cases_xss_truncation_unsafe_url_empty_cart_and_missing_table(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        // 1. XSS stripping + truncation + unsafe javascript: URL filtering
        $longTitle = '<script>alert(1)</script>' . str_repeat('A', 300);
        $longMsg = '<img src=x onerror=alert(1)>' . str_repeat('B', 600);
        $n = AdminNotification::notify('new_order', $longTitle, $longMsg, 'javascript:alert(1)');

        $this->assertNotNull($n);
        $this->assertStringNotContainsString('<script>', $n->title);
        $this->assertStringNotContainsString('<img', $n->message);
        $this->assertLessThanOrEqual(250, mb_strlen($n->title));
        $this->assertLessThanOrEqual(500, mb_strlen($n->message));

        // 2. Empty cart idle > 2h must NOT create an abandoned_cart notification
        $emptyCart = Cart::create([
            'cart_token' => (string) Str::uuid(),
            'guest_email' => 'empty@example.com',
            'status' => 'active',
        ]);
        Cart::where('id', $emptyCart->id)->update(['updated_at' => now()->subHours(3)]);

        $feed = $this->actingAs($admin)->getJson('/occ/notifications');
        $feed->assertOk();
        $this->assertNull($feed->json('items.0.url'));
        $this->assertSame(0, AdminNotification::where('type', 'abandoned_cart')->count());

        // 3. Missing table fallback returns 200 empty feed without 500 error
        \Illuminate\Support\Facades\Schema::dropIfExists('admin_notifications');
        $this->actingAs($admin)
            ->getJson('/occ/notifications')
            ->assertOk()
            ->assertExactJson(['unread_count' => 0, 'items' => []]);
        $this->actingAs($admin)
            ->postJson('/occ/notifications/read-all')
            ->assertOk()
            ->assertExactJson(['success' => true, 'unread_count' => 0]);
    }
}
