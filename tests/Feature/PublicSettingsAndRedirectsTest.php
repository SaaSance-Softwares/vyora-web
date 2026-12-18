<?php

namespace Tests\Feature;

use App\Models\RedirectUrl;
use App\Models\Shortlink;
use App\Models\ThemeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSettingsAndRedirectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_settings_api_never_exposes_private_secrets_or_tokens(): void
    {
        $secrets = [
            ['group' => 'integration.smtp', 'key' => 'password', 'value' => 'SECRET_SMTP_PASS'],
            ['group' => 'integration.smtp', 'key' => 'smtp_pass', 'value' => 'SECRET_SMTP_PASS2'],
            ['group' => 'integration.razorpay', 'key' => 'key_id', 'value' => 'SECRET_RZP_KEY_ID'],
            ['group' => 'integration.razorpay', 'key' => 'key_secret', 'value' => 'SECRET_RZP_SECRET'],
            ['group' => 'integration.razorpay', 'key' => 'webhook_secret', 'value' => 'SECRET_RZP_WH'],
            ['group' => 'integration.stripe', 'key' => 'secret_key', 'value' => 'SECRET_STRIPE_SK'],
            ['group' => 'integration.whatsapp', 'key' => 'access_token', 'value' => 'SECRET_WA_TOKEN'],
            ['group' => 'integration.qikink', 'key' => 'client_id', 'value' => 'SECRET_QK_CLIENT'],
            ['group' => 'integration.qikink', 'key' => 'client_secret', 'value' => 'SECRET_QK_SECRET'],
            ['group' => 'integration.zoho-books', 'key' => 'client_id', 'value' => 'SECRET_ZOHO_CID'],
            ['group' => 'integration.zoho-books', 'key' => 'client_secret', 'value' => 'SECRET_ZOHO_CSEC'],
            ['group' => 'integration.zoho-books', 'key' => 'refresh_token', 'value' => 'SECRET_ZOHO_REF'],
            ['group' => 'mobile_app', 'key' => 'api_key', 'value' => 'SECRET_MOBILE_KEY'],
            ['group' => 'mobile_app', 'key' => 'salt_key', 'value' => 'SECRET_MOBILE_SALT'],
        ];

        foreach ($secrets as $row) {
            ThemeSetting::create($row);
        }
        ThemeSetting::create(['group' => 'general', 'key' => 'store_name', 'value' => 'Vyora Store']);
        ThemeSetting::create(['group' => 'integration.whatsapp', 'key' => 'enabled', 'value' => '1']);

        $res = $this->getJson('/api/settings');
        $res->assertOk();
        $body = $res->getContent();

        foreach ($secrets as $row) {
            $this->assertStringNotContainsString($row['value'], $body, "Leaked {$row['group']}.{$row['key']}");
        }

        $this->assertStringContainsString('Vyora Store', $body);
    }

    public function test_shortlinks_block_javascript_and_protocol_relative_urls(): void
    {
        Shortlink::create(['short_code' => 'xss-js', 'actual_link' => 'javascript:alert(1)']);
        Shortlink::create(['short_code' => 'open-rel', 'actual_link' => '//evil.example.com/phish']);
        Shortlink::create(['short_code' => 'valid-link', 'actual_link' => 'https://example.com/p/tee']);

        // Web ShortlinkController blocks unsafe schemes (throws 404)
        $controller = app(\App\Http\Controllers\Frontend\ShortlinkController::class);
        foreach (['xss-js', 'open-rel'] as $code) {
            try {
                $controller->resolve($code);
                $this->fail("Expected 404 HttpException for {$code}");
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
        $view = $controller->resolve('valid-link')->render();
        $this->assertStringContainsString('window.location.replace("https:\/\/example.com\/p\/tee")', $view);

        // API shortlink resolver blocks unsafe schemes
        $this->getJson('/api/shortlinks/xss-js')->assertStatus(400);
        $this->getJson('/api/shortlinks/open-rel')->assertStatus(400);
        $this->getJson('/api/shortlinks/valid-link')
            ->assertOk()
            ->assertJson(['url' => 'https://example.com/p/tee']);
    }

    public function test_redirects_block_javascript_and_external_open_redirects(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        // Admin store rejects javascript: and //evil.com
        $this->actingAs($admin)->post('/occ/settings/redirects', [
            'old_url' => 'old-js',
            'new_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['new_url']);

        $this->actingAs($admin)->post('/occ/settings/redirects', [
            'old_url' => 'old-proto',
            'new_url' => '//evil.example.com',
        ])->assertSessionHasErrors(['new_url']);

        // Even if an external or unsafe row exists in DB, fallback blocks open redirect
        RedirectUrl::create(['old_url' => 'old-external', 'new_url' => 'https://evil.example.com/phish', 'is_active' => true]);
        RedirectUrl::create(['old_url' => 'old-js-db', 'new_url' => 'javascript:alert(1)', 'is_active' => true]);
        RedirectUrl::create(['old_url' => 'old-safe', 'new_url' => '/shop/new-collection', 'is_active' => true]);

        $this->actingAs($admin)->get('/old-external')->assertStatus(404);
        $this->actingAs($admin)->get('/old-js-db')->assertStatus(404);
        $this->actingAs($admin)->get('/old-safe')->assertRedirect('/shop/new-collection');
    }
}
