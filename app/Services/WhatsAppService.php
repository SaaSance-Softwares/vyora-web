<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private $accessToken;

    private $phoneId;

    private $wabaId;

    private $enabled;

    private $apiVersion = 'v19.0';

    private $apiUrl = 'https://graph.facebook.com';

    public function __construct()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('theme_settings')) {
            return;
        }

        $this->enabled = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'enabled')->value('value') === '1';

        $rawToken = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_access_token')->value('value');
        $rawPhone = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_phone_id')->value('value');
        $rawWaba = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_business_account_id')->value('value');

        $this->accessToken = $rawToken ? Crypt::decryptString($rawToken) : null;
        $this->phoneId = $rawPhone ? Crypt::decryptString($rawPhone) : null;
        $this->wabaId = $rawWaba ? Crypt::decryptString($rawWaba) : null;
    }

    public function isEnabled(): bool
    {
        return $this->enabled && ! empty($this->accessToken) && ! empty($this->phoneId);
    }

    public function isWhatsAppOtpEnabled(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $raw = ThemeSetting::where('key', 'auth_fields')->value('value');
        $authFields = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);

        return ($authFields['phone']['auth_type'] ?? null) === 'whatsapp_otp';
    }

    /**
     * Get a configured template name for a specific event
     */
    public function getTemplateName(string $event): ?string
    {
        $key = "whatsapp_template_{$event}";
        $val = ThemeSetting::where('group', 'integration.whatsapp')->where('key', $key)->value('value');

        return $val ? Crypt::decryptString($val) : null;
    }

    /**
     * Send an automated template message
     */
    public function sendTemplate(string $to, string $templateName, string $languageCode = 'en_US', array $components = [])
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $to = $this->formatPhoneNumber($to);

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $languageCode],
            ],
        ];

        if (! empty($components)) {
            $payload['template']['components'] = $components;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->apiVersion}/{$this->phoneId}/messages", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $messageId = $data['messages'][0]['id'] ?? null;
                
                // Resolve template text with components before logging
                $resolvedBody = $templateName;
                $template = \App\Models\WhatsappTemplate::where('name', $templateName)->first();
                if ($template) {
                    $templateComponents = $template->components ?? [];
                    $templateText = '';
                    foreach ($templateComponents as $component) {
                        if (in_array($component['type'] ?? '', ['HEADER', 'BODY', 'FOOTER']) && !empty($component['text'])) {
                            $compText = $component['text'];
                            $compType = strtolower($component['type']);
                            
                            // Replace variables in this specific component
                            if (!empty($components)) {
                                foreach ($components as $comp) {
                                    if (($comp['type'] ?? '') === $compType && !empty($comp['parameters'])) {
                                        foreach ($comp['parameters'] as $index => $param) {
                                            if (($param['type'] ?? '') === 'text' && isset($param['text'])) {
                                                $placeholder = '{{' . ($index + 1) . '}}';
                                                $compText = str_replace($placeholder, $param['text'], $compText);
                                            }
                                        }
                                    }
                                }
                            }
                            $templateText .= $compText . "\n\n";
                        }
                    }
                    if (trim($templateText)) {
                        $resolvedBody = trim($templateText);
                    }
                }

                $this->logMessage($to, $resolvedBody, 'template', $messageId);

                return true;
            }

            Log::error('WhatsApp Template Error: '.$response->body());

            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Fetch all templates from Meta for the configured WABA ID
     */
    public function getTemplatesFromMeta()
    {
        if (! $this->enabled || empty($this->accessToken) || empty($this->wabaId)) {
            return ['error' => 'Integration disabled or missing WABA ID / Access Token.'];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->get("{$this->apiUrl}/{$this->apiVersion}/{$this->wabaId}/message_templates");

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('WhatsApp Get Templates Error: '.$response->body());

            return ['error' => 'Failed to fetch templates from Meta.'];
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Create a new template on Meta
     */
    public function createTemplateToMeta(array $data)
    {
        if (! $this->enabled || empty($this->accessToken) || empty($this->wabaId)) {
            return ['error' => 'Integration disabled or missing WABA ID / Access Token.'];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->apiVersion}/{$this->wabaId}/message_templates", $data);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::error('WhatsApp Create Template Error: '.$response->body());
            $errorData = $response->json();
            $msg = $errorData['error']['error_user_msg'] ?? $errorData['error']['message'] ?? 'Failed to create template on Meta.';

            return ['error' => $msg];
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Edit an existing template on Meta
     */
    public function editTemplateToMeta(string $templateId, array $data)
    {
        if (! $this->enabled || empty($this->accessToken) || empty($this->wabaId)) {
            return ['error' => 'Integration disabled or missing WABA ID / Access Token.'];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->apiVersion}/{$templateId}", $data);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::error('WhatsApp Edit Template Error: '.$response->body());
            $errorData = $response->json();
            $msg = $errorData['error']['error_user_msg'] ?? $errorData['error']['message'] ?? 'Failed to edit template on Meta.';

            return ['error' => $msg];
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Delete a template from Meta
     */
    public function deleteTemplateFromMeta(string $name)
    {
        if (! $this->enabled || empty($this->accessToken) || empty($this->wabaId)) {
            return ['error' => 'Integration disabled or missing WABA ID / Access Token.'];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->delete("{$this->apiUrl}/{$this->apiVersion}/{$this->wabaId}/message_templates", [
                    'name' => $name,
                ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::error('WhatsApp Delete Template Error: '.$response->body());
            $errorData = $response->json();
            $msg = $errorData['error']['error_user_msg'] ?? $errorData['error']['message'] ?? 'Failed to delete template on Meta.';

            return ['error' => $msg];
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Helper to send event-based WhatsApp templates
     */
    public function sendEventWhatsApp(string $event, $target)
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $templateName = $this->getTemplateName($event);
        if (! $templateName) {
            return false;
        }

        $template = \App\Models\WhatsappTemplate::where('name', $templateName)->first();
        $mapping = $template ? $template->variables_mapping : null;

        $phone = null;

        // Determine target phone
        if (in_array($event, ['confirmed', 'shipped', 'cancelled', 'abandoned_cart']) && $target instanceof Order) {
            $phone = $target->customer_phone ?? (($target->user && !empty($target->user->phone)) ? $target->user->phone : ($target->shipping_phone ?? $target->billing_phone));
        } elseif (in_array($event, ['account_created', 'password_updated']) && $target instanceof User) {
            $phone = $target->phone;
        }

        if (! $phone) {
            return false;
        }

        $components = [];

        if (!empty($mapping) && is_array($mapping)) {
            // Header
            if (isset($mapping['header']) && is_array($mapping['header'])) {
                $params = [];
                foreach ($mapping['header'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $target)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }
            // Body
            if (isset($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $target)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }
            // Buttons
            if (isset($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $varName) {
                        $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $target)];
                    }
                    if (!empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string)$btnIndex,
                            'parameters' => $params
                        ];
                    }
                }
            }
        } else {
            // Fallback for hardcoded old templates
            if (in_array($event, ['confirmed', 'shipped', 'cancelled']) && $target instanceof Order) {
                $components = [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $target->order_number],
                        ],
                    ],
                ];
            }
            if (in_array($event, ['account_created', 'password_updated']) && $target instanceof User) {
                $components = [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $target->first_name],
                        ],
                    ],
                ];
            }
        }

        return $this->sendTemplate($phone, $templateName, $template ? $template->language : 'en_US', $components);
    }

    /**
     * Send a free-form text message (requires 24h open window)
     */
    public function sendText(string $to, string $text)
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $to = $this->formatPhoneNumber($to);

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $text,
            ],
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->apiVersion}/{$this->phoneId}/messages", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $messageId = $data['messages'][0]['id'] ?? null;
                $this->logMessage($to, $text, 'text', $messageId);

                return true;
            }

            Log::error('WhatsApp Text Error: '.$response->body());

            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp API Exception: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Record the message in the local database
     */
    private function logMessage(string $to, string $body, string $type, ?string $messageId = null)
    {
        // Redact any OTP before saving it to the database for security
        if (stripos($body, 'is your verification code') !== false || 
            stripos($body, 'do not share this code') !== false || 
            stripos($body, 'login OTP') !== false ||
            stripos($body, 'OTP') !== false) {
            $body = preg_replace('/[0-9]{4,8}/', '******', $body);
        }

        $resolvedName = WhatsappConversation::resolveCustomerNameByPhone($to);

        $conversation = WhatsappConversation::firstOrCreate(
            ['phone_number' => $to],
            ['customer_name' => $resolvedName, 'last_message_at' => now()]
        );

        $updateData = ['last_message_at' => now()];
        if ($resolvedName && ! WhatsappConversation::isValidCustomerName($conversation->customer_name)) {
            $updateData['customer_name'] = $resolvedName;
        }
        $conversation->update($updateData);

        WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'type' => $type,
            'body' => $body,
            'message_id' => $messageId,
            'status' => 'sent',
        ]);
    }

    /**
     * Process an incoming message from the Webhook
     */
    public function processIncomingMessage(array $message, string $customerPhone, string $customerName)
    {
        $conversation = WhatsappConversation::firstOrCreate(
            ['phone_number' => $customerPhone],
            ['customer_name' => $customerName, 'last_message_at' => now()]
        );

        $conversation->update([
            'customer_name' => $customerName,
            'last_message_at' => now(),
        ]);

        $type = $message['type'] ?? 'text';
        $body = $message['text']['body'] ?? '[Media/Unsupported Type]';
        $messageId = $message['id'] ?? null;

        // Ensure we don't save duplicates from retries
        if ($messageId && WhatsappMessage::where('message_id', $messageId)->exists()) {
            return;
        }

        WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'type' => $type,
            'body' => $body,
            'message_id' => $messageId,
            'status' => 'delivered',
        ]);

        // Notify admins via SaaSance Push Relay
        try {
            $admins = User::whereIn('role', ['administrator', 'admin'])->get();
            $pushService = app(PushNotificationService::class);
            $displayName = $conversation->customer_name ?: $customerPhone;
            $preview = mb_substr((string) $body, 0, 140);

            foreach ($admins as $admin) {
                try {
                    $pushService->sendToUser(
                        $admin,
                        "Vyora WABA • {$displayName}",
                        $preview,
                        [
                            'type' => 'whatsapp_message',
                            'conversation_id' => (string) $conversation->id,
                            'phone' => (string) $customerPhone,
                            'sound' => 'default',
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::warning('WhatsApp push relay failed for admin ' . $admin->id . ': ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::error('WhatsApp incoming push notification error: ' . $e->getMessage());
        }
    }

    /**
     * Send an OTP for login/verification.
     */
    public function sendOtpWhatsApp(string $to, string $otp): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        // Fetch custom template name from Auth Settings
        $authFields = ThemeSetting::where('group', 'auth_settings')->where('key', 'auth_fields')->value('value');
        $templateName = 'user_verification_otp'; // Default fallback

        if ($authFields) {
            $decoded = json_decode($authFields, true);
            if (! empty($decoded['phone']['whatsapp_template'])) {
                $templateName = $decoded['phone']['whatsapp_template'];
            }
        }

        $template = \App\Models\WhatsappTemplate::where('name', $templateName)->first();
        $mapping = $template ? $template->variables_mapping : null;
        $components = [];

        if (!empty($mapping) && is_array($mapping)) {
            // Header
            if (isset($mapping['header']) && is_array($mapping['header'])) {
                $params = [];
                foreach ($mapping['header'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $otp)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }
            // Body
            if (isset($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $otp)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }
            // Buttons
            if (isset($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $varName) {
                        $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $otp)];
                    }
                    if (!empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string)$btnIndex,
                            'parameters' => $params
                        ];
                    }
                }
            }
        } else {
            // Fallback for non-authentication templates or unmapped templates
            $components = [
                [
                    'type' => 'body',
                    'parameters' => [
                        [
                            'type' => 'text',
                            'text' => $otp,
                        ],
                    ],
                ],
            ];
        }

        // Explicitly inject the button parameter for AUTHENTICATION templates if not already present
        if ($template && $template->category === 'AUTHENTICATION') {
            $hasButton = false;
            foreach ($components as $comp) {
                if ($comp['type'] === 'button') {
                    $hasButton = true;
                    break;
                }
            }
            if (!$hasButton) {
                $components[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => '0',
                    'parameters' => [
                        [
                            'type' => 'text',
                            'text' => $otp,
                        ],
                    ],
                ];
            }
        }

        return $this->sendTemplate($to, $templateName, $template ? $template->language : 'en_US', $components);
    }

    /**
     * Send dynamic WhatsApp template based on database linking.
     */
    public function sendDynamicWhatsApp(Order $order, \App\Models\WhatsappTemplate $template): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $order->loadMissing(['shippingAddress', 'user']);
        
        // Priority 1: Registered Account Phone Number (Protects gift recipients)
        // Priority 2: Shipping Phone Number (For Guest Checkouts)
        $phone = null;
        
        if ($order->user && !empty($order->user->phone)) {
            $phone = $order->user->phone;
        } elseif ($order->shippingAddress && !empty($order->shippingAddress->phone)) {
            $phone = $order->shippingAddress->phone;
        }

        if (! $phone) {
            return false;
        }

        // Clean formatting
        $phone = $this->formatPhoneNumber($phone);

        if (empty($phone)) {
            return false;
        }

        $mapping = $template->variables_mapping;
        $components = [];

        if (!empty($mapping) && is_array($mapping)) {
            // Header
            if (isset($mapping['header']) && is_array($mapping['header'])) {
                $params = [];
                foreach ($mapping['header'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $order)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }
            // Body
            if (isset($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $order)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }
            // Buttons
            if (isset($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $varName) {
                        $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $order)];
                    }
                    if (!empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string)$btnIndex,
                            'parameters' => $params
                        ];
                    }
                }
            }
        }

        return $this->sendTemplate($phone, $template->name, $template->language, $components);
    }

    /**
     * Send a template manually from the Admin WhatsApp Chat window using the template's actual language and resolved parameters.
     */
    public function sendConversationTemplate(WhatsappConversation $conversation, string $templateName, ?string $mediaUrl = null, ?string $mediaFilename = null): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $template = \App\Models\WhatsappTemplate::where('name', $templateName)->first();
        $language = $template && ! empty($template->language) ? $template->language : 'en_US';

        if (! $template) {
            return $this->sendTemplate($conversation->phone_number, $templateName, $language, []);
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $conversation->phone_number);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $user = User::whereNotNull('phone')
            ->where(function ($q) use ($digits, $last10) {
                $q->where('phone', $digits)->orWhere('phone', 'like', '%' . $last10);
            })
            ->orderBy('id', 'desc')
            ->first();

        $cart = $user
            ? \App\Models\Cart::with(['items.sku.product.categoryMasterImages', 'user'])
                ->where('user_id', $user->id)
                ->latest()
                ->first()
            : null;

        // If this is the abandoned_cart template and the user has an active cart with items, use sendAbandonedCartWhatsApp
        if ($template->name === 'abandoned_cart' && $cart && $cart->items->isNotEmpty()) {
            return $this->sendAbandonedCartWhatsApp($cart, $template);
        }

        $order = Order::with(['items', 'user', 'shippingAddress'])
            ->where(function ($q) use ($user, $digits, $last10) {
                if ($user) {
                    $q->where('user_id', $user->id)->orWhere('customer_phone', $digits)->orWhere('customer_phone', 'like', '%' . $last10);
                } else {
                    $q->where('customer_phone', $digits)->orWhere('customer_phone', 'like', '%' . $last10);
                }
            })
            ->latest()
            ->first();

        $customerName = $conversation->customer_name
            ?: ($user->name ?? ($order->customer_name ?? WhatsappConversation::resolveCustomerNameByPhone($conversation->phone_number) ?? 'Customer'));

        $resolveManualVar = function (string $varName) use ($cart, $order, $user, $customerName, $conversation): string {
            if ($cart && in_array($varName, ['product_name', 'cart_token'], true)) {
                $val = $this->resolveVariable($varName, $cart);
                if ($val !== '') {
                    return $val;
                }
            }
            if ($order && in_array($varName, ['order_number', 'order_total', 'product_names', 'tracking_number', 'tracking_url'], true)) {
                $val = $this->resolveVariable($varName, $order);
                if ($val !== '') {
                    return $val;
                }
            }
            return match ($varName) {
                'customer_name' => $customerName ?: 'Customer',
                'customer_email' => $user->email ?? ($order->customer_email ?? ''),
                'customer_phone' => $conversation->phone_number,
                'product_name', 'product_names' => ($order && $order->items->isNotEmpty()) ? $order->items->pluck('product_name')->implode(', ') : 'your selected items',
                'order_number' => $order->order_number ?? 'ORD-0000',
                'order_total' => $order && $order->total ? number_format($order->total, 2) : '0.00',
                'tracking_number' => $order->tracking_number ?? 'N/A',
                'tracking_url' => $order->tracking_url ?? url('/orders'),
                'cart_token' => $cart->cart_token ?? '',
                default => $customerName ?: 'Customer',
            };
        };

        $components = [];
        $mapping = $template->variables_mapping ?? [];

        // 1. Check if template has a media HEADER (IMAGE, VIDEO, DOCUMENT)
        $headerFormat = null;
        if (is_array($template->components)) {
            foreach ($template->components as $c) {
                if (($c['type'] ?? '') === 'HEADER' && in_array($c['format'] ?? '', ['IMAGE', 'VIDEO', 'DOCUMENT'], true)) {
                    $headerFormat = $c['format'];
                    break;
                }
            }
        }

        $hasMediaHeader = $headerFormat !== null;

        if ($headerFormat === 'IMAGE') {
            $imageUrl = $mediaUrl;
            if (! $imageUrl && $cart && $cart->items->isNotEmpty()) {
                $firstItem = $cart->items->first();
                if (! empty($firstItem->image)) {
                    $imageUrl = str_starts_with($firstItem->image, 'http') ? $firstItem->image : asset($firstItem->image);
                } elseif ($firstItem->sku && $firstItem->sku->product) {
                    $imgObj = $firstItem->sku->product->categoryMasterImages->first();
                    if ($imgObj) {
                        $imageUrl = $imgObj->image_url;
                    }
                }
            }

            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'image',
                        'image' => ['link' => $this->resolveWhatsAppImageUrl($imageUrl)],
                    ],
                ],
            ];
        } elseif ($headerFormat === 'VIDEO' && $mediaUrl) {
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'video',
                        'video' => ['link' => $mediaUrl],
                    ],
                ],
            ];
        } elseif ($headerFormat === 'DOCUMENT' && $mediaUrl) {
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'document',
                        'document' => [
                            'link' => $mediaUrl,
                            'filename' => $mediaFilename ?: 'document.pdf',
                        ],
                    ],
                ],
            ];
        }

        // 2. Build text/button parameters from variables_mapping or component {{n}} placeholders
        if (! empty($mapping) && is_array($mapping)) {
            if (! $hasMediaHeader && ! empty($mapping['header']) && is_array($mapping['header'])) {
                $params = [];
                foreach ($mapping['header'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => $resolveManualVar((string) $varName)];
                }
                if (! empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }

            if (! empty($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => $resolveManualVar((string) $varName)];
                }
                if (! empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }

            if (! empty($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $varName) {
                        $params[] = ['type' => 'text', 'text' => $resolveManualVar((string) $varName)];
                    }
                    if (! empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string) $btnIndex,
                            'parameters' => $params,
                        ];
                    }
                }
            }
        } elseif (is_array($template->components)) {
            // Fallback: inspect raw Meta components for {{1}}, {{2}} placeholders if variables_mapping was not saved
            foreach ($template->components as $c) {
                $cType = strtoupper($c['type'] ?? '');
                if (in_array($cType, ['HEADER', 'BODY'], true) && ! empty($c['text'])) {
                    if ($cType === 'HEADER' && $hasImageHeader) {
                        continue;
                    }
                    if (preg_match_all('/\{\{(\d+)\}\}/', $c['text'], $matches)) {
                        $count = count(array_unique($matches[1]));
                        $params = [];
                        for ($i = 1; $i <= $count; $i++) {
                            $params[] = ['type' => 'text', 'text' => $i === 1 ? $customerName : 'Dope Style'];
                        }
                        $components[] = ['type' => strtolower($cType), 'parameters' => $params];
                    }
                }
            }
        }

        return $this->sendTemplate($conversation->phone_number, $template->name, $language, $components);
    }

    public function sendAbandonedCartWhatsApp(\App\Models\Cart $cart, \App\Models\WhatsappTemplate $template): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $phone = $cart->user ? $cart->user->phone : null;
        if (! $phone) {
            return false;
        }

        $mapping = $template->variables_mapping ?? [];
        $components = [];

        // 1. Automatically inject Image Header if the template defines one
        $hasImageHeader = false;
        if (is_array($template->components)) {
            foreach ($template->components as $c) {
                if (isset($c['type']) && $c['type'] === 'HEADER' && isset($c['format']) && $c['format'] === 'IMAGE') {
                    $hasImageHeader = true;
                    break;
                }
            }
        }

        if ($hasImageHeader) {
            // Find the first product image in the cart
            $cart->loadMissing(['items.sku.product.categoryMasterImages']);
            $firstItem = $cart->items->first();
            $imageUrl = null;
            
            if ($firstItem) {
                if (!empty($firstItem->image)) {
                    // Use the specific image context captured when the user added to cart (e.g. from a specific category)
                    $imageUrl = $firstItem->image;
                    // Ensure it's a full URL
                    if (!str_starts_with($imageUrl, 'http')) {
                        $imageUrl = asset($imageUrl);
                    }
                } else if ($firstItem->sku && $firstItem->sku->product) {
                    $imageObj = $firstItem->sku->product->categoryMasterImages->first();
                    if ($imageObj) {
                        $imageUrl = $imageObj->image_url;
                    }
                }
            }
            
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'image',
                        'image' => [
                            'link' => $this->resolveWhatsAppImageUrl($imageUrl)
                        ]
                    ]
                ]
            ];
        }

        // 2. Handle Text variables (if mapped)
        if (!empty($mapping) && is_array($mapping)) {
            // Header Text (if it's not an image)
            if (isset($mapping['header']) && is_array($mapping['header']) && !$hasImageHeader) {
                $params = [];
                foreach ($mapping['header'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $cart)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }
            // Body
            if (isset($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $varName) {
                    $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $cart)];
                }
                if (!empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }
            // Buttons
            if (isset($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $varName) {
                        $params[] = ['type' => 'text', 'text' => (string) $this->resolveVariable($varName, $cart)];
                    }
                    if (!empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string)$btnIndex,
                            'parameters' => $params
                        ];
                    }
                }
            }
        }

        return $this->sendTemplate($phone, $template->name, $template->language, $components);
    }

    /**
     * Send a WhatsApp review request with a strict single-use token link for a delivered order (Online or POS).
     */
    public function sendOrderReviewWhatsApp(Order $order, string $token, ?\App\Models\WhatsappTemplate $template = null): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $order->loadMissing(['user', 'shippingAddress', 'items.product']);

        if ($order->user) {
            $prefs = is_array($order->user->marketing_preferences) ? $order->user->marketing_preferences : [];
            if ($order->user->has_consented_to_marketing === false || ($prefs['whatsapp'] ?? true) === false) {
                return false;
            }
        }

        $phone = $order->customer_phone
            ?? $order->user?->phone
            ?? $order->shippingAddress?->phone;

        if (! $phone) {
            return false;
        }

        if (! $template) {
            $templateName = ThemeSetting::where('group', 'integration.whatsapp')->where('key', 'whatsapp_review_template')->value('value')
                ?? 'product_review_request';
            $template = \App\Models\WhatsappTemplate::where('name', $templateName)->first();
        }

        if (! $template) {
            return false;
        }

        $customerName = $order->user?->name
            ?? $order->customer_name
            ?? $order->shippingAddress?->name
            ?? 'Customer';

        $firstItemName = $order->items->first()?->product_name
            ?? $order->items->first()?->product?->name
            ?? ('Order #' . $order->order_number);

        $components = [];
        $hasBodyVars = false;
        $hasUrlButton = false;

        if (is_array($template->components)) {
            foreach ($template->components as $c) {
                $type = strtoupper((string) ($c['type'] ?? ''));
                if ($type === 'BODY' && str_contains((string) ($c['text'] ?? ''), '{{1}}')) {
                    $hasBodyVars = true;
                }
                if ($type === 'BUTTONS' && is_array($c['buttons'] ?? null)) {
                    foreach ($c['buttons'] as $btnIndex => $btn) {
                        if (strtoupper((string) ($btn['type'] ?? '')) === 'URL' && str_contains((string) ($btn['url'] ?? ''), '{{1}}')) {
                            $hasUrlButton = true;
                            $components[] = [
                                'type' => 'button',
                                'sub_type' => 'url',
                                'index' => (string) $btnIndex,
                                'parameters' => [
                                    ['type' => 'text', 'text' => $token],
                                ],
                            ];
                        }
                    }
                }
            }
        }

        if ($hasBodyVars) {
            $bodyParams = [
                ['type' => 'text', 'text' => (string) $customerName],
            ];
            if (is_array($template->components)) {
                foreach ($template->components as $c) {
                    if (strtoupper((string) ($c['type'] ?? '')) === 'BODY' && str_contains((string) ($c['text'] ?? ''), '{{2}}')) {
                        $bodyParams[] = ['type' => 'text', 'text' => (string) $firstItemName];
                        break;
                    }
                }
            }
            array_unshift($components, [
                'type' => 'body',
                'parameters' => $bodyParams,
            ]);
        }

        // If template has no dynamic URL button placeholder, ensure review URL is still passed if body has {{2}}
        unset($hasUrlButton);

        return (bool) $this->sendTemplate($phone, $template->name, $template->language ?? 'en_US', $components);
    }

    /**
     * Send a promotional campaign template to a single recipient and return detailed status + Meta message_id.
     */
    public function sendCampaignTemplate(
        string $to,
        string $customerName,
        \App\Models\WhatsappTemplate $template,
        ?string $headerImagePath = null,
        array $customVariableValues = []
    ): array {
        if (! $this->isEnabled()) {
            return ['success' => false, 'error' => 'WhatsApp integration is disabled or not configured.'];
        }

        $formattedPhone = $this->formatPhoneNumber($to);
        if (strlen($formattedPhone) === 10) {
            $formattedPhone = '91' . $formattedPhone;
        }

        if (empty($formattedPhone)) {
            return ['success' => false, 'error' => 'Invalid phone number.'];
        }

        $language = ! empty($template->language) ? $template->language : 'en_US';
        $mapping = $template->variables_mapping ?? [];
        $components = [];

        $hasImageHeader = false;
        if (is_array($template->components)) {
            foreach ($template->components as $c) {
                if (($c['type'] ?? '') === 'HEADER' && ($c['format'] ?? '') === 'IMAGE') {
                    $hasImageHeader = true;
                    break;
                }
            }
        }

        if ($hasImageHeader) {
            $imageUrl = null;
            if (! empty($headerImagePath)) {
                $imageUrl = str_starts_with($headerImagePath, 'http') ? $headerImagePath : asset($headerImagePath);
            }

            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'image',
                        'image' => [
                            'link' => $this->resolveWhatsAppImageUrl($imageUrl),
                        ],
                    ],
                ],
            ];
        }

        $resolveCampaignVar = function (string $varName, ?string $customOverride = null) use ($customerName, $formattedPhone): string {
            if ($customOverride !== null && trim($customOverride) !== '') {
                return str_replace(
                    ['{customer_name}', '{customer_phone}'],
                    [$customerName ?: 'Customer', $formattedPhone],
                    trim($customOverride)
                );
            }

            return match ($varName) {
                'customer_name' => $customerName ?: 'Customer',
                'customer_phone' => $formattedPhone,
                'product_name', 'product_names' => 'our latest collection',
                'order_number' => 'N/A',
                'order_total' => '0.00',
                default => $varName,
            };
        };

        if (! empty($mapping) && is_array($mapping)) {
            if (! $hasImageHeader && ! empty($mapping['header']) && is_array($mapping['header'])) {
                $params = [];
                foreach ($mapping['header'] as $idx => $varName) {
                    $override = $customVariableValues['header'][$varName] ?? $customVariableValues['header'][$idx] ?? null;
                    $params[] = ['type' => 'text', 'text' => $resolveCampaignVar((string) $varName, $override)];
                }
                if (! empty($params)) {
                    $components[] = ['type' => 'header', 'parameters' => $params];
                }
            }

            if (! empty($mapping['body']) && is_array($mapping['body'])) {
                $params = [];
                foreach ($mapping['body'] as $idx => $varName) {
                    $override = $customVariableValues['body'][$varName] ?? $customVariableValues['body'][$idx] ?? null;
                    $params[] = ['type' => 'text', 'text' => $resolveCampaignVar((string) $varName, $override)];
                }
                if (! empty($params)) {
                    $components[] = ['type' => 'body', 'parameters' => $params];
                }
            }

            if (! empty($mapping['buttons']) && is_array($mapping['buttons'])) {
                foreach ($mapping['buttons'] as $btnIndex => $vars) {
                    $params = [];
                    foreach ($vars as $vIdx => $varName) {
                        $override = $customVariableValues['buttons'][$btnIndex][$varName]
                            ?? $customVariableValues['buttons'][$btnIndex][$vIdx]
                            ?? $customVariableValues['buttons'][$btnIndex]
                            ?? null;
                        if (is_array($override)) {
                            $override = reset($override) ?: null;
                        }
                        $params[] = ['type' => 'text', 'text' => $resolveCampaignVar((string) $varName, is_string($override) ? $override : null)];
                    }
                    if (! empty($params)) {
                        $components[] = [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => (string) $btnIndex,
                            'parameters' => $params,
                        ];
                    }
                }
            }
        } elseif (is_array($template->components)) {
            // Inspect raw Meta components for {{1}}, {{2}} placeholders
            foreach ($template->components as $c) {
                $cType = strtoupper($c['type'] ?? '');
                if (in_array($cType, ['HEADER', 'BODY'], true) && ! empty($c['text'])) {
                    if ($cType === 'HEADER' && $hasImageHeader) {
                        continue;
                    }
                    if (preg_match_all('/\{\{(\d+)\}\}/', $c['text'], $matches)) {
                        $indices = array_unique($matches[1]);
                        sort($indices, SORT_NUMERIC);
                        $params = [];
                        foreach ($indices as $num) {
                            $secKey = strtolower($cType);
                            $override = $customVariableValues[$secKey][$num] ?? $customVariableValues[$secKey][(string) $num] ?? null;
                            $defaultVal = ((int) $num === 1) ? ($customerName ?: 'Customer') : 'Dope Style';
                            $val = ($override !== null && trim((string) $override) !== '')
                                ? str_replace(['{customer_name}', '{customer_phone}'], [$customerName ?: 'Customer', $formattedPhone], trim((string) $override))
                                : $defaultVal;
                            $params[] = ['type' => 'text', 'text' => $val];
                        }
                        $components[] = ['type' => strtolower($cType), 'parameters' => $params];
                    }
                } elseif ($cType === 'BUTTONS' && ! empty($c['buttons']) && is_array($c['buttons'])) {
                    foreach ($c['buttons'] as $btnIdx => $btn) {
                        if (($btn['type'] ?? '') === 'URL' && ! empty($btn['url']) && preg_match('/\{\{\d+\}\}/', $btn['url'])) {
                            $override = $customVariableValues['buttons'][$btnIdx]['1']
                                ?? $customVariableValues['buttons'][$btnIdx][0]
                                ?? (is_string($customVariableValues['buttons'][$btnIdx] ?? null) ? $customVariableValues['buttons'][$btnIdx] : '');
                            $components[] = [
                                'type' => 'button',
                                'sub_type' => 'url',
                                'index' => (string) $btnIdx,
                                'parameters' => [
                                    ['type' => 'text', 'text' => trim((string) $override)],
                                ],
                            ];
                        } elseif (($btn['type'] ?? '') === 'COPY_CODE') {
                            $couponCode = $customVariableValues['buttons'][$btnIdx]['coupon_code']
                                ?? (is_string($customVariableValues['buttons'][$btnIdx] ?? null) ? $customVariableValues['buttons'][$btnIdx] : 'DOPE10');
                            $components[] = [
                                'type' => 'button',
                                'sub_type' => 'copy_code',
                                'index' => (string) $btnIdx,
                                'parameters' => [
                                    ['type' => 'coupon_code', 'coupon_code' => substr(trim((string) $couponCode), 0, 15)],
                                ],
                            ];
                        }
                    }
                }
            }
        }

        // Process CAROUSEL component if present on the template
        if (is_array($template->components)) {
            foreach ($template->components as $c) {
                if (strtoupper($c['type'] ?? '') !== 'CAROUSEL' || empty($c['cards']) || ! is_array($c['cards'])) {
                    continue;
                }

                $carouselCards = [];
                foreach ($c['cards'] as $cardIdx => $card) {
                    $cardInput = $customVariableValues['carousel'][$cardIdx] ?? [];
                    $cardComponents = [];

                    foreach ($card['components'] ?? [] as $cc) {
                        $ccType = strtoupper($cc['type'] ?? '');
                        $ccFormat = strtoupper($cc['format'] ?? '');

                        if ($ccType === 'HEADER' && $ccFormat === 'IMAGE') {
                            $cardImg = $cardInput['header_image_url'] ?? null;
                            $cardImgUrl = ! empty($cardImg)
                                ? (str_starts_with($cardImg, 'http') ? $cardImg : asset($cardImg))
                                : null;

                            $cardComponents[] = [
                                'type' => 'header',
                                'parameters' => [
                                    [
                                        'type' => 'image',
                                        'image' => [
                                            'link' => $this->resolveWhatsAppImageUrl($cardImgUrl),
                                        ],
                                    ],
                                ],
                            ];
                        } elseif ($ccType === 'HEADER' && $ccFormat === 'VIDEO' && ! empty($cardInput['header_image_url'])) {
                            $vidUrl = str_starts_with($cardInput['header_image_url'], 'http')
                                ? $cardInput['header_image_url']
                                : asset($cardInput['header_image_url']);

                            $cardComponents[] = [
                                'type' => 'header',
                                'parameters' => [
                                    [
                                        'type' => 'video',
                                        'video' => ['link' => $vidUrl],
                                    ],
                                ],
                            ];
                        } elseif ($ccType === 'BODY' && ! empty($cc['text'])) {
                            if (preg_match_all('/\{\{(\d+)\}\}/', $cc['text'], $matches)) {
                                $indices = array_unique($matches[1]);
                                sort($indices, SORT_NUMERIC);
                                $params = [];
                                foreach ($indices as $num) {
                                    $override = $cardInput['body'][$num] ?? $cardInput['body'][(string) $num] ?? null;
                                    $defaultVal = ((int) $num === 1) ? ($customerName ?: 'Customer') : 'Dope Style';
                                    $val = ($override !== null && trim((string) $override) !== '')
                                        ? str_replace(['{customer_name}', '{customer_phone}'], [$customerName ?: 'Customer', $formattedPhone], trim((string) $override))
                                        : $defaultVal;
                                    $params[] = ['type' => 'text', 'text' => $val];
                                }
                                $cardComponents[] = ['type' => 'body', 'parameters' => $params];
                            }
                        } elseif ($ccType === 'BUTTONS' && ! empty($cc['buttons']) && is_array($cc['buttons'])) {
                            foreach ($cc['buttons'] as $btnIdx => $btn) {
                                if (($btn['type'] ?? '') === 'URL' && ! empty($btn['url']) && preg_match('/\{\{\d+\}\}/', $btn['url'])) {
                                    $override = $cardInput['buttons'][$btnIdx]['1']
                                        ?? $cardInput['buttons'][$btnIdx][0]
                                        ?? (is_string($cardInput['buttons'][$btnIdx] ?? null) ? $cardInput['buttons'][$btnIdx] : '');
                                    $cardComponents[] = [
                                        'type' => 'button',
                                        'sub_type' => 'url',
                                        'index' => (string) $btnIdx,
                                        'parameters' => [
                                            ['type' => 'text', 'text' => trim((string) $override)],
                                        ],
                                    ];
                                } elseif (($btn['type'] ?? '') === 'COPY_CODE') {
                                    $couponCode = $cardInput['buttons'][$btnIdx]['coupon_code']
                                        ?? (is_string($cardInput['buttons'][$btnIdx] ?? null) ? $cardInput['buttons'][$btnIdx] : 'DOPE10');
                                    $cardComponents[] = [
                                        'type' => 'button',
                                        'sub_type' => 'copy_code',
                                        'index' => (string) $btnIdx,
                                        'parameters' => [
                                            ['type' => 'coupon_code', 'coupon_code' => substr(trim((string) $couponCode), 0, 15)],
                                        ],
                                    ];
                                }
                            }
                        }
                    }

                    $carouselCards[] = [
                        'card_index' => (int) $cardIdx,
                        'components' => $cardComponents,
                    ];
                }

                if (! empty($carouselCards)) {
                    $components[] = [
                        'type' => 'carousel',
                        'cards' => $carouselCards,
                    ];
                }
            }
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $formattedPhone,
            'type' => 'template',
            'template' => [
                'name' => $template->name,
                'language' => ['code' => $language],
            ],
        ];

        if (! empty($components)) {
            $payload['template']['components'] = $components;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post("{$this->apiUrl}/{$this->apiVersion}/{$this->phoneId}/messages", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $messageId = $data['messages'][0]['id'] ?? null;

                // Log resolved message into conversation history
                $resolvedBody = $template->name;
                $templateComponents = $template->components ?? [];
                $templateText = '';
                foreach ($templateComponents as $component) {
                    if (in_array($component['type'] ?? '', ['HEADER', 'BODY', 'FOOTER']) && ! empty($component['text'])) {
                        $compText = $component['text'];
                        $compType = strtolower($component['type']);
                        foreach ($components as $comp) {
                            if (($comp['type'] ?? '') === $compType && ! empty($comp['parameters'])) {
                                foreach ($comp['parameters'] as $index => $param) {
                                    if (($param['type'] ?? '') === 'text' && isset($param['text'])) {
                                        $placeholder = '{{' . ($index + 1) . '}}';
                                        $compText = str_replace($placeholder, $param['text'], $compText);
                                    }
                                }
                            }
                        }
                        $templateText .= $compText . "\n\n";
                    }
                }
                if (trim($templateText)) {
                    $resolvedBody = trim($templateText);
                }

                $this->logMessage($formattedPhone, $resolvedBody, 'template', $messageId);

                return [
                    'success' => true,
                    'message_id' => $messageId,
                ];
            }

            $errJson = $response->json();
            $errMsg = $errJson['error']['error_data']['details']
                ?? $errJson['error']['error_user_msg']
                ?? $errJson['error']['message']
                ?? $response->body();

            Log::error('WhatsApp Campaign Send Error: ' . $response->body());

            return [
                'success' => false,
                'error' => $errMsg,
            ];
        } catch (\Exception $e) {
            Log::error('WhatsApp Campaign Exception: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function resolveWhatsAppImageUrl(?string $imageUrl): string
    {
        // Fallback image if product has no image
        if (! $imageUrl) {
            $imageUrl = asset('pwa-icon-512.png'); // generic fallback
        }

        // Meta WhatsApp API strictly blocks .webp images. Convert to .jpg on the fly and cache it.
        if (str_ends_with(strtolower($imageUrl), '.webp')) {
            $filename = md5($imageUrl) . '.jpg';
            $waCachePath = public_path('storage/wa-cache');
            if (! file_exists($waCachePath)) {
                @mkdir($waCachePath, 0755, true);
            }

            $localPath = $waCachePath . '/' . $filename;

            if (! file_exists($localPath)) {
                try {
                    // We must fetch it and convert it. Encode spaces to %20 to prevent 400 Bad Request.
                    $fetchUrl = str_replace(' ', '%20', $imageUrl);
                    $contents = file_get_contents($fetchUrl);
                    if ($contents) {
                        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
                        $img = $manager->read($contents);
                        $img->toJpeg(90)->save($localPath);
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to convert WebP for WhatsApp: ' . $e->getMessage());
                }
            }

            if (file_exists($localPath)) {
                $imageUrl = asset('storage/wa-cache/' . $filename);
            } else {
                // Ultimate fallback if conversion fails
                $imageUrl = asset('pwa-icon-512.png');
            }
        }

        return $imageUrl;
    }

    private function formatPhoneNumber(string $number): string
    {
        // Remove everything except numbers
        $number = preg_replace('/[^0-9]/', '', $number);
        // Meta expects the country code without the + or 00
        if (str_starts_with($number, '00')) {
            $number = substr($number, 2);
        }

        return $number;
    }

    private function resolveVariable(string $varName, $target): string
    {
        if ($target instanceof Order) {
            switch ($varName) {
                case 'customer_name':
                    return $target->customer_name ?? $target->billing_first_name ?? ($target->user->name ?? 'Customer');
                case 'order_number':
                    return $target->order_number ?? '';
                case 'order_total':
                    return $target->total ? number_format($target->total, 2) : '';
                case 'product_names':
                    if ($target->items && $target->items->count() > 0) {
                        return $target->items->pluck('product_name')->implode(', ');
                    }
                    return 'Products';
                case 'tracking_number':
                    return $target->tracking_number ?? 'N/A';
                case 'tracking_url':
                    return $target->tracking_url ?? 'N/A';
            }
        } elseif ($target instanceof \App\Models\Cart) {
            switch ($varName) {
                case 'customer_name':
                    return $target->user ? ($target->user->first_name ?? $target->user->name ?? 'Customer') : 'Customer';
                case 'product_name':
                    $target->loadMissing(['items.sku.product']);
                    $firstItem = $target->items->first();
                    return $firstItem && $firstItem->sku && $firstItem->sku->product ? $firstItem->sku->product->name : 'Items';
                case 'cart_token':
                    return $target->cart_token ?? '';
            }
        } elseif ($target instanceof User) {
            switch ($varName) {
                case 'customer_name':
                    return $target->first_name ?? 'Customer';
                case 'customer_email':
                    return $target->email ?? '';
                case 'customer_phone':
                    return $target->phone ?? '';
            }
        } elseif (is_string($target)) {
            // For OTP
            if ($varName === 'otp') {
                return $target;
            }
        }

        return '';
    }
}
