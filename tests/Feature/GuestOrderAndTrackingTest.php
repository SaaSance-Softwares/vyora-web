<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestOrderAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_lookup_masks_sensitive_pii_and_omits_internal_fields(): void
    {
        $address = Address::create([
            'name' => 'Guest Buyer',
            'email' => 'guest.buyer@example.com',
            'phone' => '9876543210',
            'address_line1' => '42 Secret Lane',
            'address_line2' => 'Apt 9B',
            'city' => 'Mumbai',
            'state' => 'MH',
            'zip_code' => '400001',
            'country' => 'India',
            'type' => 'shipping',
        ]);

        $guestOrder = Order::create([
            'user_id' => null,
            'shipping_address_id' => $address->id,
            'order_number' => 'ORD-GUEST-1',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 750,
        ]);

        $res = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.1'])
            ->getJson("/api/my-orders/{$guestOrder->uuid}");

        $res->assertOk();
        $json = $res->json();

        $this->assertSame('ORD-GUEST-1', $json['order_number']);
        $this->assertSame('g***@example.com', $json['shipping_address']['email']);
        $this->assertSame('******3210', $json['shipping_address']['phone']);
        $this->assertSame('***', $json['shipping_address']['address_line1']);
        $this->assertNull($json['shipping_address']['address_line2']);
        $this->assertSame('Mumbai', $json['shipping_address']['city']);
        $this->assertArrayNotHasKey('placed_from_ip', $json);
        $this->assertArrayNotHasKey('user_agent', $json);
        $this->assertStringNotContainsString('42 Secret Lane', $res->getContent());
        $this->assertStringNotContainsString('guest.buyer@example.com', $res->getContent());
        $this->assertStringNotContainsString('9876543210', $res->getContent());
    }

    public function test_authenticated_owner_sees_full_shipping_address(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $address = Address::create([
            'user_id' => $user->id,
            'name' => 'Owner Buyer',
            'email' => 'owner@example.com',
            'phone' => '9123456789',
            'address_line1' => '10 Owner Ave',
            'city' => 'Delhi',
            'state' => 'DL',
            'zip_code' => '110001',
            'country' => 'India',
            'type' => 'shipping',
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'shipping_address_id' => $address->id,
            'order_number' => 'ORD-OWN-1',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 900,
        ]);

        $res = $this->actingAs($user, 'sanctum')
            ->getJson("/api/my-orders/{$order->uuid}");

        $res->assertOk();
        $this->assertSame('owner@example.com', $res->json('shipping_address.email'));
        $this->assertSame('9123456789', $res->json('shipping_address.phone'));
        $this->assertSame('10 Owner Ave', $res->json('shipping_address.address_line1'));
    }

    public function test_guest_order_and_tracking_endpoints_enforce_rate_limits(): void
    {
        $guestOrder = Order::create([
            'user_id' => null,
            'order_number' => 'ORD-RL-1',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'total_amount' => 100,
        ]);

        // 20 requests allowed per minute on /api/my-orders/{uuid}, 21st returns 429
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.2'])
                ->getJson("/api/my-orders/{$guestOrder->uuid}")
                ->assertOk();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.2'])
            ->getJson("/api/my-orders/{$guestOrder->uuid}")
            ->assertStatus(429);

        // /api/tracking/* returns 200 and enforces public_api rate limit (60/min)
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.3'])
            ->postJson('/api/tracking/meta-event', [
                'event_name' => 'PageView',
                'event_id' => 'evt-1',
                'event_source_url' => 'https://example.com/',
            ])
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', 60);
    }
}
