<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewInvite;
use App\Models\Sku;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppOrderReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_sends_review_invites_for_delivered_online_and_pos_orders_and_respects_opt_out(): void
    {
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'enabled', 'value' => '1']);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'whatsapp_access_token', 'value' => \Illuminate\Support\Facades\Crypt::encryptString('wa-tok')]);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'whatsapp_phone_id', 'value' => \Illuminate\Support\Facades\Crypt::encryptString('123456')]);

        WhatsappTemplate::create([
            'name' => 'product_review_request',
            'category' => 'UTILITY',
            'language' => 'en_US',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'BODY', 'text' => 'Hi {{1}}, how was {{2}}?'],
                ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'url' => 'https://example.com/review/{{1}}']]],
            ],
        ]);

        $product = Product::create(['name' => 'Classic Tee', 'slug' => 'classic-tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-WA-REV', 'price' => 500, 'stock' => 10]);

        $buyer = User::factory()->create(['role' => 'user', 'name' => 'Alex', 'phone' => '9876543210', 'has_consented_to_marketing' => true]);
        $optedOut = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543211',
            'has_consented_to_marketing' => true,
            'marketing_preferences' => ['whatsapp' => false],
        ]);

        // 1. Delivered Online Order (26h ago)
        $onlineOrder = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'ORD-WA-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
            'delivered_at' => now()->subHours(26),
        ]);
        OrderItem::create(['order_id' => $onlineOrder->id, 'product_id' => $product->id, 'sku_id' => $sku->id, 'product_name' => 'Classic Tee', 'quantity' => 1, 'price' => 500, 'total' => 500]);

        // 2. Delivered POS Walk-in Order (no user_id, created 26h ago)
        $posOrder = Order::create([
            'user_id' => null,
            'customer_name' => 'Walk-in Buyer',
            'customer_phone' => '9123456789',
            'source' => 'pos',
            'order_number' => 'POS-WA-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 500,
        ]);
        \Illuminate\Support\Facades\DB::table('orders')->where('id', $posOrder->id)->update([
            'customer_name' => 'Walk-in Buyer',
            'customer_phone' => '9123456789',
            'created_at' => now()->subHours(26)->format('Y-m-d H:i:s'),
        ]);
        OrderItem::create(['order_id' => $posOrder->id, 'product_id' => $product->id, 'sku_id' => $sku->id, 'product_name' => 'Classic Tee', 'quantity' => 1, 'price' => 500, 'total' => 500]);

        // 3. Opted-out user order (must be skipped)
        $optOutOrder = Order::create([
            'user_id' => $optedOut->id,
            'order_number' => 'ORD-OPT-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
            'delivered_at' => now()->subHours(26),
        ]);
        OrderItem::create(['order_id' => $optOutOrder->id, 'product_id' => $product->id, 'sku_id' => $sku->id, 'product_name' => 'Classic Tee', 'quantity' => 1, 'price' => 500, 'total' => 500]);

        Http::fake([
            'graph.facebook.com/*' => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.rev.1']]], 200)
                ->push(['messages' => [['id' => 'wamid.rev.2']]], 200),
        ]);

        $this->artisan('orders:send-review-requests')->assertExitCode(0);

        $this->assertDatabaseHas('review_invites', ['order_id' => $onlineOrder->id]);
        $this->assertDatabaseHas('review_invites', ['order_id' => $posOrder->id]);
        $this->assertDatabaseMissing('review_invites', ['order_id' => $optOutOrder->id]);

        // Running again must not duplicate invites or sends
        $this->artisan('orders:send-review-requests')->assertExitCode(0);
        $this->assertSame(2, ReviewInvite::count());
        Http::assertSentCount(2);
    }

    public function test_webview_review_link_works_without_login_enforces_single_use_and_expiry(): void
    {
        $product = Product::create(['name' => 'Hoodie', 'slug' => 'hoodie-'.uniqid(), 'is_active' => true]);
        $otherProduct = Product::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-WV-1', 'price' => 999, 'stock' => 5]);

        $posOrder = Order::create([
            'user_id' => null,
            'customer_name' => 'POS Guest',
            'customer_phone' => '9876543210',
            'source' => 'pos',
            'order_number' => 'POS-WV-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 999,
        ]);
        OrderItem::create([
            'order_id' => $posOrder->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Hoodie',
            'quantity' => 1,
            'price' => 999,
            'total' => 999,
        ]);

        $invite = ReviewInvite::create([
            'order_id' => $posOrder->id,
            'token' => 'valid-review-token-123456',
            'expires_at' => now()->addDays(7),
        ]);

        // 1. Guest WebView can open GET /review/{token} without login
        $this->get("/review/{$invite->token}")
            ->assertOk()
            ->assertSee('Hoodie')
            ->assertSee('Submit Review');

        // 2. Unpurchased product cannot be reviewed via this token
        $this->postJson("/review/{$invite->token}", [
            'product_id' => $otherProduct->id,
            'rating' => 5,
            'comment' => 'Fake',
        ])->assertStatus(422);

        // 3. Unsafe double-extension upload rejected
        $this->postJson("/review/{$invite->token}", [
            'product_id' => $product->id,
            'rating' => 5,
            'images' => [UploadedFile::fake()->image('shell.php.jpg')],
        ])->assertStatus(422);

        // 4. Valid review submission (strips XSS, works with user_id = null, locks invite)
        $this->postJson("/review/{$invite->token}", [
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => '<script>alert(1)</script>Super soft!',
        ])->assertOk()->assertJson(['success' => true, 'completed' => true]);

        $review = Review::firstOrFail();
        $this->assertNull($review->user_id);
        $this->assertSame('POS Guest', $review->reviewer_name);
        $this->assertStringNotContainsString('<script>', $review->comment);
        $this->assertStringContainsString('Super soft!', $review->comment);
        $this->assertNotNull($invite->fresh()->completed_at);
        $this->assertDatabaseHas('admin_notifications', ['type' => 'new_review', 'entity_id' => $review->id]);

        // 5. Re-using completed link is blocked (strict single-use)
        $this->get("/review/{$invite->token}")
            ->assertOk()
            ->assertSee('already been submitted')
            ->assertDontSee('Submit Review');

        $this->postJson("/review/{$invite->token}", [
            'product_id' => $product->id,
            'rating' => 1,
            'comment' => 'Spam retry',
        ])->assertStatus(410);

        // 6. Expired link is blocked
        $expiredInvite = ReviewInvite::create([
            'order_id' => Order::create([
                'order_number' => 'ORD-EXP-1',
                'status' => 'delivered',
                'payment_status' => 'paid',
                'payment_method' => 'cod',
                'total_amount' => 100,
            ])->id,
            'token' => 'expired-review-token-999',
            'expires_at' => now()->subMinute(),
        ]);
        $this->get("/review/{$expiredInvite->token}")
            ->assertOk()
            ->assertSee('expired');
        $this->postJson("/review/{$expiredInvite->token}", [
            'product_id' => $product->id,
            'rating' => 5,
        ])->assertStatus(410);
    }

    public function test_admin_cron_and_whatsapp_template_pages_show_review_setup_guides(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $this->actingAs($admin)
            ->get('/occ/settings/cron')
            ->assertOk()
            ->assertSee('orders:send-review-requests')
            ->assertSee('referrals:unlock-commissions')
            ->assertSee('schedule:run');

        $this->actingAs($admin)
            ->get('/occ/whatsapp/templates/create')
            ->assertOk()
            ->assertSee('product_review_request')
            ->assertSee('/review/{{1}}', false);
    }

    public function test_guest_review_renders_in_product_resource_and_skips_already_reviewed_or_returned_items(): void
    {
        $productA = Product::create(['name' => 'Tee A', 'slug' => 'tee-a-'.uniqid(), 'is_active' => true]);
        $productB = Product::create(['name' => 'Tee B', 'slug' => 'tee-b-'.uniqid(), 'is_active' => true]);
        $productC = Product::create(['name' => 'Tee C', 'slug' => 'tee-c-'.uniqid(), 'is_active' => true]);
        $skuA = Sku::create(['product_id' => $productA->id, 'code' => 'SKU-A', 'price' => 500, 'stock' => 10]);
        $skuB = Sku::create(['product_id' => $productB->id, 'code' => 'SKU-B', 'price' => 600, 'stock' => 10]);
        $skuC = Sku::create(['product_id' => $productC->id, 'code' => 'SKU-C', 'price' => 700, 'stock' => 10]);

        // 1. Approved POS walk-in review (user_id = null) must not crash ProductResource
        Review::create([
            'product_id' => $productA->id,
            'user_id' => null,
            'reviewer_name' => 'POS Guest',
            'rating' => 5,
            'comment' => 'Great tee!',
            'is_approved' => true,
        ]);
        $resolved = (new \App\Http\Resources\ProductResource(
            $productA->fresh()->load(['images', 'skus.color', 'skus.size', 'reviews.user', 'reviews.images'])
        ))->resolve();
        $this->assertSame('POS Guest', $resolved['reviews'][0]['user']['name']);

        // 2. Multi-item order: productA already reviewed, productB reviewable, productC fully returned
        $order = Order::create([
            'user_id' => null,
            'customer_name' => 'Multi Buyer',
            'customer_phone' => '9876543210',
            'source' => 'pos',
            'order_number' => 'POS-MULTI-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'total_amount' => 1800,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $productA->id, 'sku_id' => $skuA->id, 'product_name' => 'Tee A', 'quantity' => 1, 'price' => 500, 'total' => 500]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $productB->id, 'sku_id' => $skuB->id, 'product_name' => 'Tee B', 'quantity' => 1, 'price' => 600, 'total' => 600]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $productC->id, 'sku_id' => $skuC->id, 'product_name' => 'Tee C', 'quantity' => 1, 'returned_quantity' => 1, 'price' => 700, 'total' => 700]);

        Review::create(['product_id' => $productA->id, 'user_id' => null, 'order_id' => $order->id, 'reviewer_name' => 'Multi Buyer', 'rating' => 5]);

        $invite = ReviewInvite::create([
            'order_id' => $order->id,
            'token' => 'multi-item-token-12345',
            'expires_at' => now()->addDays(7),
        ]);

        // Returned item productC cannot be reviewed
        $this->postJson("/review/{$invite->token}", [
            'product_id' => $productC->id,
            'rating' => 5,
        ])->assertStatus(422);

        // Reviewing remaining item productB completes and locks the invite
        $this->postJson("/review/{$invite->token}", [
            'product_id' => $productB->id,
            'rating' => 4,
            'comment' => 'Good fit',
        ])->assertOk()->assertJson(['success' => true, 'completed' => true]);

        $this->assertNotNull($invite->fresh()->completed_at);
    }
}
