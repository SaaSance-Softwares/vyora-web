<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\Sku;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartQuantityAndProductStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_quantity_tampering_zero_negative_and_excessive_are_rejected(): void
    {
        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-QTY-1', 'price' => 500, 'stock' => 20]);
        $cartToken = (string) Str::uuid();

        foreach ([0, -2, 999999] as $badQty) {
            $this->postJson('/api/cart/sync', [
                'cart_token' => $cartToken,
                'items' => [['skuId' => $sku->id, 'quantity' => $badQty, 'price' => 500]],
            ])->assertStatus(422);

            $this->postJson('/api/checkout', [
                'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
                'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
                'items' => [['sku_id' => $sku->id, 'quantity' => $badQty]],
                'payment_method' => 'cod',
            ])->assertStatus(422);
        }

        // Empty items array at checkout
        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [],
            'payment_method' => 'cod',
        ])->assertStatus(422);
    }

    public function test_min_and_max_order_quantity_are_enforced_including_duplicate_lines_and_price_tampering(): void
    {
        $product = Product::create(['name' => 'Bulk Mug', 'slug' => 'mug-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create([
            'product_id' => $product->id,
            'code' => 'SKU-MUG-1',
            'price' => 300,
            'stock' => 20,
            'min_order_quantity' => 2,
            'max_order_quantity' => 4,
        ]);
        $cartToken = (string) Str::uuid();

        // Below min_order_quantity
        $this->postJson('/api/cart/sync', [
            'cart_token' => $cartToken,
            'items' => [['skuId' => $sku->id, 'quantity' => 1, 'price' => 300]],
        ])->assertStatus(422);

        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
            'payment_method' => 'cod',
        ])->assertStatus(400)
          ->assertJsonFragment(['message' => 'Minimum order quantity for Bulk Mug is 2.']);

        // Above max_order_quantity
        $this->postJson('/api/cart/sync', [
            'cart_token' => $cartToken,
            'items' => [['skuId' => $sku->id, 'quantity' => 5, 'price' => 300]],
        ])->assertStatus(422);

        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 5]],
            'payment_method' => 'cod',
        ])->assertStatus(400)
          ->assertJsonFragment(['message' => 'Maximum order quantity for Bulk Mug is 4.']);

        // Split duplicate lines (3 + 3 = 6 > 4) cannot bypass max_order_quantity
        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [
                ['sku_id' => $sku->id, 'quantity' => 3],
                ['sku_id' => $sku->id, 'quantity' => 3],
            ],
            'payment_method' => 'cod',
        ])->assertStatus(400)
          ->assertJsonFragment(['message' => 'Maximum order quantity for Bulk Mug is 4.']);

        // Valid qty = 3 succeeds and ignores tampered cart price (uses authoritative 300)
        $this->postJson('/api/cart/sync', [
            'cart_token' => $cartToken,
            'items' => [['skuId' => $sku->id, 'quantity' => 3, 'price' => 1]],
        ])->assertOk();
        $this->assertEquals(300.0, (float) CartItem::first()->price);

        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 3]],
            'payment_method' => 'cod',
        ])->assertStatus(201);
    }

    public function test_inactive_product_cannot_be_synced_to_cart_or_checked_out(): void
    {
        $inactiveProduct = Product::create(['name' => 'Draft Tee', 'slug' => 'draft-'.uniqid(), 'is_active' => false]);
        $sku = Sku::create(['product_id' => $inactiveProduct->id, 'code' => 'SKU-DRAFT-1', 'price' => 500, 'stock' => 10]);

        $this->postJson('/api/cart/sync', [
            'cart_token' => (string) Str::uuid(),
            'items' => [['skuId' => $sku->id, 'quantity' => 1, 'price' => 500]],
        ])->assertStatus(422);

        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
            'payment_method' => 'cod',
        ])->assertStatus(400)
          ->assertJsonFragment(['message' => 'One or more selected products are currently unavailable.']);
    }
}
