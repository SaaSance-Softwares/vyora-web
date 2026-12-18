@extends('layouts.admin')

@section('header', 'Mobile App - Analytics')

@section('content')
<div class="w-full space-y-6 pb-20">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight">Mobile Telemetry & Analytics</h1>
            <p class="text-sm text-gray-500 mt-1">Real-time mobile engagement, installation metrics, and mobile checkout conversion.</p>
        </div>

        <div class="flex items-center space-x-2">
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                Module Beta
            </span>
        </div>
    </div>

    {{-- Key Metric Cards (Placeholder with luxury design) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span class="font-bold uppercase tracking-wider text-[10px]">Mobile Sessions</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <p class="text-2xl font-black text-gray-900 tracking-tight">--</p>
            <p class="text-xs text-gray-400">Total active app launches</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span class="font-bold uppercase tracking-wider text-[10px]">Active Devices</span>
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
            </div>
            <p class="text-2xl font-black text-gray-900 tracking-tight">--</p>
            <p class="text-xs text-gray-400">Unique devices installed</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span class="font-bold uppercase tracking-wider text-[10px]">In-App Checkout Rate</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <p class="text-2xl font-black text-gray-900 tracking-tight">--%</p>
            <p class="text-xs text-gray-400">Bag to order conversion</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span class="font-bold uppercase tracking-wider text-[10px]">Avg Session Time</span>
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            </div>
            <p class="text-2xl font-black text-gray-900 tracking-tight">--:--</p>
            <p class="text-xs text-gray-400">Time spent browsing products</p>
        </div>
    </div>

    {{-- Coming Soon Banner --}}
    <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-12 text-center shadow-sm">
        <div class="w-16 h-16 rounded-2xl bg-gray-50 border border-gray-200 flex items-center justify-center mx-auto mb-4 text-gray-400">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
        </div>
        <h3 class="text-lg font-black text-gray-900 tracking-tight mb-1">Mobile Telemetry Stream</h3>
        <p class="text-xs text-gray-500 max-w-md mx-auto mb-6">
            Detailed screen retention charts, funnel drop-off analytics, and push notification open rate tracking will populate here once mobile telemetry is linked with production builds.
        </p>
        <a href="{{ route('admin.mobile-app.dashboard') }}" class="px-4 py-2 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition inline-flex items-center">
            Return to Dashboard
        </a>
    </div>

</div>
@endsection
