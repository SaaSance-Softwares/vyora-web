<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    public function conversations(Request $request)
    {
        $query = WhatsappConversation::withCount(['messages' => function ($q) {
            $q->where('direction', 'inbound')->where('status', '!=', 'read');
        }])->orderBy('last_message_at', 'desc');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $conversations = $query->get();
        WhatsappConversation::enrichConversations($conversations);

        $unreadTotal = WhatsappMessage::where('direction', 'inbound')
            ->where('status', '!=', 'read')
            ->count();

        return response()->json([
            'conversations' => $conversations,
            'unread_total' => $unreadTotal,
        ]);
    }

    public function messages(WhatsappConversation $conversation)
    {
        $conversation->messages()
            ->where('direction', 'inbound')
            ->where('status', '!=', 'read')
            ->update(['status' => 'read']);

        $messages = $conversation->messages()->orderBy('created_at', 'asc')->get();
        $templates = WhatsappTemplate::get()->keyBy('name');
        $otpTemplateName = ThemeSetting::where('group', 'auth')->where('key', 'whatsapp_template')->value('value') ?? 'user_verification_otp';

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'customer_name' => $conversation->customer_name ?: 'Customer',
                'phone_number' => $conversation->phone_number,
            ],
            'messages' => $messages->map(function ($msg) use ($templates, $otpTemplateName) {
                $body = $msg->body;

                if ($msg->type === 'template' && (
                    $msg->body === $otpTemplateName ||
                    stripos($msg->body, 'is your verification code') !== false ||
                    stripos($msg->body, 'do not share this code') !== false ||
                    stripos($msg->body, 'login OTP') !== false
                )) {
                    return [
                        'id' => $msg->id,
                        'direction' => $msg->direction,
                        'type' => 'template',
                        'body' => '🔒 Authentication OTP message sent (hidden for security)',
                        'status' => $msg->status,
                        'created_at' => $msg->created_at->format('M d, H:i'),
                    ];
                }

                if ($msg->type === 'template' && isset($templates[$msg->body])) {
                    $components = $templates[$msg->body]->components ?? [];
                    $templateText = '';
                    foreach ($components as $component) {
                        if (in_array($component['type'] ?? '', ['HEADER', 'BODY', 'FOOTER'], true) && ! empty($component['text'])) {
                            $templateText .= $component['text'] . "\n\n";
                        }
                    }
                    if (trim($templateText)) {
                        $body = trim($templateText);
                    }
                }

                if ($msg->type === 'template') {
                    $body = preg_replace('/\{\{\d+\}\}/', '[Variable]', $body);
                }

                return [
                    'id' => $msg->id,
                    'direction' => $msg->direction,
                    'type' => $msg->type,
                    'body' => $body,
                    'status' => $msg->status,
                    'created_at' => $msg->created_at->format('M d, H:i'),
                ];
            })->values(),
        ]);
    }

    public function sendMessage(Request $request, WhatsappConversation $conversation, WhatsAppService $service)
    {
        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if ($service->sendText($conversation->phone_number, $request->message)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'error' => 'Failed to send message.'], 500);
    }

    public function templates()
    {
        $templates = WhatsappTemplate::where('status', 'APPROVED')
            ->orderBy('name')
            ->get()
            ->map(function ($tpl) {
                $headerFormat = 'NONE';
                $bodyText = '';

                foreach (($tpl->components ?? []) as $component) {
                    $type = $component['type'] ?? '';
                    if ($type === 'HEADER') {
                        $headerFormat = strtoupper((string) ($component['format'] ?? 'NONE'));
                    } elseif ($type === 'BODY' && ! empty($component['text'])) {
                        $bodyText = $component['text'];
                    }
                }

                return [
                    'id' => $tpl->id,
                    'name' => $tpl->name,
                    'language' => $tpl->language,
                    'category' => $tpl->category,
                    'header_format' => $headerFormat,
                    'requires_media' => in_array($headerFormat, ['IMAGE', 'VIDEO', 'DOCUMENT'], true),
                    'body_text' => $bodyText,
                ];
            })
            ->values();

        return response()->json(['templates' => $templates]);
    }

    public function sendTemplate(Request $request, WhatsappConversation $conversation, WhatsAppService $service)
    {
        $request->validate([
            'template_name' => 'required|string|max:255',
            'media' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4,mov,pdf|max:16384',
        ]);

        $mediaUrl = null;
        $mediaFilename = null;

        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mediaFilename = $file->getClientOriginalName();
            $path = $file->store('whatsapp/mobile-media', 'public');
            $mediaUrl = asset('storage/' . $path);
        }

        if ($service->sendConversationTemplate($conversation, $request->template_name, $mediaUrl, $mediaFilename)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'error' => 'Failed to send template.'], 500);
    }

    public function searchCustomers(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $fetchAll = $request->query('all') == '1';

        if (! $fetchAll && strlen($query) < 2) {
            return response()->json(['customers' => []]);
        }

        $customersQuery = User::where('role', 'user')
            ->whereNotNull('phone');

        if (! $fetchAll && $query !== '') {
            $customersQuery->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('phone', 'like', "%{$query}%");
            });
        }

        $customers = $customersQuery->select('id', 'name', 'phone')
            ->orderBy('id', 'desc')
            ->limit($fetchAll ? 50 : 15)
            ->get()
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
            ])
            ->values();

        return response()->json(['customers' => $customers]);
    }

    public function startConversation(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|integer|exists:users,id',
            'phone' => 'required_without:customer_id|string|max:255',
            'name' => 'required_without:customer_id|string|max:255',
        ]);

        if ($request->filled('customer_id')) {
            $customer = User::where('role', 'user')
                ->whereNotNull('phone')
                ->findOrFail($request->integer('customer_id'));
            $rawPhone = $customer->phone;
            $name = $customer->name;
        } else {
            $rawPhone = $request->input('phone');
            $name = $request->input('name');
        }

        $phone = preg_replace('/[^0-9]/', '', (string) $rawPhone);

        $conversation = WhatsappConversation::firstOrCreate(
            ['phone_number' => $phone],
            ['customer_name' => $name, 'last_message_at' => now()]
        );

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'customer_name' => $conversation->customer_name ?: $name,
                'phone_number' => $conversation->phone_number,
            ],
        ]);
    }

    public function unreadCount()
    {
        $count = WhatsappMessage::where('direction', 'inbound')
            ->where('status', '!=', 'read')
            ->count();

        return response()->json(['unread_count' => $count]);
    }
}
