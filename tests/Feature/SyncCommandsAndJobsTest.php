<?php

namespace Tests\Feature;

use App\Jobs\SyncZohoBooksJob;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappCampaign;
use App\Models\WhatsappCampaignRecipient;
use App\Models\WhatsappTemplate;
use App\Services\QikinkOrderService;
use App\Services\WhatsAppService;
use App\Services\ZohoBooksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class SyncCommandsAndJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_zoho_books_job_is_idempotent_across_retries(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-ZB-1',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);

        $mockZoho = Mockery::mock(ZohoBooksService::class);
        $mockZoho->shouldReceive('isConfigured')->twice()->andReturn(true);
        $mockZoho->shouldReceive('pushOrder')->once()->andReturn(['success' => true, 'id' => 'ZB-INV-1']);

        // Run twice — second run must see zoho_books_id and skip pushOrder
        (new SyncZohoBooksJob($order))->handle($mockZoho);
        (new SyncZohoBooksJob($order))->handle($mockZoho);

        $this->assertSame('ZB-INV-1', $order->fresh()->zoho_books_id);
        $this->assertSame(0, (int) $order->fresh()->zoho_sync_attempts);
    }

    public function test_push_zoho_books_orders_handles_disabled_and_api_errors_gracefully(): void
    {
        // Disabled -> exits 0
        $this->artisan('zoho-books:push-orders')->assertExitCode(0);

        ThemeSetting::create(['group' => 'integration.zoho-books', 'key' => 'enabled', 'value' => '1']);

        $pendingOrder = Order::create([
            'order_number' => 'ORD-ZB-ERR',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
            'zoho_sync_attempts' => 2,
        ]);

        $alreadySynced = Order::create([
            'order_number' => 'ORD-ZB-DONE',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
            'zoho_books_id' => 'ZB-EXISTING',
        ]);

        $mockZoho = Mockery::mock(ZohoBooksService::class);
        $mockZoho->shouldReceive('isConfigured')->once()->andReturn(true);
        $mockZoho->shouldReceive('pushOrder')
            ->once()
            ->with(Mockery::on(fn ($o) => $o->id === $pendingOrder->id))
            ->andReturn(['success' => false, 'error' => 'Invalid OAuth token']);
        $this->app->instance(ZohoBooksService::class, $mockZoho);

        $this->artisan('zoho-books:push-orders')->assertExitCode(0);

        $fresh = $pendingOrder->fresh();
        $this->assertSame(3, (int) $fresh->zoho_sync_attempts);
        $this->assertSame('Invalid OAuth token', $fresh->zoho_sync_error);
        $this->assertSame('ZB-EXISTING', $alreadySynced->fresh()->zoho_books_id);
    }

    public function test_qikink_service_and_push_command_are_idempotent_and_skip_pos_orders(): void
    {
        Http::fake();

        $product = Product::create(['name' => 'QK Tee', 'slug' => 'qk-tee-'.uniqid(), 'is_active' => true, 'use_qikink' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-QK-1', 'price' => 499, 'stock' => 10]);

        $alreadyPushed = Order::create([
            'order_number' => 'ORD-QK-DONE',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 499,
            'qikink_order_id' => 'QK-999',
        ]);

        // Direct service call on already-pushed order must not hit HTTP
        $res = app(QikinkOrderService::class)->processOrder($alreadyPushed);
        $this->assertTrue($res['success']);
        Http::assertNothingSent();

        // POS order must also be skipped by push-orders command
        Order::create([
            'order_number' => 'POS-123456',
            'source' => 'pos',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 499,
        ]);

        $eligibleOrder = Order::create([
            'order_number' => 'ORD-QK-NEW',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 499,
        ]);
        OrderItem::create([
            'order_id' => $eligibleOrder->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'QK Tee',
            'quantity' => 1,
            'price' => 499,
            'total' => 499,
        ]);

        $mockQikink = Mockery::mock(QikinkOrderService::class);
        $mockQikink->shouldReceive('processOrder')
            ->once()
            ->with(Mockery::on(fn ($o) => $o->id === $eligibleOrder->id))
            ->andReturn(['success' => true, 'error' => null]);
        $this->app->instance(QikinkOrderService::class, $mockQikink);

        $this->artisan('qikink:push-orders')->assertExitCode(0);
    }

    public function test_sync_qikink_orders_handles_disabled_and_expired_token_gracefully(): void
    {
        // Disabled -> exits 0 cleanly
        $this->artisan('qikink:sync-orders')->assertExitCode(0);

        // Enabled with expired/invalid credentials -> returns FAILURE (1) without throwing
        ThemeSetting::create(['group' => 'integration.qikink', 'key' => 'enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.qikink', 'key' => 'client_id', 'value' => 'bad-id']);
        ThemeSetting::create(['group' => 'integration.qikink', 'key' => 'client_secret', 'value' => 'bad-secret']);

        Http::fake([
            'sandbox.qikink.com/api/token' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $this->artisan('qikink:sync-orders')->assertExitCode(1);
    }

    public function test_dispatch_whatsapp_campaigns_enforces_opt_out_and_handles_disabled_state(): void
    {
        // Disabled -> exits 0 cleanly
        $this->artisan('whatsapp:dispatch-campaigns')->assertExitCode(0);

        $optedOutUser = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543210',
            'has_consented_to_marketing' => true,
            'marketing_preferences' => ['whatsapp' => false],
        ]);
        $globalOptOutUser = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543211',
            'has_consented_to_marketing' => false,
            'marketing_preferences' => ['whatsapp' => true],
        ]);
        $optedInUser = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543212',
            'has_consented_to_marketing' => true,
            'marketing_preferences' => ['whatsapp' => true],
        ]);

        $template = WhatsappTemplate::create([
            'name' => 'promo_blast',
            'category' => 'MARKETING',
            'language' => 'en_US',
            'status' => 'APPROVED',
            'components' => [],
        ]);

        $campaign = WhatsappCampaign::create([
            'name' => 'Promo Test',
            'template_id' => $template->id,
            'template_name' => 'promo_blast',
            'template_language' => 'en_US',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
            'total_recipients' => 3,
        ]);

        $r1 = WhatsappCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $optedOutUser->id,
            'phone_number' => $optedOutUser->phone,
            'customer_name' => $optedOutUser->name,
            'status' => 'pending',
        ]);
        $r2 = WhatsappCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $globalOptOutUser->id,
            'phone_number' => $globalOptOutUser->phone,
            'customer_name' => $globalOptOutUser->name,
            'status' => 'pending',
        ]);
        $r3 = WhatsappCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $optedInUser->id,
            'phone_number' => $optedInUser->phone,
            'customer_name' => $optedInUser->name,
            'status' => 'pending',
        ]);

        $mockWa = Mockery::mock(WhatsAppService::class);
        $mockWa->shouldReceive('isEnabled')->once()->andReturn(true);
        $mockWa->shouldReceive('sendCampaignTemplate')
            ->once()
            ->with($optedInUser->phone, $optedInUser->name, Mockery::type(WhatsappTemplate::class), null, [])
            ->andReturn(['success' => true, 'message_id' => 'wamid.123']);
        $this->app->instance(WhatsAppService::class, $mockWa);

        $this->artisan('whatsapp:dispatch-campaigns')->assertExitCode(0);

        $this->assertSame('failed', $r1->fresh()->status);
        $this->assertStringContainsString('DPDP', $r1->fresh()->error_message);
        $this->assertSame('failed', $r2->fresh()->status);
        $this->assertStringContainsString('DPDP', $r2->fresh()->error_message);
        $this->assertSame('sent', $r3->fresh()->status);
        $this->assertSame('wamid.123', $r3->fresh()->meta_message_id);
        $this->assertSame('completed', $campaign->fresh()->status);
    }
}
