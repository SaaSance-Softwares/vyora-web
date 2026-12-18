<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosLocation;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_split_payment_must_equal_total_amount(): void
    {
        $cashier = User::factory()->create(['role' => 'pos_cashier']);
        $location = PosLocation::create(['name' => 'Main', 'slug' => 'main', 'is_active' => true]);
        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-POS-SPL', 'price' => 500, 'stock' => 10]);

        $uuid = (string) Str::uuid();
        $badPayload = [
            'orders' => [[
                'uuid' => $uuid,
                'location_id' => $location->id,
                'total_amount' => 1000,
                'payment_method' => 'split',
                'amount_cash' => 400,
                'amount_upi' => 500, // 900 != 1000
                'created_at' => now()->toIso8601String(),
                'items' => [[
                    'product_id' => $product->id,
                    'sku_id' => $sku->id,
                    'name' => 'Tee',
                    'qty' => 2,
                    'price' => 500,
                ]],
            ]],
        ];

        $this->actingAs($cashier)->postJson('/pos/api/orders', $badPayload)->assertStatus(422);
        $this->assertSame(0, Order::where('uuid', $uuid)->count());

        $badPayload['orders'][0]['amount_upi'] = 600; // 400 + 600 == 1000
        $this->actingAs($cashier)->postJson('/pos/api/orders', $badPayload)->assertOk();
        $this->assertSame(1, Order::where('uuid', $uuid)->count());
    }

    public function test_pos_partial_refund_cannot_exceed_remaining_returnable_quantity(): void
    {
        $cashier = User::factory()->create(['role' => 'pos_cashier']);
        $location = PosLocation::create(['name' => 'Main', 'slug' => 'main', 'is_active' => true]);
        $product = Product::create(['name' => 'Cap', 'slug' => 'cap-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-POS-REF', 'price' => 500, 'stock' => 5]);

        $order = Order::create([
            'order_number' => 'POS-PART-1',
            'pos_location_id' => $location->id,
            'source' => 'pos',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 1000,
            'amount_paid' => 1000,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Cap',
            'quantity' => 2,
            'price' => 500,
            'total' => 1000,
        ]);

        // 1. Return 1 of 2 -> OK
        $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 1]],
            'payment_method' => 'cash',
        ])->assertOk();
        $this->assertSame(1, (int) $item->fresh()->returned_quantity);
        $this->assertEquals(500.0, (float) $order->fresh()->amount_refunded);

        // 2. Attempt to return 2 (only 1 remains) -> 422
        $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 2]],
            'payment_method' => 'cash',
        ])->assertStatus(422);
        $this->assertSame(1, (int) $item->fresh()->returned_quantity);
        $this->assertEquals(500.0, (float) $order->fresh()->amount_refunded);

        // 3. Return final 1 -> OK
        $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 1]],
            'payment_method' => 'cash',
        ])->assertOk();
        $this->assertSame(2, (int) $item->fresh()->returned_quantity);

        // 4. Repeat after full return -> 422
        $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 1]],
            'payment_method' => 'cash',
        ])->assertStatus(422);
    }

    public function test_pos_exchange_rolls_back_restock_on_failure_and_updates_atomically_on_success(): void
    {
        $cashier = User::factory()->create(['role' => 'pos_cashier']);
        $location = PosLocation::create(['name' => 'Main', 'slug' => 'main', 'is_active' => true]);
        $product = Product::create(['name' => 'Hoodie', 'slug' => 'hoodie-'.uniqid(), 'is_active' => true]);
        $skuReturn = Sku::create(['product_id' => $product->id, 'code' => 'SKU-RET', 'price' => 500, 'stock' => 5]);
        $skuExchange = Sku::create(['product_id' => $product->id, 'code' => 'SKU-EXC', 'price' => 800, 'stock' => 3]);

        $order = Order::create([
            'order_number' => 'POS-EXC-1',
            'pos_location_id' => $location->id,
            'source' => 'pos',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 500,
            'amount_paid' => 500,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $skuReturn->id,
            'product_name' => 'Hoodie',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        // 1. Failing exchange (split mismatch: diff is 300, cash+upi is 100) must roll back restock of skuReturn!
        $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 1]],
            'exchange_items' => [['sku_id' => $skuExchange->id, 'qty' => 1, 'price' => 800]],
            'payment_method' => 'split',
            'amount_cash' => 50,
            'amount_upi' => 50,
        ])->assertStatus(422);

        $this->assertSame(0, (int) $item->fresh()->returned_quantity);
        $this->assertSame(5, (int) $skuReturn->fresh()->stock);
        $this->assertSame(3, (int) $skuExchange->fresh()->stock);
        $this->assertSame(1, Order::count());

        // 2. Valid exchange (diff 300 = cash 100 + upi 200) -> commits restock + decrement + new EXC order
        $res = $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [['id' => $item->id, 'return_qty' => 1]],
            'exchange_items' => [['sku_id' => $skuExchange->id, 'qty' => 1, 'price' => 800]],
            'payment_method' => 'split',
            'amount_cash' => 100,
            'amount_upi' => 200,
        ]);
        $this->assertSame(200, $res->status(), $res->getContent());
        $res->assertJson(['success' => true, 'credit_applied' => 500, 'new_order_total' => 800]);

        $this->assertSame(1, (int) $item->fresh()->returned_quantity);
        $this->assertSame(6, (int) $skuReturn->fresh()->stock);
        $this->assertSame(2, (int) $skuExchange->fresh()->stock);
        $this->assertSame(2, Order::count());
    }
}
