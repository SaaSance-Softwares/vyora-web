<?php

use App\Models\Product;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('debug:cats', function () {
    $product = Product::with(['categories', 'categoryMasterImages'])->find(21);
    $this->info(json_encode([
        'categories' => $product->categories->toArray(),
        'images' => $product->categoryMasterImages->toArray(),
    ], JSON_PRETTY_PRINT));
});

use Illuminate\Support\Facades\Schedule;

Schedule::command('cart:abandoned-emails')->everyFifteenMinutes();
Schedule::command('qikink:sync-orders')->everyTenMinutes();
Schedule::command('qikink:push-orders')->everyMinute();
Schedule::command('whatsapp:dispatch-campaigns')->everyMinute()->withoutOverlapping();
Schedule::command('referrals:unlock-commissions')->hourly()->withoutOverlapping();
Schedule::command('orders:send-review-requests')->hourly()->withoutOverlapping();
