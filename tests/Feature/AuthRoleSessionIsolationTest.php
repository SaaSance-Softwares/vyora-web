<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosLocation;
use App\Models\Product;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRoleSessionIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_pos_cashier_cannot_access_occ_and_are_logged_out(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'has_consented_to_terms' => true]);
        $resCustomer = $this->actingAs($customer)->get('/occ');
        $resCustomer->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $cashier = User::factory()->create(['role' => 'pos_cashier', 'has_consented_to_terms' => true]);
        $resCashier = $this->actingAs($cashier)->get('/occ');
        $resCashier->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_customer_cannot_access_pos_and_is_logged_out(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'has_consented_to_terms' => true]);
        $res = $this->actingAs($customer)->get('/pos');
        $res->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_pos_cashier_refund_ignores_custom_price_override(): void
    {
        $cashier = User::factory()->create(['role' => 'pos_cashier']);
        $location = PosLocation::create(['name' => 'Main Store', 'slug' => 'main-store', 'is_active' => true]);
        $product = Product::create(['name' => 'Hoodie', 'slug' => 'hoodie-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-HOODIE-1', 'price' => 500, 'stock' => 5]);

        $order = Order::create([
            'order_number' => 'POS-REF-1',
            'pos_location_id' => $location->id,
            'customer_name' => 'Walk-in',
            'source' => 'pos',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 500,
            'amount_paid' => 500,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Hoodie',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        $res = $this->actingAs($cashier)->postJson("/pos/api/orders/{$order->id}/refund", [
            'location_id' => $location->id,
            'items' => [[
                'id' => $orderItem->id,
                'return_qty' => 1,
                'custom_price' => 9999,
            ]],
            'payment_method' => 'cash',
        ]);

        $res->assertOk();
        $this->assertEquals(500.0, (float) $order->fresh()->amount_refunded);
    }

    public function test_three_wrong_otp_attempts_invalidate_register_login_and_delete_otps(): void
    {
        // 1. Register OTP
        $regKey = 'register_otp_9876543210';
        Cache::put($regKey, [
            'otp' => '123456',
            'attempts' => 0,
            'data' => [
                'name' => 'Test User',
                'email' => 'reg@example.com',
                'phone' => '9876543210',
                'password' => 'Secret123!',
                'has_consented_to_terms' => true,
            ],
        ], now()->addMinutes(10));

        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
                ->postJson('/api/register/verify-otp', ['phone' => '9876543210', 'otp' => '000000'])
                ->assertStatus(422);
        }
        $this->assertNull(Cache::get($regKey));
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->postJson('/api/register/verify-otp', ['phone' => '9876543210', 'otp' => '123456'])
            ->assertStatus(422);

        // 2. Login OTP
        $user = User::factory()->create(['role' => 'user', 'phone' => '9876543211']);
        $loginKey = 'login_otp_9876543211';
        Cache::put($loginKey, ['otp' => '654321', 'user_id' => $user->id, 'attempts' => 0], now()->addMinutes(10));

        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
                ->postJson('/api/login/verify-otp', ['phone' => '9876543211', 'otp' => '000000'])
                ->assertStatus(422);
        }
        $this->assertNull(Cache::get($loginKey));
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson('/api/login/verify-otp', ['phone' => '9876543211', 'otp' => '654321'])
            ->assertStatus(422);

        // 3. Delete-account OTP
        $delKey = 'delete_otp_' . $user->id;
        $delAttemptsKey = 'delete_otp_attempts_' . $user->id;
        Cache::put($delKey, '112233', now()->addMinutes(10));
        Cache::forget($delAttemptsKey);

        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])
                ->actingAs($user, 'sanctum')
                ->deleteJson('/api/user/delete-account', ['otp' => '000000'])
                ->assertStatus(422);
        }
        $this->assertNull(Cache::get($delKey));
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])
            ->actingAs($user, 'sanctum')
            ->deleteJson('/api/user/delete-account', ['otp' => '112233'])
            ->assertStatus(422);
        $this->assertNotNull($user->fresh());
    }

    public function test_expired_password_reset_tokens_are_rejected_for_customer_and_admin(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'email' => 'cust-reset@example.com']);
        $admin = User::factory()->create(['role' => 'administrator', 'email' => 'admin-reset@example.com']);

        $rawToken = 'expired-reset-token-123456';
        DB::table('password_reset_tokens')->insert([
            ['email' => $customer->email, 'token' => Hash::make($rawToken), 'created_at' => now()->subMinutes(65)],
            ['email' => $admin->email, 'token' => Hash::make($rawToken), 'created_at' => now()->subMinutes(65)],
        ]);

        // Customer API reset
        $resCust = $this->postJson('/api/reset-password', [
            'token' => $rawToken,
            'email' => $customer->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
        $resCust->assertStatus(422)->assertJsonValidationErrors(['email']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $customer->email]);

        // Admin web reset
        $resAdmin = $this->post('/occ/reset-password', [
            'token' => $rawToken,
            'email' => $admin->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
        $resAdmin->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $admin->email]);
    }

    public function test_expired_vyora_timestamp_is_rejected_on_mobile_api(): void
    {
        ThemeSetting::create(['group' => 'mobile_app', 'key' => 'build_enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'mobile_app', 'key' => 'api_key', 'value' => 'test-app-key']);
        ThemeSetting::create(['group' => 'mobile_app', 'key' => 'salt_key', 'value' => 'test-salt-key']);

        $expiredTs = (string) (time() - 600);
        $expiredSig = hash_hmac('sha256', "test-app-key|{$expiredTs}", 'test-salt-key');

        $this->getJson('/api/mobile/ui-config/version', [
            'X-Vyora-App-Key' => 'test-app-key',
            'X-Vyora-Timestamp' => $expiredTs,
            'X-Vyora-Signature' => $expiredSig,
        ])->assertStatus(401)
          ->assertJson(['success' => false, 'message' => 'Expired request timestamp.']);

        $freshTs = (string) time();
        $freshSig = hash_hmac('sha256', "test-app-key|{$freshTs}", 'test-salt-key');

        $this->getJson('/api/mobile/ui-config/version', [
            'X-Vyora-App-Key' => 'test-app-key',
            'X-Vyora-Timestamp' => $freshTs,
            'X-Vyora-Signature' => $freshSig,
        ])->assertOk();
    }
}
