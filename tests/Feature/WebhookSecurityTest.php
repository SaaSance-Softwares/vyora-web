<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ThemeSetting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebhookSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_statuses');
        Schema::dropIfExists('theme_settings');

        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('theme_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('order_number')->unique();
            $table->string('status')->default('pending');
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('shiprocket_order_id')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('courier_partner')->nullable();
            $table->string('tracking_url')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    private function createOrder(string $orderNumber = 'ORD-1001'): Order
    {
        return Order::create([
            'uuid' => (string) Str::uuid(),
            'order_number' => $orderNumber,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'Stripe',
            'total_amount' => 100,
        ]);
    }

    public function test_qikink_webhook_rejects_invalid_token_and_blocks_invalid_status(): void
    {
        $order = $this->createOrder('ORD-QK1');
        ThemeSetting::create([
            'group' => 'integration.qikink',
            'key' => 'qikink_webhook_token',
            'value' => Crypt::encryptString('secret-qk-token'),
        ]);

        // Reject missing/invalid token
        $this->postJson('/api/webhooks/qikink', [
            'order_number' => 'ORD-QK1',
            'status' => 'delivered',
        ])->assertStatus(401);

        $this->assertEquals('processing', $order->fresh()->status);

        // Ignore invalid status even with valid token
        $this->withHeader('x-qikink-token', 'secret-qk-token')
            ->postJson('/api/webhooks/qikink', [
                'order_number' => 'ORD-QK1',
                'status' => 'hacked_status',
            ])->assertOk();

        $this->assertEquals('processing', $order->fresh()->status);

        // Accept valid status with valid token
        $this->withHeader('x-qikink-token', 'secret-qk-token')
            ->postJson('/api/webhooks/qikink', [
                'order_number' => 'ORD-QK1',
                'status' => 'shipped',
            ])->assertOk();

        $this->assertEquals('shipped', $order->fresh()->status);
    }

    public function test_shiprocket_webhook_verifies_api_key_and_handles_malformed_channel_id(): void
    {
        $order = $this->createOrder('ORD-SR1');
        ThemeSetting::create([
            'group' => 'integration.shiprocket',
            'key' => 'shiprocket_webhook_token',
            'value' => Crypt::encryptString('secret-sr-token'),
        ]);

        // Reject invalid x-api-key
        $this->withHeader('x-api-key', 'wrong-token')
            ->postJson('/api/webhooks/shipping-partner', [
                'channel_order_id' => 'ORD-SR1-99',
                'current_status' => 'DELIVERED',
            ])->assertStatus(401);

        // Handle malformed channel_order_id without crashing
        $this->withHeader('x-api-key', 'secret-sr-token')
            ->postJson('/api/webhooks/shipping-partner', [
                'channel_order_id' => 'MALFORMED',
                'current_status' => 'DELIVERED',
            ])->assertOk();

        // Accept valid x-api-key and channel_order_id
        $this->withHeader('x-api-key', 'secret-sr-token')
            ->postJson('/api/webhooks/shipping-partner', [
                'channel_order_id' => 'ORD-SR1-99',
                'current_status' => 'DELIVERED',
            ])->assertOk();

        $this->assertEquals('delivered', $order->fresh()->status);
    }
}
