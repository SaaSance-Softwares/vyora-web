<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DeliveryPincode;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\ThemeSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingPincodeCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_excluded_and_non_allowed_pincodes_cannot_bypass_checkout(): void
    {
        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-PIN-1', 'price' => 500, 'stock' => 10]);

        DeliveryPincode::create(['pincode' => '110001', 'type' => 'allowed']);
        DeliveryPincode::create(['pincode' => '400001', 'type' => 'excluded']);

        // 1. Check endpoint matches
        $this->postJson('/api/check-delivery', ['pincode' => '400001'])
            ->assertOk()->assertJson(['available' => false]);
        $this->postJson('/api/check-delivery', ['pincode' => '110001'])
            ->assertOk()->assertJson(['available' => true]);

        $basePayload = [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Mumbai', 'state' => 'MH', 'zip' => '400001'],
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
            'payment_method' => 'cod',
        ];

        // 2. Excluded pin rejected at checkout
        $this->postJson('/api/checkout', $basePayload)
            ->assertStatus(400)
            ->assertJsonFragment(['message' => 'Delivery is not available in your area.']);

        // 3. Non-allowed pin rejected at checkout
        $basePayload['address']['zip'] = '999999';
        $this->postJson('/api/checkout', $basePayload)
            ->assertStatus(400)
            ->assertJsonFragment(['message' => 'Delivery is not available in your area.']);

        // 4. Allowed pin succeeds
        $basePayload['address']['zip'] = '110001';
        $this->postJson('/api/checkout', $basePayload)->assertStatus(201);
        $this->assertSame(1, Order::count());
    }

    public function test_free_shipping_threshold_evaluates_against_post_discount_subtotal(): void
    {
        ThemeSetting::create(['group' => 'tax_shipping', 'key' => 'is_tax_enabled', 'value' => '0']);
        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'shipping_rules',
            'value' => json_encode([
                'cod' => ['enabled' => '1', 'type' => 'conditional', 'threshold' => 1000, 'fee' => 100],
                'prepaid' => ['type' => 'conditional', 'threshold' => 1000, 'fee' => 100],
            ]),
        ]);

        Coupon::create([
            'code' => 'SAVE200',
            'name' => 'Save 200',
            'type' => 'fixed',
            'discount_amount' => 200,
            'is_active' => true,
        ]);

        $product = Product::create(['name' => 'Jacket', 'slug' => 'jacket-'.uniqid(), 'is_active' => true]);
        $sku1100 = Sku::create(['product_id' => $product->id, 'code' => 'SKU-1100', 'price' => 1100, 'stock' => 10]);
        $sku1300 = Sku::create(['product_id' => $product->id, 'code' => 'SKU-1300', 'price' => 1300, 'stock' => 10]);

        // 1100 - 200 = 900 (< 1000 threshold) => shipping 100, total 1000
        $res1 = $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku1100->id, 'quantity' => 1]],
            'payment_method' => 'cod',
            'coupon_code' => 'SAVE200',
        ]);
        $res1->assertStatus(201);
        $order1 = Order::latest('id')->firstOrFail();
        $this->assertEquals(100.0, (float) $order1->shipping_amount);
        $this->assertEquals(1000.0, (float) $order1->total_amount);

        // 1300 - 200 = 1100 (>= 1000 threshold) => shipping 0, total 1100
        $res2 = $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main', 'city' => 'Delhi', 'state' => 'DL', 'zip' => '110001'],
            'items' => [['sku_id' => $sku1300->id, 'quantity' => 1]],
            'payment_method' => 'cod',
            'coupon_code' => 'SAVE200',
        ]);
        $res2->assertStatus(201);
        $order2 = Order::latest('id')->firstOrFail();
        $this->assertEquals(0.0, (float) $order2->shipping_amount);
        $this->assertEquals(1100.0, (float) $order2->total_amount);
    }

    public function test_currency_rounding_matches_gateway_minor_units_and_paypal_decimals(): void
    {
        $this->assertSame(10000, ThemeSetting::toMinorUnits(99.995, 'USD'));
        $this->assertSame(1500, ThemeSetting::toMinorUnits(1500, 'JPY'));
        $this->assertSame('100.00', ThemeSetting::formatGatewayDecimal(99.995, 'USD'));
        $this->assertSame('1500', ThemeSetting::formatGatewayDecimal(1500, 'JPY'));

        ThemeSetting::create(['group' => 'general', 'key' => 'default_currency', 'value' => 'JPY']);
        ThemeSetting::create(['group' => 'integration.paypal', 'key' => 'enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.paypal', 'key' => 'client_id', 'value' => 'pp-client']);
        ThemeSetting::create(['group' => 'integration.paypal', 'key' => 'client_secret', 'value' => 'pp-secret']);
        ThemeSetting::create(['group' => 'integration.paypal', 'key' => 'mode', 'value' => 'sandbox']);

        $order = Order::create([
            'order_number' => 'ORD-JPY-1',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'PAYPAL',
            'total_amount' => 1500,
        ]);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'pp-tok'], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL-ORD-1',
                'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORD-1']],
            ], 201),
        ]);

        $res = $this->postJson('/api/payments/paypal/initiate', [
            'order_uuid' => $order->uuid,
        ]);
        $res->assertOk();

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/v2/checkout/orders')) {
                return false;
            }
            $amount = $request['purchase_units'][0]['amount'] ?? [];
            return ($amount['currency_code'] ?? '') === 'JPY' && ($amount['value'] ?? '') === '1500';
        });
    }
}
