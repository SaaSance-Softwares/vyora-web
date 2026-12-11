<?php

namespace App\Console\Commands;

use App\Services\ReferralService;
use Illuminate\Console\Command;

class UnlockReferralCommissions extends Command
{
    protected $signature = 'referrals:unlock-commissions';

    protected $description = 'Unlock referral commissions whose return and exchange window has elapsed.';

    public function handle(ReferralService $referralService): int
    {
        $count = $referralService->unlockEligibleCommissions();
        $this->info("Unlocked {$count} referral commission(s).");

        return self::SUCCESS;
    }
}
