<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SystemSecurityAndDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_roles_receive_403_on_system_update_logs_and_cron(): void
    {
        foreach (['editor', 'manager', 'customer_service'] as $role) {
            $staff = User::factory()->create([
                'role' => $role,
                'has_consented_to_terms' => true,
            ]);

            $this->actingAs($staff)->get('/occ/settings/cron')->assertStatus(403);
            $this->actingAs($staff)->get('/occ/settings/logs')->assertStatus(403);
            $this->actingAs($staff)->get('/occ/settings/logs/download')->assertStatus(403);
            $this->actingAs($staff)->post('/occ/settings/logs/clear')->assertStatus(403);
            $this->actingAs($staff)->delete('/occ/settings/logs/delete')->assertStatus(403);
            $this->actingAs($staff)->get('/occ/settings/update')->assertStatus(403);
            $this->actingAs($staff)->post('/occ/settings/update', [
                'download_url' => 'https://github.com/SaaSance-Softwares/vyora-web/archive/main.zip',
                'type' => 'backend',
            ])->assertStatus(403);
            $this->actingAs($staff)->post('/occ/settings/update/maintenance')->assertStatus(403);
        }
    }

    public function test_system_update_blocks_ssrf_non_https_and_non_vyora_github_repos(): void
    {
        Http::fake();

        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $blockedUrls = [
            'http://169.254.169.254/latest/meta-data/',
            'http://127.0.0.1:8080/update.zip',
            'https://evil.example.com/update.zip',
            'https://user:pass@github.com/SaaSance-Softwares/vyora-web/archive/main.zip',
            'https://github.com:8443/SaaSance-Softwares/vyora-web/archive/main.zip',
            'https://github.com/attacker/evil-repo/archive/main.zip',
        ];

        foreach ($blockedUrls as $url) {
            $res = $this->actingAs($admin)->post('/occ/settings/update', [
                'download_url' => $url,
                'type' => 'backend',
            ]);
            $res->assertRedirect();
            $res->assertSessionHas('error');
        }

        Http::assertNothingSent();
    }

    public function test_log_controller_redacts_secrets_and_blocks_path_traversal(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'has_consented_to_terms' => true,
        ]);

        $logPath = storage_path('logs/_test_redact.log');
        File::ensureDirectoryExists(dirname($logPath));
        File::put($logPath, implode("\n", [
            '[2026-12-18 10:00:00] testing.ERROR: Auth failed Bearer superSecretJwtToken123 {"password":"hunter2Secret","stripe_secret":"sk_live_AbCdEfGhIjKlMnOpQrStUv","APP_KEY":"base64:abcdef1234567890abcdef=="}',
        ]));

        try {
            // 1. UI view redacts secrets
            $indexRes = $this->actingAs($admin)->get('/occ/settings/logs?file=_test_redact.log');
            $indexRes->assertOk();
            $indexBody = $indexRes->getContent();
            $this->assertStringNotContainsString('superSecretJwtToken123', $indexBody);
            $this->assertStringNotContainsString('hunter2Secret', $indexBody);
            $this->assertStringNotContainsString('sk_live_AbCdEfGhIjKlMnOpQrStUv', $indexBody);
            $this->assertStringNotContainsString('base64:abcdef1234567890abcdef==', $indexBody);
            $this->assertStringContainsString('[REDACTED]', $indexBody);

            // 2. Download streams redacted content
            $dlRes = $this->actingAs($admin)->get('/occ/settings/logs/download?file=_test_redact.log');
            $dlRes->assertOk();
            $dlBody = $dlRes->streamedContent();
            $this->assertStringNotContainsString('superSecretJwtToken123', $dlBody);
            $this->assertStringNotContainsString('hunter2Secret', $dlBody);
            $this->assertStringNotContainsString('sk_live_AbCdEfGhIjKlMnOpQrStUv', $dlBody);
            $this->assertStringContainsString('[REDACTED]', $dlBody);

            // 3. Path traversal to .env is blocked
            $travRes = $this->actingAs($admin)->get('/occ/settings/logs/download?file=../../.env');
            $travRes->assertRedirect();
            $travRes->assertSessionHas('error', 'Log file not found.');
        } finally {
            File::delete($logPath);
        }
    }
}
