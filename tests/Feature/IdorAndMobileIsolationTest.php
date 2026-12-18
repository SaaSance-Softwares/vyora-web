<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdorAndMobileIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_read_cancel_return_or_exchange_another_customers_order_or_rma(): void
    {
        $customerA = User::factory()->create(['role' => 'user']);
        $customerB = User::factory()->create(['role' => 'user']);

        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-IDOR-1', 'price' => 500, 'stock' => 10]);

        $orderB = Order::create([
            'user_id' => $customerB->id,
            'order_number' => 'ORD-B-1',
            'status' => 'pending',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);
        $orderItemB = OrderItem::create([
            'order_id' => $orderB->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Tee',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        $rmaB = ReturnRequest::create([
            'uuid' => (string) Str::uuid(),
            'order_id' => $orderB->id,
            'user_id' => $customerB->id,
            'type' => 'return',
            'status' => 'pending',
            'reason' => 'Size issue',
        ]);

        // Read order B as customer A -> 403
        $this->actingAs($customerA, 'sanctum')
            ->getJson("/api/my-orders/{$orderB->uuid}")
            ->assertStatus(403);

        // Cancel order B as customer A -> 404
        $this->actingAs($customerA, 'sanctum')
            ->postJson("/api/my-orders/{$orderB->uuid}/cancel")
            ->assertStatus(404);
        $this->assertSame('pending', $orderB->fresh()->status);

        // Return / Exchange order B as customer A -> 404
        $this->actingAs($customerA, 'sanctum')
            ->postJson("/api/my-orders/{$orderB->uuid}/return", [
                'reason' => 'Attempt',
                'items' => [['order_item_id' => $orderItemB->id, 'quantity' => 1]],
            ])
            ->assertStatus(404);

        $this->actingAs($customerA, 'sanctum')
            ->postJson("/api/my-orders/{$orderB->uuid}/exchange", [
                'reason' => 'Attempt',
                'items' => [['order_item_id' => $orderItemB->id, 'quantity' => 1]],
            ])
            ->assertStatus(404);

        // Cancel RMA B as customer A -> 404
        $this->actingAs($customerA, 'sanctum')
            ->deleteJson("/api/return-requests/{$rmaB->id}")
            ->assertStatus(404);
        $this->assertNotNull($rmaB->fresh());
    }

    public function test_customer_cannot_modify_or_delete_another_customers_address_or_gift_card(): void
    {
        $customerA = User::factory()->create(['role' => 'user']);
        $customerB = User::factory()->create(['role' => 'user']);

        $addressB = Address::create([
            'user_id' => $customerB->id,
            'name' => 'Customer B',
            'email' => $customerB->email,
            'phone' => '9876543210',
            'address_line1' => '123 B St',
            'city' => 'Mumbai',
            'state' => 'MH',
            'zip_code' => '400001',
            'country' => 'IN',
            'type' => 'shipping',
        ]);

        $this->actingAs($customerA, 'sanctum')
            ->putJson("/api/account/addresses/{$addressB->id}", [
                'name' => 'Hacked',
                'phone' => '9999999999',
                'line1' => '999 Evil St',
                'city' => 'Delhi',
                'state' => 'DL',
                'pincode' => '110001',
            ])
            ->assertStatus(403);

        $this->actingAs($customerA, 'sanctum')
            ->putJson("/api/account/addresses/{$addressB->id}/default")
            ->assertStatus(403);

        $this->actingAs($customerA, 'sanctum')
            ->deleteJson("/api/account/addresses/{$addressB->id}")
            ->assertStatus(403);
        $this->assertNotNull($addressB->fresh());

        $giftCardB = GiftCard::create([
            'card_number' => 'GC-0001-0001',
            'code' => hash('sha256', 'GC-B-SECRET'),
            'amount' => 1000,
            'remaining_amount' => 1000,
            'status' => 'active',
            'purchased_by' => $customerB->id,
            'assigned_to' => $customerB->id,
            'share_token' => 'share-token-b-123',
        ]);

        $this->actingAs($customerA, 'sanctum')
            ->postJson('/api/gift-cards/assign', [
                'gift_card_id' => $giftCardB->id,
                'recipient_id' => $customerA->id,
            ])
            ->assertStatus(403);

        $this->actingAs($customerA, 'sanctum')
            ->postJson('/api/gift-cards/share-email', [
                'token' => $giftCardB->share_token,
                'email' => 'attacker@example.com',
            ])
            ->assertStatus(403);
    }

    public function test_regular_customer_cannot_access_mobile_admin_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'administrator']);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-MOB-1',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);

        // Customer blocked with 403 across all protected /api/mobile/* routes
        $this->actingAs($customer, 'sanctum')->getJson('/api/mobile/dashboard')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson('/api/mobile/orders')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson("/api/mobile/orders/{$order->id}")->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson('/api/mobile/whatsapp/conversations')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson('/api/mobile/whatsapp/unread-count')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson('/api/mobile/whatsapp/customers')->assertStatus(403);

        // Administrator allowed
        $this->actingAs($admin, 'sanctum')->getJson('/api/mobile/dashboard')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/mobile/orders')->assertOk();
    }
}
