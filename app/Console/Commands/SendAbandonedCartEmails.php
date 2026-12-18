<?php

namespace App\Console\Commands;

use App\Mail\AbandonedCartReminder;
use App\Models\Cart;
use App\Models\ThemeSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAbandonedCartEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cart:abandoned-emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send automatic emails for abandoned carts';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $smtpEnabled = ThemeSetting::where('group', 'integration.smtp')->where('key', 'enabled')->value('value') === '1';
        $abandonedEnabled = ThemeSetting::where('group', 'integration.smtp')->where('key', 'enable_abandoned_cart_emails')->value('value') === '1';

        // Check if WhatsApp is configured and enabled for abandoned carts
        $waTemplateName = ThemeSetting::where('group', 'auth')->where('key', 'whatsapp_abandoned_cart_template')->value('value') ?? 'abandoned_cart';
        $waTemplate = \App\Models\WhatsappTemplate::where('name', $waTemplateName)->first();
        $waService = app(\App\Services\WhatsAppService::class);
        $waEnabled = $waTemplate && $waService->isEnabled();

        if ((!$smtpEnabled || !$abandonedEnabled) && !$waEnabled) {
            $this->info('Both Abandoned cart emails and WhatsApp are disabled or not configured.');
            return self::SUCCESS;
        }

                        $carts = Cart::with(['items.sku.product', 'user'])
            ->where('status', 'active')
            ->has('items')
            ->where('updated_at', '<', now()->subHours(2))
            ->whereNull('abandoned_email_sent_at')
            ->where(function ($query) {
                $query->whereNotNull('guest_email')
                      ->orWhereNotNull('user_id');
            })
            ->get();
            
                $count = 0;

        // Fetch WhatsApp template if enabled (defaulting to 'abandoned_cart' if it exists)
        $waTemplateName = ThemeSetting::where('group', 'auth')->where('key', 'whatsapp_abandoned_cart_template')->value('value') ?? 'abandoned_cart';
        $waTemplate = \App\Models\WhatsappTemplate::where('name', $waTemplateName)->first();

        foreach ($carts as $cart) {
            if ($cart->items->isEmpty()) {
                // If they emptied their cart, mark it as abandoned to prevent future retries
                $cart->update(['status' => 'abandoned', 'abandoned_email_sent_at' => now()]);
                continue;
            }
            $email = $cart->user ? $cart->user->email : $cart->guest_email;
            $prefs = ($cart->user && is_array($cart->user->marketing_preferences)) ? $cart->user->marketing_preferences : [];
            $emailOptedOut = $cart->user && ($cart->user->has_consented_to_marketing === false || ($prefs['email'] ?? true) === false);
            $whatsappOptedOut = $cart->user && ($cart->user->has_consented_to_marketing === false || ($prefs['whatsapp'] ?? true) === false);

            // Prevent guest-email spam: at most 1 abandoned cart email per guest_email per 24h
            $guestRecentlyEmailed = ! $cart->user && $cart->guest_email
                && Cart::where('guest_email', $cart->guest_email)
                    ->where('id', '!=', $cart->id)
                    ->where('abandoned_email_sent_at', '>=', now()->subDay())
                    ->exists();

            $sentEmail = false;

            if ($email && ! $emailOptedOut && ! $guestRecentlyEmailed && $cart->items->count() > 0 && $smtpEnabled && $abandonedEnabled) {
                try {
                    Mail::to($email)->send(new AbandonedCartReminder($cart));
                    $sentEmail = true;
                    Log::info("Sent abandoned cart email to {$email}");
                } catch (\Exception $e) {
                    Log::error("Failed to send abandoned cart email to {$email}: " . $e->getMessage());
                }
            }

            // Also send WhatsApp if enabled, template exists, phone exists, and user has not opted out
            $waStatus = 'pending';
            if ($waEnabled && ! $whatsappOptedOut) {
                try {
                    $success = $waService->sendAbandonedCartWhatsApp($cart, $waTemplate);
                    $waStatus = $success ? 'sent' : 'failed';
                } catch (\Exception $e) {
                    $waStatus = 'failed';
                    Log::error("Failed to send abandoned cart WhatsApp for cart {$cart->id}: " . $e->getMessage());
                }
            } elseif ($whatsappOptedOut) {
                $waStatus = 'opted_out';
            } else {
                $waStatus = 'not_configured';
            }
            if (!$whatsappOptedOut && (!$cart->user || !$cart->user->phone)) {
                $waStatus = 'no_phone';
            }

            // Mark as sent if either email was sent or WhatsApp was enabled & attempted
            if ($sentEmail || ($waEnabled && ! $whatsappOptedOut)) {
                $cart->update([
                    'status' => 'abandoned',
                    'abandoned_email_sent_at' => now(),
                    'whatsapp_status' => $waStatus,
                ]);
                $who = $cart->user?->name ?: ($cart->guest_email ?: 'Guest shopper');
                \App\Models\AdminNotification::notify(
                    'abandoned_cart',
                    'Abandoned Cart',
                    "{$who} left items in their cart.",
                    route('admin.abandoned-carts.index'),
                    'cart',
                    $cart->id
                );
                $count++;
            } elseif ($sentEmail || $whatsappOptedOut) {
                // If user opted out of WhatsApp and email wasn't sent either, still record status if email was sent (handled above);
                // if email was disabled/not sent and user opted out of WA, leave cart untouched unless email was sent.
            }
        }

        $this->info("Sent {$count} abandoned cart emails.");
    }
}
