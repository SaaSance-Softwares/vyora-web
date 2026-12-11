<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class MobileWhatsAppApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->string('phone')->nullable();
            $table->string('role')->default('user');
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('theme_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->nullable();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('customer_name')->nullable();
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number')->unique();
            $table->string('customer_name')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->string('direction');
            $table->string('type')->default('text');
            $table->text('body')->nullable();
            $table->string('status')->default('sent');
            $table->string('message_id')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('meta_id')->nullable();
            $table->string('name');
            $table->string('language')->default('en_US');
            $table->string('status')->default('APPROVED');
            $table->string('category')->nullable();
            $table->json('components')->nullable();
            $table->json('variables_mapping')->nullable();
            $table->timestamps();
        });
    }

    public function test_mobile_whatsapp_inbox_customers_templates_and_media_send(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@dopestyle.in',
            'phone' => '9999999999',
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'phone' => '9876543210',
            'role' => 'user',
        ]);

        Sanctum::actingAs($admin);

        // 1. Customer search only returns role=user
        $custResp = $this->getJson('/api/mobile/whatsapp/customers?all=1');
        $custResp->assertStatus(200)
            ->assertJsonCount(1, 'customers')
            ->assertJsonPath('customers.0.name', 'Aarav Sharma');

        // 2. Start conversation for customer
        $startResp = $this->postJson('/api/mobile/whatsapp/conversations/start', [
            'customer_id' => $customer->id,
        ]);
        $startResp->assertStatus(200)
            ->assertJsonPath('conversation.phone_number', '9876543210');

        $convoId = $startResp->json('conversation.id');
        $convo = WhatsappConversation::findOrFail($convoId);

        WhatsappMessage::create([
            'conversation_id' => $convo->id,
            'direction' => 'inbound',
            'type' => 'text',
            'body' => 'Hi, is Light Pink hoodie in stock?',
            'status' => 'delivered',
        ]);

        // 3. Unread count & conversations list
        $this->getJson('/api/mobile/whatsapp/unread-count')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1);

        $this->getJson('/api/mobile/whatsapp/conversations?search=Aarav')
            ->assertStatus(200)
            ->assertJsonCount(1, 'conversations')
            ->assertJsonPath('unread_total', 1);

        // 4. Fetching messages marks inbound as read
        $this->getJson("/api/mobile/whatsapp/conversations/{$convo->id}/messages")
            ->assertStatus(200)
            ->assertJsonPath('conversation.customer_name', 'Aarav Sharma')
            ->assertJsonCount(1, 'messages');

        $this->getJson('/api/mobile/whatsapp/unread-count')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);

        // 5. Templates list exposes requires_media & header_format
        WhatsappTemplate::create([
            'name' => 'catalog_pdf_promo',
            'language' => 'en_US',
            'status' => 'APPROVED',
            'category' => 'MARKETING',
            'components' => [
                ['type' => 'HEADER', 'format' => 'DOCUMENT'],
                ['type' => 'BODY', 'text' => 'Check out our new lookbook!'],
            ],
        ]);

        $this->getJson('/api/mobile/whatsapp/templates')
            ->assertStatus(200)
            ->assertJsonPath('templates.0.name', 'catalog_pdf_promo')
            ->assertJsonPath('templates.0.header_format', 'DOCUMENT')
            ->assertJsonPath('templates.0.requires_media', true);

        // 6. Sending template with PDF upload forwards mediaUrl + filename to WhatsAppService
        Storage::fake('public');
        $mockService = Mockery::mock(WhatsAppService::class);
        $mockService->shouldReceive('sendConversationTemplate')
            ->once()
            ->withArgs(function ($argConvo, $tplName, $mediaUrl, $mediaFilename) use ($convo) {
                return $argConvo->id === $convo->id
                    && $tplName === 'catalog_pdf_promo'
                    && is_string($mediaUrl) && str_contains($mediaUrl, 'whatsapp/mobile-media/')
                    && $mediaFilename === 'lookbook.pdf';
            })
            ->andReturn(true);
        $this->app->instance(WhatsAppService::class, $mockService);

        $pdf = UploadedFile::fake()->create('lookbook.pdf', 120, 'application/pdf');
        $this->post("/api/mobile/whatsapp/conversations/{$convo->id}/send-template", [
            'template_name' => 'catalog_pdf_promo',
            'media' => $pdf,
        ])->assertStatus(200)->assertJsonPath('success', true);
    }
}
