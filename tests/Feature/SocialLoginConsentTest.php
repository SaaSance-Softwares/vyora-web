<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class SocialLoginConsentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_02_05_071136_create_personal_access_tokens_table.php',
            'database/migrations/2026_04_10_134900_add_phone_to_users_table.php',
            'database/migrations/2026_05_25_083303_add_social_login_fields_to_users_table.php',
            'database/migrations/2026_07_11_045127_add_dpdp_consent_fields_to_users_table.php',
            'database/migrations/2026_07_12_091118_add_geolocation_to_users_table.php',
            'database/migrations/2026_10_05_072705_add_marketing_consent_fields_to_users_table.php',
            'database/migrations/2026_10_05_101826_add_marketing_preferences_to_users_table.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }
    }

    private function makePayload(array $data): string
    {
        return Crypt::encryptString(json_encode($data));
    }

    public function test_show_consent_redirects_on_tampered_payload(): void
    {
        $response = $this->get(route('social.consent.show', ['payload' => 'invalid-payload']));
        $response->assertRedirect('/login');
    }

    public function test_show_consent_prefills_existing_user_phone_and_country_code(): void
    {
        $user = User::factory()->create([
            'phone' => '+447700900077',
            'has_consented_to_terms' => 1,
        ]);

        $payload = $this->makePayload([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'provider' => 'google',
            'provider_id' => 'g_123',
        ]);

        $response = $this->get(route('social.consent.show', ['payload' => $payload]));
        $response->assertStatus(200);
        $response->assertViewHas('existingCountryCode', '+44');
        $response->assertViewHas('existingPhone', '7700900077');
        $response->assertViewHas('alreadyConsentedTerms', true);
    }

    public function test_process_consent_rejects_missing_terms_invalid_country_code_and_short_phone(): void
    {
        $payload = $this->makePayload([
            'id' => null,
            'name' => 'New Social User',
            'email' => 'social@example.com',
            'provider' => 'google',
            'provider_id' => 'g_999',
        ]);

        $response = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '91', // missing +
            'phone_number' => '12345', // too short
        ]);

        $response->assertSessionHasErrors(['country_code', 'phone_number', 'has_consented_to_terms']);
        $this->assertDatabaseMissing('users', ['email' => 'social@example.com']);
    }

    public function test_process_consent_strips_formatting_and_saves_country_code_plus_digits(): void
    {
        $payload = $this->makePayload([
            'id' => null,
            'name' => 'Karan Test',
            'email' => 'karan.social@example.com',
            'provider' => 'google',
            'provider_id' => 'g_456',
        ]);

        $response = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '98765-43210',
            'has_consented_to_terms' => '1',
            'has_consented_to_marketing' => '1',
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('auth.social-callback');

        $user = User::where('email', 'karan.social@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('+919876543210', $user->phone);
        $this->assertTrue((bool) $user->has_consented_to_terms);
        $this->assertTrue((bool) $user->has_consented_to_marketing);
        $this->assertSame(['whatsapp' => true, 'email' => true], $user->marketing_preferences);
        $this->assertNotNull($user->marketing_consent_timestamp);
    }

    public function test_process_consent_rejects_duplicate_phone_from_another_user(): void
    {
        User::factory()->create(['phone' => '+919876543210']);

        $payload = $this->makePayload([
            'id' => null,
            'name' => 'Another User',
            'email' => 'another@example.com',
            'provider' => 'google',
            'provider_id' => 'g_789',
        ]);

        $response = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '9876543210',
            'has_consented_to_terms' => '1',
        ]);

        $response->assertSessionHasErrors(['phone']);
        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }

    public function test_process_consent_allows_existing_user_to_keep_own_phone_and_opt_out_marketing(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'phone' => '+919988776655',
            'has_consented_to_terms' => 0,
        ]);

        $payload = $this->makePayload([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'provider' => 'facebook',
            'provider_id' => 'fb_111',
        ]);

        $response = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '9988776655',
            'has_consented_to_terms' => '1',
        ]);

        $response->assertStatus(200);
        $user->refresh();
        $this->assertSame('+919988776655', $user->phone);
        $this->assertTrue((bool) $user->has_consented_to_terms);
        $this->assertFalse((bool) $user->has_consented_to_marketing);
        $this->assertSame([], $user->marketing_preferences);
    }

    public function test_social_consent_requires_and_verifies_whatsapp_otp_when_enabled(): void
    {
        $mockService = \Mockery::mock(\App\Services\WhatsAppService::class);
        $mockService->shouldReceive('isWhatsAppOtpEnabled')->andReturn(true);
        $mockService->shouldReceive('sendOtpWhatsApp')
            ->once()
            ->with('+919876543210', \Mockery::type('string'))
            ->andReturn(true);
        $this->app->instance(\App\Services\WhatsAppService::class, $mockService);

        $payload = $this->makePayload([
            'id' => null,
            'name' => 'Social OTP User',
            'email' => 'socialotp@example.com',
            'provider' => 'google',
            'provider_id' => 'g_otp_1',
        ]);

        // 1. Send OTP
        $otpResponse = $this->postJson(route('social.consent.send-otp'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '9876543210',
            'has_consented_to_terms' => '1',
        ]);
        $otpResponse->assertStatus(200)->assertJsonPath('requires_otp', true);

        $cached = \Illuminate\Support\Facades\Cache::get('social_consent_otp_919876543210');
        $this->assertNotNull($cached);

        // 2. Wrong OTP is rejected
        $badResp = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '9876543210',
            'has_consented_to_terms' => '1',
            'otp' => '000000',
        ]);
        $badResp->assertSessionHasErrors('otp');

        // 3. Valid OTP completes registration
        $goodResp = $this->post(route('social.consent.process'), [
            'payload' => $payload,
            'country_code' => '+91',
            'phone_number' => '9876543210',
            'has_consented_to_terms' => '1',
            'otp' => $cached['otp'],
        ]);
        $goodResp->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'email' => 'socialotp@example.com',
            'phone' => '+919876543210',
            'has_consented_to_terms' => 1,
        ]);
    }
}
