<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Services\OrderPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutPaymentEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithSku(float $price = 500, int $stock = 5): Sku
    {
        $product = Product::create([
            'name' => 'Edge Test Tee',
            'slug' => 'edge-test-tee-'.uniqid(),
            'is_active' => true,
        ]);

        return Sku::create([
            'product_id' => $product->id,
            'code' => 'SKU-EDGE-'.uniqid(),
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    public function test_zero_decimal_and_decimal_currency_minor_units(): void
    {
        $this->assertSame(1500, ThemeSetting::toMinorUnits(1500, 'JPY'));
        $this->assertSame(1999, ThemeSetting::toMinorUnits(19.99, 'USD'));
        $this->assertSame(50000, ThemeSetting::toMinorUnits(500, 'INR'));
    }

    public function test_max_order_amount_boundary_and_stock_rollback(): void
    {
        Mail::fake();
        $sku = $this->createProductWithSku(price: 500, stock: 5);

        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'max_order_amount',
            'value' => '1000',
        ]);
        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'is_tax_enabled',
            'value' => '0',
        ]);
        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'shipping_rules',
            'value' => json_encode(['prepaid' => ['type' => 'free'], 'cod' => ['enabled' => '1', 'type' => 'free']]),
        ]);

        $payload = [
            'customer' => ['name' => 'Alex', 'email' => 'alex@example.com', 'phone' => '9876543210'],
            'address' => ['line1' => '123 Main St', 'city' => 'NYC', 'state' => 'NY', 'zip' => '10001'],
            'payment_method' => 'cod',
            'items' => [['sku_id' => $sku->id, 'quantity' => 3]], // 1500 > 1000
        ];

        // Over max_order_amount -> rejected & stock untouched
        $this->postJson('/api/checkout', $payload)->assertStatus(400);
        $this->assertSame(5, $sku->fresh()->stock);

        // Exact boundary (2 * 500 = 1000 <= 1000) -> allowed
        $payload['items'][0]['quantity'] = 2;
        $this->postJson('/api/checkout', $payload)->assertStatus(201);
        $this->assertSame(3, $sku->fresh()->stock);
    }

    public function test_cod_disabled_blocks_cod_checkout_and_preserves_stock(): void
    {
        $sku = $this->createProductWithSku(price: 300, stock: 4);

        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'shipping_rules',
            'value' => json_encode(['prepaid' => ['type' => 'free'], 'cod' => ['enabled' => '0', 'type' => 'free']]),
        ]);

        $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Sam', 'email' => 'sam@example.com', 'phone' => '9876543211'],
            'address' => ['line1' => '45 Oak Ave', 'city' => 'LA', 'state' => 'CA', 'zip' => '90001'],
            'payment_method' => 'cod',
            'items' => [['sku_id' => $sku->id, 'quantity' => 2]],
        ])->assertStatus(400);

        $this->assertSame(4, $sku->fresh()->stock);
    }

    public function test_failed_payment_restores_sku_stock_idempotently(): void
    {
        $sku = $this->createProductWithSku(price: 400, stock: 5);

        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'is_tax_enabled',
            'value' => '0',
        ]);
        ThemeSetting::create([
            'group' => 'tax_shipping',
            'key' => 'shipping_rules',
            'value' => json_encode(['prepaid' => ['type' => 'free'], 'cod' => ['enabled' => '1', 'type' => 'free']]),
        ]);

        $res = $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Priya', 'email' => 'priya@example.com', 'phone' => '9876543212'],
            'address' => ['line1' => '12 Park Rd', 'city' => 'Pune', 'state' => 'MH', 'zip' => '411001'],
            'payment_method' => 'prepaid',
            'items' => [['sku_id' => $sku->id, 'quantity' => 2]],
        ])->assertStatus(201);

        $this->assertSame(3, $sku->fresh()->stock);
        $orderUuid = $res->json('order_uuid');

        // Fail payment twice -> stock restored exactly once back to 5
        $this->postJson('/api/payment/failed', ['order_uuid' => $orderUuid])->assertOk();
        $this->postJson('/api/payment/failed', ['order_uuid' => $orderUuid])->assertOk();

        $this->assertSame(5, $sku->fresh()->stock);
        $order = Order::where('uuid', $orderUuid)->first();
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame('cancelled', $order->status);
    }

    public function test_mark_order_paid_is_idempotent_for_duplicate_webhooks(): void
    {
        Mail::fake();
        $sku = $this->createProductWithSku(price: 600, stock: 5);

        $res = $this->postJson('/api/checkout', [
            'customer' => ['name' => 'Leo', 'email' => 'leo@example.com', 'phone' => '9876543213'],
            'address' => ['line1' => '99 Elm St', 'city' => 'Austin', 'state' => 'TX', 'zip' => '73301'],
            'payment_method' => 'prepaid',
            'items' => [['sku_id' => $sku->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order = Order::where('uuid', $res->json('order_uuid'))->firstOrFail();
        $service = app(OrderPaymentService::class);

        $this->assertTrue($service->markOrderPaid($order, 'Stripe', 'pi_test_123'));
        $this->assertFalse($service->markOrderPaid($order->fresh(), 'Stripe', 'pi_test_123'));

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('Stripe', $order->fresh()->payment_method);
    }
}
