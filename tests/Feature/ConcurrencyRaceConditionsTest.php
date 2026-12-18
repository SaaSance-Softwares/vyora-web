<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosLocation;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Services\GiftCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConcurrencyRaceConditionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_last_unit_stock_cannot_be_oversold(): void
    {
        Mail::fake();
        $product = Product::create(['name' => 'Limited Tee', 'slug' => 'limited-tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-LAST-1', 'price' => 500, 'stock' => 1]);

        $payload = [
            'customer' => ['name' => 'Buyer', 'email' => 'buyer@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '12 Main St', 'city' => 'NYC', 'state' => 'NY', 'zip' => '10001'],
            'payment_method' => 'cod',
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
        ];

        $this->postJson('/api/checkout', $payload)->assertStatus(201);
        $this->postJson('/api/checkout', $payload)->assertStatus(400);

        $this->assertSame(0, $sku->fresh()->stock);
    }

    public function test_gift_card_cannot_be_double_spent(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $buyer = User::factory()->create(['role' => 'user']);
        $service = app(GiftCardService::class);
        $card = $service->createDirectCard(amount: 500, createdBy: $admin->id, assignedTo: $buyer->id);

        $first = $service->validateAndRedeem($card->plain_code, 500, $buyer->id, 101);
        $second = $service->validateAndRedeem($card->plain_code, 500, $buyer->id, 102);

        $this->assertTrue($first['success']);
        $this->assertSame(500.0, (float) $first['amount_deducted']);
        $this->assertFalse($second['success']);
        $this->assertSame(0.0, (float) $second['amount_deducted']);
        $this->assertSame(0.0, (float) $card->fresh()->remaining_amount);
    }

    public function test_single_use_coupon_cannot_exceed_usage_limit(): void
    {
        Mail::fake();
        $product = Product::create(['name' => 'Coupon Tee', 'slug' => 'coupon-tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-CPN-1', 'price' => 1000, 'stock' => 10]);

        Coupon::create([
            'code' => 'ONCEONLY',
            'name' => 'Once Only',
            'type' => 'fixed',
            'discount_amount' => 200,
            'usage_limit' => 1,
            'times_used' => 0,
            'is_active' => true,
        ]);

        $payload = [
            'customer' => ['name' => 'Buyer 1', 'email' => 'b1@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '12 Main St', 'city' => 'NYC', 'state' => 'NY', 'zip' => '10001'],
            'payment_method' => 'cod',
            'coupon_code' => 'ONCEONLY',
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
        ];

        $r1 = $this->postJson('/api/checkout', $payload)->assertStatus(201);
        $o1 = Order::where('uuid', $r1->json('order_uuid'))->first();
        $this->assertSame(200.0, (float) $o1->coupon_discount_amount);

        $r2 = $this->postJson('/api/checkout', $payload)->assertStatus(201);
        $o2 = Order::where('uuid', $r2->json('order_uuid'))->first();
        $this->assertSame(0.0, (float) $o2->coupon_discount_amount);
    }

    public function test_duplicate_return_and_exchange_requests_are_blocked(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::create([
            'name' => 'Returnable Tee',
            'slug' => 'ret-tee-'.uniqid(),
            'is_active' => true,
            'is_returnable' => true,
            'is_exchangeable' => true,
        ]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-RET-1', 'price' => 500, 'stock' => 5]);

        $order = Order::create([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'ORD-RMA-1',
            'user_id' => $user->id,
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'Stripe',
            'total_amount' => 500,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        $this->actingAs($user)->postJson("/api/my-orders/{$order->uuid}/return", [
            'items' => [['id' => $item->id, 'quantity' => 1]],
            'reason' => 'Too small',
        ])->assertOk();

        $this->actingAs($user)->postJson("/api/my-orders/{$order->uuid}/return", [
            'items' => [['id' => $item->id, 'quantity' => 1]],
            'reason' => 'Duplicate',
        ])->assertStatus(422);

        $this->assertSame(1, ReturnRequest::where('order_id', $order->id)->where('type', 'return')->count());
    }

    public function test_pos_duplicate_uuid_sync_is_idempotent_and_clamps_stock(): void
    {
        $posUser = User::factory()->create(['role' => 'pos_cashier']);
        $location = PosLocation::create(['name' => 'Main Store', 'slug' => 'main-store', 'is_active' => true]);
        $product = Product::create(['name' => 'POS Tee', 'slug' => 'pos-tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-POS-1', 'price' => 500, 'stock' => 1]);

        $uuid = (string) Str::uuid();
        $payload = [
            'orders' => [[
                'uuid' => $uuid,
                'location_id' => $location->id,
                'total_amount' => 1000,
                'payment_method' => 'cash',
                'created_at' => now()->toIso8601String(),
                'items' => [[
                    'product_id' => $product->id,
                    'sku_id' => $sku->id,
                    'name' => 'POS Tee',
                    'qty' => 2, // Exceeds 1 in stock -> clamped to 0
                    'price' => 500,
                ]],
            ]],
        ];

        $res1 = $this->actingAs($posUser)->postJson('/pos/api/orders', $payload);
        $this->assertSame(200, $res1->status(), $res1->getContent());
        $res2 = $this->actingAs($posUser)->postJson('/pos/api/orders', $payload);
        $this->assertSame(200, $res2->status(), $res2->getContent());

        $this->assertSame(1, Order::where('uuid', $uuid)->count());
        $this->assertSame(0, $sku->fresh()->stock);
    }
}
