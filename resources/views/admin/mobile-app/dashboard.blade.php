@extends('layouts.admin')

@section('header', 'Mobile App - Dashboard')

@section('content')
<div class="w-full space-y-6 pb-20">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight">App Dashboard</h1>
            <p class="text-sm text-gray-500 mt-1">Cross-platform build status, distribution readiness, and active application profile.</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('admin.mobile-app.keys') }}" class="px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold transition inline-flex items-center">
                <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                API & Security
            </a>
        </div>
    </div>

    {{-- Status Banner --}}
    <div class="bg-gray-900 text-white rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative overflow-hidden shadow-xl">
        <div class="space-y-2 z-10">
            <div class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wider uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-2 animate-pulse"></span>
                App Build Ready
            </div>
            <h2 class="text-xl sm:text-2xl font-black tracking-tight">Vyora Mobile Application Engine</h2>
            <p class="text-xs sm:text-sm text-gray-300 max-w-xl leading-relaxed">
                Your store backend is configured to compile and sync with Android & iOS mobile applications. Real-time catalog, push notifications, and payment gateways are synced.
            </p>
        </div>

        <div class="z-10 flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <div class="px-4 py-3 rounded-xl bg-white/10 backdrop-blur-md border border-white/10 text-center">
                <p class="text-[10px] uppercase font-bold text-gray-400">Target Framework</p>
                <p class="text-sm font-bold text-white mt-0.5">Flutter 3.x</p>
            </div>
            <div class="px-4 py-3 rounded-xl bg-white/10 backdrop-blur-md border border-white/10 text-center">
                <p class="text-[10px] uppercase font-bold text-gray-400">Allowed Package</p>
                <p class="text-sm font-mono font-bold text-emerald-400 mt-0.5">{{ !empty($bundleId) ? $bundleId : 'Any Bundle' }}</p>
            </div>
        </div>

        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-600/20 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    {{-- Platform Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Android Platform --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.523 15.3414c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.551 0 .9993.4482.9993.9993.0001.5511-.4483.9997-.9993.9997m-11.046 0c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4482.9993.9993 0 .5511-.4482.9997-.9993.9997m11.4045-6.02l1.9973-3.4592a.416.416 0 00-.1521-.5676.416.416 0 00-.5676.1521l-2.0223 3.503C15.5802 8.4069 13.8475 8.125 12 8.125c-1.8475 0-3.5802.2819-5.1368.8247L4.8409 5.4467a.4161.4161 0 00-.5677-.1521.4157.4157 0 00-.1521.5676l1.9973 3.4592C2.6889 11.1867.3432 14.6589 0 18.761h24c-.3432-4.1021-2.6889-7.5743-6.1185-9.4396"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Google Android</h3>
                        <p class="text-xs text-gray-400">APK & AAB (Google Play Store)</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Supported</span>
            </div>
            <p class="text-xs text-gray-500 leading-relaxed">
                Compiles targeting Android 16 (API 36) through Android 8.0 (API 26). Direct Razorpay SDK integration, biometric login, and push notification services.
            </p>
        </div>

        {{-- Apple iOS Platform --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center text-gray-900">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.62-.75 1.04-1.8 1.01-2.87-.96.04-2.13.64-2.82 1.45-.61.71-1.14 1.77-1 2.83 1.07.08 2.19-.57 2.81-1.41z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Apple iOS</h3>
                        <p class="text-xs text-gray-400">IPA (Apple App Store)</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Supported</span>
            </div>
            <p class="text-xs text-gray-500 leading-relaxed">
                Compiles targeting iOS 14.0+. Apple Review compliant for physical merchandise & vouchers (Guideline 3.1.5). Apple Pay & Razorpay ready.
            </p>
        </div>
    </div>

    {{-- Deployment Pipeline Overview --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 shadow-sm">
        <h3 class="text-base font-black text-gray-900 tracking-tight mb-1">Release & Compilation Pipeline</h3>
        <p class="text-xs text-gray-500 mb-6">Build process flow for brand white-labeling.</p>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                <span class="text-xs font-mono font-bold text-gray-400">STEP 1</span>
                <p class="text-sm font-bold text-gray-900 mt-1 mb-1">Brand JSON</p>
                <p class="text-xs text-gray-500">Injects API Key, store URL, and brand primary palette.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                <span class="text-xs font-mono font-bold text-gray-400">STEP 2</span>
                <p class="text-sm font-bold text-gray-900 mt-1 mb-1">Asset Staging</p>
                <p class="text-xs text-gray-500">Generates App Icon, adaptive launcher icons, and splash.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                <span class="text-xs font-mono font-bold text-gray-400">STEP 3</span>
                <p class="text-sm font-bold text-gray-900 mt-1 mb-1">Flutter Build</p>
                <p class="text-xs text-gray-500">Compiles optimized production AAB for Play Store & IPA for iOS.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                <span class="text-xs font-mono font-bold text-gray-400">STEP 4</span>
                <p class="text-sm font-bold text-gray-900 mt-1 mb-1">Live Handshake</p>
                <p class="text-xs text-gray-500">App handshakes via X-Vyora-App-Key and verifies bundle.</p>
            </div>
        </div>
    </div>

</div>
@endsection
