<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\ThemeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppWebhookAndNewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_webhook_verify_enforces_hub_verify_token(): void
    {
        // Missing params -> 400
        $this->get('/api/webhooks/whatsapp')->assertStatus(400);

        // Unconfigured token -> 403
        $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=guess&hub_challenge=999')
            ->assertStatus(403);

        ThemeSetting::create([
            'group' => 'integration.whatsapp',
            'key' => 'whatsapp_webhook_verify_token',
            'value' => 'my-verify-token-123',
        ]);

        // Wrong token -> 403
        $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=999')
            ->assertStatus(403);

        // Valid token -> 200 echoing challenge
        $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=my-verify-token-123&hub_challenge=challenge_ok')
            ->assertOk()
            ->assertSeeText('challenge_ok');
    }

    public function test_whatsapp_webhook_handle_fails_closed_and_verifies_hmac_signature(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'phone' => '9876543210',
            'marketing_preferences' => ['whatsapp' => true],
        ]);

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'contacts' => [['profile' => ['name' => 'Alex']]],
                        'messages' => [[
                            'from' => '919876543210',
                            'id' => 'wamid.test.1',
                            'type' => 'text',
                            'text' => ['body' => 'STOP'],
                        ]],
                    ],
                ]],
            ]],
        ];
        $rawBody = json_encode($payload);

        // 1. Unconfigured app secret -> 403 (fail-closed)
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $rawBody)->assertStatus(403);
        $this->assertTrue($user->fresh()->marketing_preferences['whatsapp']);

        // 2. Configured app secret + invalid signature -> 403
        $secret = 'wa-app-secret-xyz';
        ThemeSetting::create([
            'group' => 'integration.whatsapp',
            'key' => 'whatsapp_app_secret',
            'value' => $secret,
        ]);

        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=deadbeef',
        ], $rawBody)->assertStatus(403);
        $this->assertTrue($user->fresh()->marketing_preferences['whatsapp']);

        // 3. Valid X-Hub-Signature-256 -> 200 and processes STOP opt-out
        $validSig = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $rawBody)->assertOk();

        $this->assertFalse($user->fresh()->marketing_preferences['whatsapp']);
    }

    public function test_newsletter_subscribe_blocks_case_duplicates_and_enforces_rate_limit(): void
    {
        // 1. First subscription succeeds & normalizes email
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->postJson('/api/subscribe', ['email' => 'Alice@Example.com'])
            ->assertOk();
        $this->assertSame(1, NewsletterSubscriber::where('email', 'alice@example.com')->count());

        // 2. Case-variant duplicate blocked with 422
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->postJson('/api/subscribe', ['email' => 'ALICE@EXAMPLE.COM'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertSame(1, NewsletterSubscriber::count());

        // 3. Remaining 3 requests within 5/min succeed, 6th hits 429
        for ($i = 3; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
                ->postJson('/api/subscribe', ['email' => "user{$i}@example.com"])
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->postJson('/api/subscribe', ['email' => 'spam@example.com'])
            ->assertStatus(429);
    }
}
