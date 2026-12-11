<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsappCampaign;
use App\Models\WhatsappCampaignRecipient;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class WhatsAppMarketingController extends Controller
{
    /**
     * Base query for DPDP-compliant WhatsApp Marketing opted-in customers.
     */
    private function dpdpOptedInUsersQuery(): Builder
    {
        return User::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->where(function (Builder $q) {
                $q->where('marketing_preferences->whatsapp', true)
                    ->orWhere('marketing_preferences->whatsapp', '1')
                    ->orWhere('marketing_preferences->whatsapp', 1)
                    ->orWhere(function (Builder $sub) {
                        $sub->where('has_consented_to_marketing', true)
                            ->where(function (Builder $nullCheck) {
                                $nullCheck->whereNull('marketing_preferences')
                                    ->orWhereRaw("JSON_EXTRACT(marketing_preferences, '$.whatsapp') IS NULL");
                            });
                    });
            });
    }

    /**
     * Resolve audience users collection based on segment type.
     */
    private function resolveAudience(string $audienceType, array $filters = []): \Illuminate\Support\Collection
    {
        if ($audienceType === 'custom_numbers') {
            $raw = $filters['custom_numbers'] ?? '';
            $lines = preg_split('/[\r\n,;]+/', (string) $raw);
            $recipients = collect();
            $seen = [];

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                // Optional format: "Name: 9876543210" or "9876543210"
                $name = 'Customer';
                $phonePart = $line;
                if (str_contains($line, ':')) {
                    [$namePart, $phonePart] = explode(':', $line, 2);
                    $name = trim($namePart) ?: 'Customer';
                }

                $digits = preg_replace('/[^0-9]/', '', $phonePart);
                if (strlen($digits) === 10) {
                    $digits = '91' . $digits;
                }
                if (strlen($digits) < 10 || isset($seen[$digits])) {
                    continue;
                }
                $seen[$digits] = true;

                // Try matching existing user by last 10 digits
                $last10 = substr($digits, -10);
                $user = User::where('phone', 'like', "%{$last10}")->first();

                $recipients->push([
                    'user_id' => $user?->id,
                    'phone_number' => $digits,
                    'customer_name' => ($name !== 'Customer' ? $name : ($user?->name ?: 'Customer')),
                ]);
            }

            return $recipients;
        }

        $query = $this->dpdpOptedInUsersQuery();

        if ($audienceType === 'repeat_buyers') {
            $query->whereHas('orders', function (Builder $q) {
                $q->whereNotIn('status', ['cancelled', 'failed']);
            }, '>=', 2);
        } elseif ($audienceType === 'past_buyers') {
            $query->whereHas('orders', function (Builder $q) {
                $q->whereNotIn('status', ['cancelled', 'failed']);
            });
        } elseif ($audienceType === 'no_orders_yet') {
            $query->whereDoesntHave('orders', function (Builder $q) {
                $q->whereNotIn('status', ['cancelled', 'failed']);
            });
        } elseif ($audienceType === 'abandoned_carts') {
            $query->whereIn('id', function ($sub) {
                $sub->select('user_id')
                    ->from('carts')
                    ->whereNotNull('user_id')
                    ->whereIn('status', ['active', 'abandoned']);
            });
        }

        $users = $query->select('id', 'name', 'phone', 'email', 'marketing_consent_timestamp', 'marketing_preferences')
            ->orderBy('id', 'desc')
            ->get();

        // Deduplicate by normalized 10-digit phone number
        $seen = [];
        $recipients = collect();

        foreach ($users as $user) {
            $digits = preg_replace('/[^0-9]/', '', (string) $user->phone);
            if (strlen($digits) === 10) {
                $digits = '91' . $digits;
            }
            if (strlen($digits) < 10) {
                continue;
            }
            $last10 = substr($digits, -10);
            if (isset($seen[$last10])) {
                continue;
            }
            $seen[$last10] = true;

            $recipients->push([
                'user_id' => $user->id,
                'phone_number' => $digits,
                'customer_name' => $user->name ?: 'Customer',
            ]);
        }

        return $recipients;
    }

    public function index()
    {
        $campaigns = WhatsappCampaign::with('template')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $dpdpOptedInCount = $this->resolveAudience('dpdp_opted_in')->count();
        $pastBuyersCount = $this->resolveAudience('past_buyers')->count();
        $abandonedCartCount = $this->resolveAudience('abandoned_carts')->count();

        $totalSent = WhatsappCampaign::sum('sent_count');
        $totalDelivered = WhatsappCampaign::sum('delivered_count');
        $totalRead = WhatsappCampaign::sum('read_count');

        $approvedMarketingTemplatesCount = WhatsappTemplate::where('status', 'APPROVED')
            ->where('category', 'MARKETING')
            ->count();

        $isWhatsappEnabled = app(WhatsAppService::class)->isEnabled();

        return view('admin.whatsapp.marketing.index', compact(
            'campaigns',
            'dpdpOptedInCount',
            'pastBuyersCount',
            'abandonedCartCount',
            'totalSent',
            'totalDelivered',
            'totalRead',
            'approvedMarketingTemplatesCount',
            'isWhatsappEnabled'
        ));
    }

    public function create()
    {
        $templates = WhatsappTemplate::where('status', 'APPROVED')
            ->orderByRaw("CASE WHEN category = 'MARKETING' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $audienceCounts = [
            'dpdp_opted_in' => $this->resolveAudience('dpdp_opted_in')->count(),
            'past_buyers' => $this->resolveAudience('past_buyers')->count(),
            'repeat_buyers' => $this->resolveAudience('repeat_buyers')->count(),
            'no_orders_yet' => $this->resolveAudience('no_orders_yet')->count(),
            'abandoned_carts' => $this->resolveAudience('abandoned_carts')->count(),
        ];

        $optedInCustomers = $this->dpdpOptedInUsersQuery()
            ->select('id', 'name', 'phone', 'email', 'marketing_consent_timestamp', 'marketing_preferences')
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        return view('admin.whatsapp.marketing.create', compact(
            'templates',
            'audienceCounts',
            'optedInCustomers'
        ));
    }

    /**
     * Save an uploaded campaign image to public/storage/whatsapp-campaigns and return its relative path.
     */
    private function storeCampaignImage(\Illuminate\Http\UploadedFile $file): string
    {
        $filename = 'wa_camp_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $destDir = public_path('storage/whatsapp-campaigns');
        if (! file_exists($destDir)) {
            @mkdir($destDir, 0755, true);
        }
        $file->move($destDir, $filename);

        return 'storage/whatsapp-campaigns/' . $filename;
    }

    public function store(Request $request, WhatsAppService $whatsAppService)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'template_id' => 'required|exists:whatsapp_templates,id',
            'audience_type' => 'required|in:dpdp_opted_in,past_buyers,repeat_buyers,no_orders_yet,abandoned_carts,custom_numbers',
            'custom_numbers' => 'nullable|string|required_if:audience_type,custom_numbers',
            'schedule_type' => 'required|in:now,scheduled,draft',
            'scheduled_at' => 'nullable|date|required_if:schedule_type,scheduled',
            'header_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'header_image_url' => 'nullable|url|max:1000',
            'carousel_images' => 'nullable|array',
            'carousel_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'variables' => 'nullable|array',
            'notes' => 'nullable|string|max:1000',
        ]);

        $template = WhatsappTemplate::findOrFail($request->template_id);

        // Handle Header Image Upload if provided
        $headerImagePath = null;
        if ($request->hasFile('header_image')) {
            $headerImagePath = $this->storeCampaignImage($request->file('header_image'));
        } elseif ($request->filled('header_image_url')) {
            $headerImagePath = trim($request->header_image_url);
        }

        $variables = $request->input('variables', []);
        if ($request->hasFile('carousel_images')) {
            foreach ($request->file('carousel_images') as $cardIdx => $file) {
                if ($file && $file->isValid()) {
                    $variables['carousel'][$cardIdx]['header_image_url'] = $this->storeCampaignImage($file);
                }
            }
        }

        $filters = [];
        if ($request->audience_type === 'custom_numbers') {
            $filters['custom_numbers'] = $request->custom_numbers;
        }

        $recipientsList = $this->resolveAudience($request->audience_type, $filters);

        if ($recipientsList->isEmpty()) {
            return back()
                ->with('error', 'No eligible recipients found in the selected DPDP audience segment.')
                ->withInput();
        }

        $status = match ($request->schedule_type) {
            'draft' => 'draft',
            'scheduled' => 'scheduled',
            default => 'scheduled',
        };

        $scheduledAt = $request->schedule_type === 'scheduled'
            ? $request->scheduled_at
            : ($request->schedule_type === 'now' ? now() : null);

        $campaign = WhatsappCampaign::create([
            'name' => $request->name,
            'template_id' => $template->id,
            'template_name' => $template->name,
            'template_language' => $template->language ?: 'en_US',
            'header_image_path' => $headerImagePath,
            'variable_mapping' => $variables,
            'audience_type' => $request->audience_type,
            'audience_filters' => $filters,
            'status' => $status,
            'scheduled_at' => $scheduledAt,
            'total_recipients' => $recipientsList->count(),
            'notes' => $request->notes,
            'created_by' => auth()->id(),
        ]);

        // Bulk insert recipients in chunks
        $now = now();
        $rows = $recipientsList->map(fn ($r) => [
            'campaign_id' => $campaign->id,
            'user_id' => $r['user_id'],
            'phone_number' => $r['phone_number'],
            'customer_name' => $r['customer_name'],
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            WhatsappCampaignRecipient::insert($chunk);
        }

        // If "Send Immediately" and audience is small (<= 50), dispatch first batch right away; remainder handled by cron
        if ($request->schedule_type === 'now') {
            try {
                Artisan::call('whatsapp:dispatch-campaigns', [
                    '--campaign_id' => $campaign->id,
                    '--batch' => 40,
                ]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Immediate campaign dispatch error: ' . $e->getMessage());
            }

            return redirect()
                ->route('admin.online-store.marketing.whatsapp.show', $campaign)
                ->with('success', 'Campaign launched! Initial batch processed; any remaining recipients will be dispatched every minute by the scheduler.');
        }

        return redirect()
            ->route('admin.online-store.marketing.whatsapp.show', $campaign)
            ->with('success', $status === 'scheduled'
                ? 'Campaign scheduled successfully for ' . $campaign->scheduled_at->format('M d, Y h:i A') . '.'
                : 'Campaign saved as draft.');
    }

    public function show(WhatsappCampaign $campaign)
    {
        $campaign->load('template');
        $campaign->refreshCounters();

        $recipients = $campaign->recipients()
            ->orderByRaw("FIELD(status, 'failed', 'read', 'delivered', 'sent', 'pending')")
            ->orderBy('id', 'asc')
            ->paginate(50);

        return view('admin.whatsapp.marketing.show', compact('campaign', 'recipients'));
    }

    public function sendTest(Request $request, WhatsAppService $whatsAppService)
    {
        $request->validate([
            'test_phone' => 'required|string|max:30',
            'test_name' => 'nullable|string|max:100',
            'template_id' => 'required|exists:whatsapp_templates,id',
            'header_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'header_image_url' => 'nullable|string|max:1000',
            'carousel_images' => 'nullable|array',
            'carousel_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'variables' => 'nullable|array',
        ]);

        $template = WhatsappTemplate::findOrFail($request->template_id);

        $headerImage = $request->header_image_url;
        if ($request->hasFile('header_image')) {
            $headerImage = $this->storeCampaignImage($request->file('header_image'));
        }

        $variables = $request->input('variables', []);
        if ($request->hasFile('carousel_images')) {
            foreach ($request->file('carousel_images') as $cardIdx => $file) {
                if ($file && $file->isValid()) {
                    $variables['carousel'][$cardIdx]['header_image_url'] = $this->storeCampaignImage($file);
                }
            }
        }

        $result = $whatsAppService->sendCampaignTemplate(
            $request->test_phone,
            $request->test_name ?: 'Test Customer',
            $template,
            $headerImage,
            $variables
        );

        if (! empty($result['success'])) {
            return response()->json([
                'success' => true,
                'message' => 'Test message sent to ' . $request->test_phone . ' (Message ID: ' . ($result['message_id'] ?? 'N/A') . ')',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['error'] ?? 'Failed to send test message.',
        ], 422);
    }

    public function dispatchNow(WhatsappCampaign $campaign)
    {
        if (in_array($campaign->status, ['draft', 'paused', 'scheduled'], true)) {
            $campaign->update([
                'status' => 'scheduled',
                'scheduled_at' => now(),
            ]);
        }

        Artisan::call('whatsapp:dispatch-campaigns', [
            '--campaign_id' => $campaign->id,
            '--batch' => 50,
        ]);

        return back()->with('success', 'Dispatched a batch of up to 50 pending messages. Remaining messages (if any) will continue via the cron job.');
    }

    public function togglePause(WhatsappCampaign $campaign)
    {
        if (in_array($campaign->status, ['scheduled', 'processing'], true)) {
            $campaign->update(['status' => 'paused']);
            return back()->with('success', 'Campaign paused.');
        } elseif ($campaign->status === 'paused') {
            $campaign->update([
                'status' => 'scheduled',
                'scheduled_at' => $campaign->scheduled_at && $campaign->scheduled_at->isFuture() ? $campaign->scheduled_at : now(),
            ]);
            return back()->with('success', 'Campaign resumed.');
        }

        return back()->with('error', 'Cannot change status for this campaign.');
    }

    public function destroy(WhatsappCampaign $campaign)
    {
        $campaign->delete();

        return redirect()
            ->route('admin.online-store.marketing.whatsapp.index')
            ->with('success', 'Campaign deleted.');
    }
}
