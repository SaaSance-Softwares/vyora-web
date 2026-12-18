<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ReviewInvite;
use App\Models\ThemeSetting;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendOrderReviewWhatsApp extends Command
{
    protected $signature = 'orders:send-review-requests {--hours=24 : Hours after delivery before sending}';

    protected $description = 'Send WhatsApp product review invite links for delivered Online and POS orders';

    public function handle(WhatsAppService $whatsAppService): int
    {
        if (! $whatsAppService->isEnabled()) {
            $this->info('WhatsApp integration is disabled.');

            return self::SUCCESS;
        }

        $templateName = ThemeSetting::where('group', 'integration.whatsapp')
            ->where('key', 'whatsapp_review_template')
            ->value('value') ?? 'product_review_request';

        $template = WhatsappTemplate::where('name', $templateName)->first();
        if (! $template) {
            $this->info("WhatsApp review template '{$templateName}' not found.");

            return self::SUCCESS;
        }

        $delayHours = max(0, (int) $this->option('hours'));
        $cutoff = now()->subHours($delayHours);
        $maxAge = now()->subDays(14);

        $orders = Order::with(['user', 'shippingAddress', 'items.product'])
            ->where('status', 'delivered')
            ->whereHas('items')
            ->whereDoesntHave('reviewInvite')
            ->where(function ($q) use ($cutoff, $maxAge) {
                $q->where(function ($sub) use ($cutoff, $maxAge) {
                    $sub->whereNotNull('delivered_at')
                        ->whereBetween('delivered_at', [$maxAge, $cutoff]);
                })->orWhere(function ($sub) use ($cutoff, $maxAge) {
                    $sub->whereNull('delivered_at')
                        ->whereBetween('created_at', [$maxAge, $cutoff]);
                });
            })
            ->limit(50)
            ->get();

        $sentCount = 0;

        foreach ($orders as $order) {
            $reviewableProductIds = $order->items
                ->filter(fn ($item) => $item->product_id && $item->product && (int) $item->quantity > (int) ($item->returned_quantity ?? 0))
                ->pluck('product_id')
                ->unique()
                ->values();

            if ($reviewableProductIds->isEmpty()) {
                continue;
            }

            $alreadyReviewedCount = \App\Models\Review::where('order_id', $order->id)
                ->whereIn('product_id', $reviewableProductIds)
                ->distinct('product_id')
                ->count('product_id');

            if ($alreadyReviewedCount >= $reviewableProductIds->count()) {
                continue;
            }

            $invite = ReviewInvite::create([
                'order_id' => $order->id,
                'token' => Str::random(48),
                'expires_at' => now()->addDays(7),
            ]);

            if ($whatsAppService->sendOrderReviewWhatsApp($order, $invite->token, $template)) {
                $invite->update(['sent_at' => now()]);
                $sentCount++;
            } else {
                // Clean up unsent invite if customer opted out / has no phone so it isn't left dangling
                $invite->delete();
            }
        }

        $this->info("Sent {$sentCount} WhatsApp review request(s).");

        return self::SUCCESS;
    }
}
