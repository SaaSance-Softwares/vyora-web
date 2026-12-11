<?php

namespace Tests\Feature;

use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappCampaign;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class WhatsappCarouselCampaignTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_02_05_071632_create_addresses_table.php',
            'database/migrations/2026_02_07_141122_create_theme_settings_table.php',
            'database/migrations/2026_04_10_134900_add_phone_to_users_table.php',
            'database/migrations/2026_05_20_000001_add_role_and_module_access_to_users_table.php',
            'database/migrations/2026_06_06_023007_create_whatsapp_tables.php',
            'database/migrations/2026_06_25_090016_add_variables_mapping_to_whatsapp_templates_table.php',
            'database/migrations/2026_06_25_134323_add_meta_id_to_whatsapp_templates_table.php',
            'database/migrations/2026_11_07_132500_create_whatsapp_campaigns_tables.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable();
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('status')->default('pending');
                $table->timestamps();
            });
        }
    }

    private function enableWhatsApp(): void
    {
        ThemeSetting::create([
            'group' => 'integration.whatsapp',
            'key' => 'enabled',
            'value' => '1',
        ]);
        ThemeSetting::create([
            'group' => 'integration.whatsapp',
            'key' => 'whatsapp_access_token',
            'value' => Crypt::encryptString('test_token_123'),
        ]);
        ThemeSetting::create([
            'group' => 'integration.whatsapp',
            'key' => 'whatsapp_phone_id',
            'value' => Crypt::encryptString('1234567890'),
        ]);
    }

    private function createCarouselTemplate(?array $variablesMapping = null): WhatsappTemplate
    {
        return WhatsappTemplate::create([
            'meta_id' => 'meta_tpl_carousel_1',
            'name' => 'winter_carousel_drop',
            'language' => 'en_US',
            'status' => 'APPROVED',
            'category' => 'MARKETING',
            'variables_mapping' => $variablesMapping,
            'components' => [
                [
                    'type' => 'BODY',
                    'text' => 'Hey {{1}}, check out our new winter drop!',
                ],
                [
                    'type' => 'CAROUSEL',
                    'cards' => [
                        [
                            'components' => [
                                ['type' => 'HEADER', 'format' => 'IMAGE'],
                                ['type' => 'BODY', 'text' => 'Card 1: {{1}} at {{2}}'],
                                [
                                    'type' => 'BUTTONS',
                                    'buttons' => [
                                        ['type' => 'URL', 'text' => 'Shop Now', 'url' => 'https://dopestyle.in/{{1}}'],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'components' => [
                                ['type' => 'HEADER', 'format' => 'VIDEO'],
                                ['type' => 'BODY', 'text' => 'Card 2 Video Drop'],
                                [
                                    'type' => 'BUTTONS',
                                    'buttons' => [
                                        ['type' => 'COPY_CODE', 'text' => 'Copy Code'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function test_carousel_payload_builds_cards_even_when_top_level_mapping_exists(): void
    {
        $this->enableWhatsApp();
        $template = $this->createCarouselTemplate([
            'body' => ['customer_name'],
        ]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.carousel123']],
            ], 200),
        ]);

        $service = app(WhatsAppService::class);
        $result = $service->sendCampaignTemplate(
            '9876543210',
            'Karan',
            $template,
            null,
            [
                'body' => ['customer_name' => 'Hey {customer_name}'],
                'carousel' => [
                    0 => [
                        'header_image_url' => 'https://dopestyle.in/img/card1.jpg',
                        'body' => ['1' => 'Oversized Hoodie', '2' => 'Rs 1299'],
                        'buttons' => [0 => ['1' => 'products/hoodie']],
                    ],
                    1 => [
                        'header_image_url' => 'https://dopestyle.in/vid/card2.mp4',
                        'buttons' => [0 => ['coupon_code' => 'WINTER20']],
                    ],
                ],
            ]
        );

        $this->assertTrue($result['success'], $result['error'] ?? 'Unknown error');
        $this->assertSame('wamid.carousel123', $result['message_id']);

        Http::assertSent(function ($request) {
            $data = $request->data();
            $components = $data['template']['components'] ?? [];
            $carousel = collect($components)->firstWhere('type', 'carousel');

            if (! $carousel || count($carousel['cards']) !== 2) {
                return false;
            }

            $card0 = $carousel['cards'][0];
            $card1 = $carousel['cards'][1];

            return $data['to'] === '919876543210'
                && $card0['card_index'] === 0
                && $card0['components'][0]['parameters'][0]['image']['link'] === 'https://dopestyle.in/img/card1.jpg'
                && $card0['components'][1]['parameters'][0]['text'] === 'Oversized Hoodie'
                && $card0['components'][1]['parameters'][1]['text'] === 'Rs 1299'
                && $card0['components'][2]['sub_type'] === 'url'
                && $card0['components'][2]['parameters'][0]['text'] === 'products/hoodie'
                && $card1['card_index'] === 1
                && $card1['components'][0]['parameters'][0]['type'] === 'video'
                && $card1['components'][0]['parameters'][0]['video']['link'] === 'https://dopestyle.in/vid/card2.mp4'
                && $card1['components'][1]['sub_type'] === 'copy_code'
                && $card1['components'][1]['parameters'][0]['coupon_code'] === 'WINTER20';
        });
    }

    public function test_carousel_card_with_missing_image_uses_fallback_without_crashing(): void
    {
        $this->enableWhatsApp();
        $template = $this->createCarouselTemplate();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.fallback']],
            ], 200),
        ]);

        $service = app(WhatsAppService::class);
        $result = $service->sendCampaignTemplate('9876543210', 'Karan', $template, null, []);

        $this->assertTrue($result['success'], $result['error'] ?? 'Unknown error');
        Http::assertSent(function ($request) {
            $carousel = collect($request->data()['template']['components'])->firstWhere('type', 'carousel');
            $link = $carousel['cards'][0]['components'][0]['parameters'][0]['image']['link'] ?? '';

            return str_contains($link, 'pwa-icon-512.png');
        });
    }

    public function test_carousel_store_uploads_card_images_and_preserves_urls(): void
    {
        $this->enableWhatsApp();
        $admin = User::factory()->create(['role' => 'admin']);
        $template = $this->createCarouselTemplate();

        $fakeImage = UploadedFile::fake()->image('card0.png', 400, 400);

        $response = $this->withoutMiddleware()->actingAs($admin)->post(route('admin.online-store.marketing.whatsapp.store'), [
            'name' => 'Carousel Winter Test',
            'template_id' => $template->id,
            'audience_type' => 'custom_numbers',
            'custom_numbers' => 'Karan: 9876543210',
            'schedule_type' => 'draft',
            'carousel_images' => [
                0 => $fakeImage,
            ],
            'variables' => [
                'body' => ['1' => '{customer_name}'],
                'carousel' => [
                    0 => [
                        'body' => ['1' => 'Hoodie', '2' => 'Rs 999'],
                        'buttons' => [0 => ['1' => 'hoodie']],
                    ],
                    1 => [
                        'header_image_url' => 'https://dopestyle.in/vid/drop.mp4',
                    ],
                ],
            ],
        ]);

        $response->assertRedirect();

        $campaign = WhatsappCampaign::first();
        $this->assertNotNull($campaign);
        $savedPath = $campaign->variable_mapping['carousel'][0]['header_image_url'] ?? '';
        $this->assertStringStartsWith('storage/whatsapp-campaigns/wa_camp_', $savedPath);
        $this->assertSame('https://dopestyle.in/vid/drop.mp4', $campaign->variable_mapping['carousel'][1]['header_image_url']);

        // Clean up uploaded test file
        if ($savedPath && file_exists(public_path($savedPath))) {
            @unlink(public_path($savedPath));
        }
    }
}
