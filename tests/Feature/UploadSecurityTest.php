<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Referrer;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function maliciousFiles(): array
    {
        return [
            'php' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>'),
            'html' => UploadedFile::fake()->createWithContent('xss.html', '<script>alert(1)</script>'),
            'svg' => UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            'double_php_jpg' => UploadedFile::fake()->image('shell.php.jpg'),
            'double_html_png' => UploadedFile::fake()->image('evil.html.png'),
            'double_svg_webp' => UploadedFile::fake()->image('xss.svg.jpg'),
        ];
    }

    public function test_admin_media_upload_endpoints_reject_php_html_svg_and_double_extensions(): void
    {
        \App\Models\ThemeSetting::create(['group' => 'mobile_app', 'key' => 'build_enabled', 'value' => '1']);
        \App\Models\ThemeSetting::create(['group' => 'mobile_app', 'key' => 'api_key', 'value' => 'test-key']);

        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        foreach ($this->maliciousFiles() as $label => $file) {
            // 1. PageUploadController (AJAX)
            $this->actingAs($admin)
                ->postJson('/occ/online-store/mnpages/upload-image', ['image' => $file])
                ->assertStatus(422);

            // 2. MobileAppController (AJAX)
            $this->actingAs($admin)
                ->postJson('/occ/mobile-app/upload-image', ['image' => $file])
                ->assertStatus(422);

            // 3. CollectionController (Blade)
            $this->actingAs($admin)
                ->post('/occ/collections', ['name' => 'Col ' . $label, 'social_image' => $file])
                ->assertSessionHasErrors(['social_image']);

            // 4. AuthSettingsController (Blade)
            $this->actingAs($admin)
                ->put('/occ/online-store/auth-settings', ['auth_header_image' => $file])
                ->assertSessionHasErrors(['auth_header_image']);

            // 5. GeneralSettingsController (Blade)
            $this->actingAs($admin)
                ->put('/occ/online-store/general-settings', ['logos' => ['main_logo' => $file]])
                ->assertSessionHasErrors(['logos.main_logo']);
        }
    }

    public function test_customer_and_referrer_upload_endpoints_reject_php_html_svg_and_double_extensions(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Referrer::create([
            'user_id' => $user->id,
            'referral_code' => 'REF-UP-1',
            'status' => 'active',
        ]);

        $product = Product::create(['name' => 'Tee', 'slug' => 'tee-'.uniqid(), 'is_active' => true]);
        $sku = Sku::create(['product_id' => $product->id, 'code' => 'SKU-UP-1', 'price' => 500, 'stock' => 5]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-UP-1',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'total_amount' => 500,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => 'Tee',
            'quantity' => 1,
            'price' => 500,
            'total' => 500,
        ]);

        foreach ($this->maliciousFiles() as $file) {
            // 1. Referrer Mini-Store avatar & banner
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/referrals/mini-store', [
                    'store_title' => 'My Store',
                    'avatar' => $file,
                ])
                ->assertStatus(422);

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/referrals/mini-store', [
                    'store_title' => 'My Store',
                    'banner' => $file,
                ])
                ->assertStatus(422);

            // 2. Product Review images
            $this->actingAs($user, 'sanctum')
                ->postJson("/api/products/{$product->id}/reviews", [
                    'rating' => 5,
                    'comment' => 'Nice',
                    'order_id' => $order->id,
                    'images' => [$file],
                ])
                ->assertStatus(422);
        }
    }
}
