@extends('layouts.admin')
@section('header', 'Cron Jobs Setup')

@section('content')
<div class="w-full space-y-6" x-data="{
    serverType: 'shared',
    copiedKey: null,
    copyText(text, key) {
        navigator.clipboard.writeText(text).then(() => {
            this.copiedKey = key;
            setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 2000);
        });
    }
}">

    {{-- Top Bar --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">Cron Jobs Setup</h1>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Left Column: Setup Steps (8 cols) --}}
        <div class="lg:col-span-8 space-y-6">

            {{-- Step 1: Choose Your Hosting Type --}}
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-5">
                <div class="flex items-center gap-2.5 border-b border-gray-100 pb-4">
                    <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center">1</span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Where is your website hosted?</h2>
                        <p class="text-xs text-gray-500">Pick your server type. Most websites on Hostinger, GoDaddy, or cPanel use <strong>Shared Hosting</strong>.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <button type="button" @click="serverType = 'shared'"
                        class="text-left p-4 rounded-xl border-2 transition-all flex items-start gap-3"
                        :class="serverType === 'shared' ? 'border-black bg-gray-50' : 'border-gray-200 hover:border-gray-300 bg-white'">
                        <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center mt-0.5 shrink-0"
                            :class="serverType === 'shared' ? 'border-black' : 'border-gray-300'">
                            <div class="w-2.5 h-2.5 rounded-full bg-black" x-show="serverType === 'shared'"></div>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-gray-900">Shared Hosting (Hostinger / cPanel / GoDaddy)</div>
                            <p class="text-xs text-gray-500 mt-0.5">Managed from a hosting panel (hPanel / cPanel). Add each task separately.</p>
                        </div>
                    </button>

                    <button type="button" @click="serverType = 'vps'"
                        class="text-left p-4 rounded-xl border-2 transition-all flex items-start gap-3"
                        :class="serverType === 'vps' ? 'border-black bg-gray-50' : 'border-gray-200 hover:border-gray-300 bg-white'">
                        <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center mt-0.5 shrink-0"
                            :class="serverType === 'vps' ? 'border-black' : 'border-gray-300'">
                            <div class="w-2.5 h-2.5 rounded-full bg-black" x-show="serverType === 'vps'"></div>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-gray-900">VPS / Cloud Server (DigitalOcean / AWS / SSH)</div>
                            <p class="text-xs text-gray-500 mt-0.5">Full SSH access with <code class="bg-gray-100 px-1 rounded">proc_open</code> enabled. Only 1 command needed.</p>
                        </div>
                    </button>
                </div>
            </div>

            {{-- Step 2A: Shared Hosting Instructions --}}
            <div x-show="serverType === 'shared'" class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden shadow-sm">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Add these Cron Jobs in your Hosting Panel</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Go to <strong>Hostinger → Advanced → Cron Jobs</strong> (or <strong>cPanel → Cron Jobs</strong>), select <strong>Custom</strong>, and add each task using the <strong>Copy</strong> button.
                        </p>
                    </div>
                </div>

                @php
                    $cronTasks = [
                        [
                            'key' => 'whatsapp_campaigns',
                            'badge' => 'New · Required for Marketing',
                            'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'title' => 'WhatsApp Marketing — Dispatch Campaigns',
                            'desc' => 'Sends your scheduled WhatsApp marketing & carousel campaigns in safe batches to opted-in customers.',
                            'schedule_label' => 'Every 1 Minute',
                            'cron_expr' => '* * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan whatsapp:dispatch-campaigns",
                        ],
                        [
                            'key' => 'abandoned_cart',
                            'badge' => 'Recommended',
                            'badge_color' => 'bg-red-50 text-red-700 border-red-200',
                            'title' => 'Abandoned Cart Recovery',
                            'desc' => 'Sends automatic WhatsApp and email reminders to shoppers who left items in their cart.',
                            'schedule_label' => 'Every 15 Minutes',
                            'cron_expr' => '*/15 * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan cart:abandoned-emails",
                        ],
                        [
                            'key' => 'order_reviews',
                            'badge' => 'New · Recommended',
                            'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'title' => 'WhatsApp — Auto Product Review Requests',
                            'desc' => 'Sends a single-use WhatsApp review link 24 hours after delivery for Online and POS orders.',
                            'schedule_label' => 'Every 1 Hour',
                            'cron_expr' => '0 * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan orders:send-review-requests",
                        ],
                        [
                            'key' => 'referral_unlock',
                            'badge' => 'Only if using Refer & Earn',
                            'badge_color' => 'bg-gray-100 text-gray-600 border-gray-200',
                            'title' => 'Refer & Earn — Unlock Eligible Commissions',
                            'desc' => 'Moves held referral commissions to available balance after the return/exchange window passes.',
                            'schedule_label' => 'Every 1 Hour',
                            'cron_expr' => '0 * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan referrals:unlock-commissions",
                        ],
                        [
                            'key' => 'qikink_push',
                            'badge' => 'Only if using Qikink',
                            'badge_color' => 'bg-gray-100 text-gray-600 border-gray-200',
                            'title' => 'Qikink — Push New Orders',
                            'desc' => 'Automatically sends new paid orders to Qikink for printing and shipping.',
                            'schedule_label' => 'Every 1 Minute',
                            'cron_expr' => '* * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan qikink:push-orders",
                        ],
                        [
                            'key' => 'qikink_sync',
                            'badge' => 'Only if using Qikink',
                            'badge_color' => 'bg-gray-100 text-gray-600 border-gray-200',
                            'title' => 'Qikink — Sync Tracking & Order Status',
                            'desc' => 'Pulls live shipping & tracking updates from Qikink back into your store.',
                            'schedule_label' => 'Every 10 Minutes',
                            'cron_expr' => '*/10 * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan qikink:sync-orders",
                        ],
                        [
                            'key' => 'zoho_books',
                            'badge' => 'Only if using Zoho Books',
                            'badge_color' => 'bg-gray-100 text-gray-600 border-gray-200',
                            'title' => 'Zoho Books — Sync Invoices & Orders',
                            'desc' => 'Automatically pushes new orders to your connected Zoho Books accounting account.',
                            'schedule_label' => 'Every 1 Minute',
                            'cron_expr' => '* * * * *',
                            'command' => "/usr/bin/php {$projectPath}/artisan zoho-books:push-orders",
                        ],
                    ];
                @endphp

                <div class="divide-y divide-gray-100">
                    @foreach($cronTasks as $idx => $task)
                    <div class="p-6 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-gray-100 text-gray-800 text-xs font-black flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                <h3 class="text-sm font-bold text-gray-900">{{ $task['title'] }}</h3>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $task['badge_color'] }}">
                                    {{ $task['badge'] }}
                                </span>
                            </div>
                            <span class="text-xs font-bold text-gray-700 bg-gray-100 px-2.5 py-1 rounded-lg">
                                Run: {{ $task['schedule_label'] }} (<code class="font-mono">{{ $task['cron_expr'] }}</code>)
                            </span>
                        </div>

                        <p class="text-xs text-gray-500 pl-8">{{ $task['desc'] }}</p>

                        <div class="pl-8 flex items-center gap-2">
                            <code class="flex-1 text-xs bg-gray-900 text-green-400 rounded-xl px-3.5 py-2.5 font-mono break-all select-all">{{ $task['command'] }}</code>
                            <button type="button" @click="copyText(@js($task['command']), '{{ $task['key'] }}')"
                                class="px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shrink-0 border"
                                :class="copiedKey === '{{ $task['key'] }}' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50'">
                                <span x-show="copiedKey !== '{{ $task['key'] }}'">Copy</span>
                                <span x-show="copiedKey === '{{ $task['key'] }}'" x-cloak>Copied!</span>
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Step 2B: VPS Instructions --}}
            <div x-show="serverType === 'vps'" x-cloak class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden shadow-sm">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-gray-900 text-white text-xs font-black flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Add just 1 Cron Job (Runs Everything Automatically)</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Laravel's scheduler automatically runs all background tasks (WhatsApp Campaigns, Abandoned Carts, Product Review Requests, Referral Unlocks, Qikink, and Zoho Books) at their exact intervals.
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <ol class="space-y-2 text-xs text-gray-700 list-decimal list-inside">
                        <li>Connect to your server via SSH and run <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono">crontab -e</code></li>
                        <li>Paste the single line below at the bottom of the file and save:</li>
                    </ol>

                    @php
                        $vpsCommand = "* * * * * cd {$projectPath} && php artisan schedule:run >> /dev/null 2>&1";
                    @endphp

                    <div class="flex items-center gap-2">
                        <code class="flex-1 text-xs bg-gray-900 text-green-400 rounded-xl px-4 py-3 font-mono break-all select-all">{{ $vpsCommand }}</code>
                        <button type="button" @click="copyText(@js($vpsCommand), 'vps_cmd')"
                            class="px-4 py-3 rounded-xl text-xs font-bold transition-all shrink-0 border"
                            :class="copiedKey === 'vps_cmd' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50'">
                            <span x-show="copiedKey !== 'vps_cmd'">Copy</span>
                            <span x-show="copiedKey === 'vps_cmd'" x-cloak>Copied!</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        {{-- Right Column: Plain-English Guide & Tips (4 cols) --}}
        <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-6">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-gray-900">What is a Cron Job? (In simple words)</h3>
                <p class="text-xs text-gray-600 leading-relaxed">
                    A <strong>Cron Job</strong> is a scheduled timer on your hosting server. Every 1 minute (or 10–15 minutes), your server wakes up and runs a small background command for your store — like sending scheduled WhatsApp marketing messages or checking for abandoned carts.
                </p>
                <p class="text-xs text-gray-600 leading-relaxed">
                    <strong>You only need to set this up once.</strong> After that, everything runs automatically in the background.
                </p>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 space-y-2.5 text-xs text-amber-900">
                <div class="font-bold text-sm">Important Tips</div>
                <p class="leading-relaxed">
                    <strong>PHP Path:</strong> Always use <code class="bg-amber-100 px-1 rounded">/usr/bin/php</code> (not <code class="bg-amber-100 px-1 rounded">/usr/bin/php82</code>). It is already included in the commands on the left.
                </p>
                <p class="leading-relaxed">
                    <strong>Hostinger users:</strong> If you prefer the 1-line VPS setup, remove <code class="bg-amber-100 px-1 rounded">proc_open</code> from <code class="bg-amber-100 px-1 rounded">disable_functions</code> in <strong>PHP Configuration → PHP Options</strong>. Otherwise, use the <strong>Shared Hosting</strong> tab.
                </p>
            </div>
        </div>

    </div>
</div>
@endsection
