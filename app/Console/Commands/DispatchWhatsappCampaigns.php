<?php

namespace App\Console\Commands;

use App\Models\WhatsappCampaign;
use App\Models\WhatsappCampaignRecipient;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DispatchWhatsappCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:dispatch-campaigns {--campaign_id= : Process a specific campaign ID} {--batch=75 : Max recipients to process per run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch due scheduled WhatsApp marketing campaigns in rate-limited batches';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppService $whatsAppService)
    {
        if (! $whatsAppService->isEnabled()) {
            $this->info('WhatsApp integration is disabled or not configured.');
            return self::SUCCESS;
        }

        $query = WhatsappCampaign::query()
            ->where(function ($q) {
                $q->where('status', 'processing')
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'scheduled')
                            ->where(function ($timeQ) {
                                $timeQ->whereNull('scheduled_at')
                                    ->orWhere('scheduled_at', '<=', now());
                            });
                    });
            });

        if ($this->option('campaign_id')) {
            $query->where('id', (int) $this->option('campaign_id'));
        }

        $campaigns = $query->orderBy('scheduled_at', 'asc')->get();

        if ($campaigns->isEmpty()) {
            $this->info('No due WhatsApp campaigns found.');
            return self::SUCCESS;
        }

        $batchLimit = max(1, (int) $this->option('batch'));

        foreach ($campaigns as $campaign) {
            $lock = Cache::lock("whatsapp_campaign_dispatch_{$campaign->id}", 120);
            if (! $lock->get()) {
                $this->info("Campaign #{$campaign->id} is already being dispatched by another worker. Skipping.");
                continue;
            }

            try {
                $template = $campaign->template
                    ?? WhatsappTemplate::where('name', $campaign->template_name)
                        ->where('language', $campaign->template_language)
                        ->first()
                    ?? WhatsappTemplate::where('name', $campaign->template_name)->first();

                if (! $template) {
                    $campaign->update([
                        'status' => 'failed',
                        'notes' => 'Template (' . $campaign->template_name . ') not found in local database.',
                    ]);
                    continue;
                }

                if ($campaign->status === 'scheduled') {
                    $campaign->update([
                        'status' => 'processing',
                        'started_at' => $campaign->started_at ?? now(),
                    ]);
                }

                $pendingRecipients = $campaign->recipients()
                    ->where('status', 'pending')
                    ->orderBy('id')
                    ->limit($batchLimit)
                    ->get();

                foreach ($pendingRecipients as $recipient) {
                    // Atomically claim recipient so concurrent workers can never send twice
                    $claimed = WhatsappCampaignRecipient::where('id', $recipient->id)
                        ->where('status', 'pending')
                        ->update(['status' => 'sending']);

                    if ($claimed === 0) {
                        continue;
                    }

                    // Re-check DPDP consent right before sending if linked to a User
                    if ($recipient->user_id && $recipient->user) {
                        $prefs = is_array($recipient->user->marketing_preferences) ? $recipient->user->marketing_preferences : [];
                        $hasWaConsent = $recipient->user->has_consented_to_marketing !== false
                            && (! empty($prefs['whatsapp']) || (! isset($prefs['whatsapp']) && $recipient->user->has_consented_to_marketing));
                        if (! $hasWaConsent) {
                            $recipient->update([
                                'status' => 'failed',
                                'error_message' => 'Skipped: Customer revoked DPDP WhatsApp marketing consent.',
                            ]);
                            continue;
                        }
                    }

                    $result = $whatsAppService->sendCampaignTemplate(
                        $recipient->phone_number,
                        $recipient->customer_name ?? 'Customer',
                        $template,
                        $campaign->header_image_path,
                        $campaign->variable_mapping ?? []
                    );

                    if (! empty($result['success'])) {
                        $recipient->update([
                            'status' => 'sent',
                            'meta_message_id' => $result['message_id'] ?? null,
                            'sent_at' => now(),
                            'error_message' => null,
                        ]);
                    } else {
                        $recipient->update([
                            'status' => 'failed',
                            'error_message' => $result['error'] ?? 'Failed to send via Meta API.',
                        ]);
                    }

                    // Pace API calls (~15 messages/sec max) to respect Meta Cloud API rate limits
                    usleep(70000);
                }

                $remainingCount = $campaign->recipients()->whereIn('status', ['pending', 'sending'])->count();
                $campaign->refreshCounters();

                if ($remainingCount === 0) {
                    $campaign->update([
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);
                    Log::info("WhatsApp Campaign #{$campaign->id} ({$campaign->name}) completed.");
                }
            } finally {
                optional($lock)->release();
            }
        }

        return self::SUCCESS;
    }
}
