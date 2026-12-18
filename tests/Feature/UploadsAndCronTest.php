<?php

namespace Tests\Feature;

use App\Mail\AbandonedCartReminder;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UploadsAndCronTest extends TestCase
{
    use RefreshDatabase;

    public function test_oversized_media_upload_shows_clean_size_message_on_blade_and_ajax(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        // 3 MB fake image exceeds 2048 KB (2 MB)
        $oversized = UploadedFile::fake()->image('large-banner.jpg')->size(3072);

        // 1. AJAX uploader (/occ/online-store/mnpages/upload-image)
        $ajaxRes = $this->actingAs($admin)
            ->postJson('/occ/online-store/mnpages/upload-image', ['image' => $oversized]);
        $ajaxRes->assertStatus(422)
            ->assertJsonFragment(['message' => 'Media should be less than 2 MB.'])
            ->assertJsonFragment(['error' => 'Media should be less than 2 MB.']);

        // 2. Blade form (/occ/collections)
        $bladeRes = $this->actingAs($admin)
            ->from('/occ/collections/create')
            ->post('/occ/collections', [
                'name' => 'Summer Drop',
                'social_image' => $oversized,
            ]);
        $bladeRes->assertRedirect('/occ/collections/create');
        $bladeRes->assertSessionHasErrors(['social_image' => 'Media should be less than 2 MB.']);
    }

    public function test_post_too_large_exception_renders_413_json_and_blade_redirect(): void
    {
        Route::post('/_test/post-too-large', function () {
            throw new PostTooLargeException();
        });

        $ajaxRes = $this->postJson('/_test/post-too-large');
        $ajaxRes->assertStatus(413)
            ->assertJsonStructure(['message', 'error', 'errors' => ['file']]);
        $this->assertMatchesRegularExpression('/^Media should be less than \d+(\.\d+)? MB\.$/', $ajaxRes->json('message'));

        $bladeRes = $this->from('/')->post('/_test/post-too-large');
        $bladeRes->assertRedirect('/');
        $bladeRes->assertSessionHasErrors(['file']);
        $this->assertMatchesRegularExpression('/^Media should be less than \d+(\.\d+)? MB\.$/', session('errors')->first('file'));
    }

    public function test_abandoned_cart_cron_handles_disabled_credentials_and_whatsapp_opt_out(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543210',
            'has_consented_to_marketing' => true,
            'marketing_preferences' => ['email' => true, 'whatsapp' => false],
        ]);
        $product = Product::create(['name' => 'Cap', 'slug' => 'cap-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-CAP-1', 'price' => 300, 'stock' => 5]);

        $cart = Cart::create([
            'cart_token' => \Illuminate\Support\Str::uuid()->toString(),
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        CartItem::create([
            'cart_id' => $cart->id,
            'sku_id' => $sku->id,
            'quantity' => 1,
            'price' => 300,
        ]);
        // Backdate updated_at past 2-hour abandoned threshold
        Cart::where('id', $cart->id)->update(['updated_at' => now()->subHours(3)]);

        // Case 1: SMTP & WhatsApp both disabled -> exits 0, leaves cart active
        $this->artisan('cart:abandoned-emails')->assertExitCode(0);
        Mail::assertNothingSent();
        $this->assertSame('active', $cart->fresh()->status);

        // Case 2: SMTP enabled + WhatsApp template exists & enabled, but user opted out of WhatsApp
        ThemeSetting::create(['group' => 'integration.smtp', 'key' => 'enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.smtp', 'key' => 'enable_abandoned_cart_emails', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'access_token', 'value' => 'dummy-token']);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'phone_number_id', 'value' => '123456']);
        WhatsappTemplate::create([
            'name' => 'abandoned_cart',
            'category' => 'MARKETING',
            'language' => 'en',
            'status' => 'APPROVED',
            'components' => [],
        ]);

        $this->artisan('cart:abandoned-emails')->assertExitCode(0);

        Mail::assertSent(AbandonedCartReminder::class, fn ($mail) => $mail->hasTo($user->email));
        $freshCart = $cart->fresh();
        $this->assertSame('abandoned', $freshCart->status);
        $this->assertSame('opted_out', $freshCart->whatsapp_status);
    }

    public function test_referral_unlock_cron_succeeds_when_smtp_and_whatsapp_are_disabled(): void
    {
        $referrerUser = User::factory()->create(['role' => 'user']);
        $buyer = User::factory()->create(['role' => 'user']);
        $referrer = Referrer::create([
            'user_id' => $referrerUser->id,
            'referral_code' => 'REF-TEST-1',
            'status' => 'active',
            'pending_balance' => 150,
            'available_balance' => 0,
        ]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'ORD-REF-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 1500,
        ]);
        $commission = ReferralCommission::create([
            'referrer_id' => $referrer->id,
            'order_id' => $order->id,
            'referred_user_id' => $buyer->id,
            'order_net_amount' => 1500,
            'commission_type' => 'percentage',
            'commission_rate' => 10,
            'commission_amount' => 150,
            'status' => 'hold_return_window',
            'delivered_at' => now()->subDays(10),
            'eligible_at' => now()->subDay(),
        ]);

        $this->artisan('referrals:unlock-commissions')->assertExitCode(0);

        $this->assertSame('available', $commission->fresh()->status);
        $this->assertEquals(150.0, (float) $referrer->fresh()->available_balance);
        $this->assertEquals(0.0, (float) $referrer->fresh()->pending_balance);
    }
}
