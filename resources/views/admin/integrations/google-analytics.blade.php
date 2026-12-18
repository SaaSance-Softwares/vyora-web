@extends('layouts.admin')

@section('content')
<div class="w-full space-y-6">

    {{-- Header --}}
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 bg-white border border-gray-200 rounded-xl flex items-center justify-center shrink-0 shadow-sm">
            <svg class="w-6 h-6 text-yellow-500" viewBox="0 0 24 24" fill="currentColor">
                <path d="M5 21h4V9H5v12zm7 0h4V3h-4v18zm7 0h4v-8h-4v8z" />
            </svg>
        </div>
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $integration['name'] }}</h1>
                <span class="px-2.5 py-1 bg-yellow-50 text-yellow-700 text-[10px] font-black uppercase tracking-widest rounded-full border border-yellow-100">
                    Analytics
                </span>
            </div>
            <p class="text-sm text-gray-500 font-medium">{{ $integration['description'] }}</p>
        </div>
    </div>

    <form action="{{ route('admin.online-store.integrations.update', $slug) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Form --}}
            <div class="lg:col-span-2 space-y-6">
                
                {{-- Status --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 mb-1">Enable Integration</h2>
                            <p class="text-sm text-gray-500">Turn on Google Analytics for your storefront</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="enabled" value="1" class="sr-only peer" {{ $saved['enabled'] ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-yellow-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-yellow-500"></div>
                        </label>
                    </div>
                </div>

                {{-- Tracking ID --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-base font-bold text-gray-900">Tracking Credentials</h2>
                        <span class="text-xs font-semibold text-gray-400">Google Analytics → Data Streams</span>
                    </div>
                    
                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Measurement ID (GA4)</label>
                            <input type="text" name="measurement_id" value="{{ old('measurement_id', $saved['measurement_id'] ?? '') }}" required
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-yellow-500 rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400"
                                placeholder="G-XXXXXXXXXX">
                            <p class="mt-2 text-xs text-gray-500">Find your Measurement ID in the Web Data Stream details in Google Analytics 4.</p>
                        </div>
                    </div>
                </div>

                {{-- Google Consent Mode v2 Info --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-gray-900">Google Consent Mode v2 (DPDP)</h2>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">Active</span>
                    </div>
                    <div class="p-6 space-y-3 text-xs text-gray-600 leading-relaxed">
                        <div>
                            <p class="font-bold text-gray-900 mb-1">What to do in GA4</p>
                            <p>
                                In Google Analytics 4, go to <span class="font-semibold text-gray-800">Admin → Data collection and modification → Consent settings</span> and keep
                                <span class="font-semibold text-gray-800">"No. Do not automatically mark this data as consented."</span> selected. Your store automatically sends Consent Mode v2 signals that override it.
                            </p>
                        </div>
                        <div>
                            <p class="font-bold text-gray-900 mb-1">What will happen</p>
                            <ul class="list-disc pl-4 space-y-1">
                                <li><span class="font-semibold text-gray-800">Before consent:</span> GA4 loads with <code class="text-[11px] bg-gray-100 px-1 py-0.5 rounded">denied</code> signals and sends cookieless pings for behavioral modeling (DPDP-compliant).</li>
                                <li><span class="font-semibold text-gray-800">After consent:</span> Clicking <em>Accept</em> triggers <code class="text-[11px] bg-gray-100 px-1 py-0.5 rounded">consent update</code> (<code class="text-[11px] bg-gray-100 px-1 py-0.5 rounded">granted</code>) for full analytics &amp; conversion tracking.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="px-8 py-3 bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-bold rounded-xl transition-all shadow-sm shadow-yellow-200">
                        Save Configuration
                    </button>
                    <a href="{{ route('admin.online-store.integrations.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                        Cancel
                    </a>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-5">
                {{-- How it Works --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-4">How it works</h3>
                    <ol class="space-y-3">
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Create a GA4 Web Data Stream in Google Analytics.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Copy the "Measurement ID" (begins with "G-").
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Vyora will automatically push E-commerce events (view_item, add_to_cart, purchase) to your property.
                            </span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
