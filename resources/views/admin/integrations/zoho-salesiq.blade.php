@extends('layouts.admin')

@section('content')
<div class="w-full space-y-6">

    {{-- Header --}}
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 bg-white border border-gray-200 rounded-xl flex items-center justify-center shrink-0 shadow-sm p-2">
            <img src="{{ asset('images/integrations/zoho-salesiq.png') }}" alt="Zoho SalesIQ" class="w-8 h-8 object-contain" />
        </div>
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $integration['name'] }}</h1>
                <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase tracking-widest rounded-full border border-emerald-100">
                    Live Chat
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
                            <p class="text-sm text-gray-500">Show the Zoho SalesIQ chat widget on your storefront</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="enabled" value="1" class="sr-only peer" {{ $saved['enabled'] ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </label>
                    </div>
                </div>

                {{-- Widget Settings --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-base font-bold text-gray-900">Widget Configuration</h2>
                        <span class="text-xs font-semibold text-gray-400">Zoho SalesIQ → Settings → Websites</span>
                    </div>

                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Widget Script URL (or paste full Zoho snippet)</label>
                            <input type="text" name="widget_url" value="{{ old('widget_url', $saved['salesiq_widget_url'] ?? '') }}" required
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-emerald-500 rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400 font-mono"
                                placeholder="https://salesiq.zohopublic.in/widget?wc=...">
                            <p class="mt-2 text-xs text-gray-500">Paste either the <code class="bg-gray-100 px-1 py-0.5 rounded">https://salesiq.zohopublic...</code> URL or the full Zoho SalesIQ embed snippet — the widget URL will be extracted automatically.</p>
                            @error('widget_url')
                                <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Performance Load Delay</label>
                            <select name="delay_seconds" class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-emerald-500 rounded-xl px-4 py-3 text-sm font-medium text-gray-900">
                                @php $curDelay = (string) old('delay_seconds', $saved['salesiq_delay_seconds'] ?? '6'); @endphp
                                <option value="3" {{ $curDelay === '3' ? 'selected' : '' }}>3 seconds after load (or first tap)</option>
                                <option value="6" {{ $curDelay === '6' ? 'selected' : '' }}>6 seconds after load (or first tap — Recommended)</option>
                                <option value="8" {{ $curDelay === '8' ? 'selected' : '' }}>8 seconds after load (or first tap)</option>
                                <option value="0" {{ $curDelay === '0' ? 'selected' : '' }}>Immediately on window load</option>
                            </select>
                            <p class="mt-2 text-xs text-gray-500">Delaying SalesIQ prevents its heavy bundle and 7 preconnects from slowing down mobile LCP and interaction time (INP). It still loads immediately on the visitor's first tap.</p>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                        Save Configuration
                    </button>
                    <a href="{{ route('admin.online-store.integrations.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                        Cancel
                    </a>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-5">
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-4">How it works</h3>
                    <ol class="space-y-3">
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Copy your widget URL or embed snippet from Zoho SalesIQ.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Remove the old SalesIQ script from <strong>Custom Code</strong> so it isn't loaded twice.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Storefront loads it automatically with your chosen delay (and never on Admin or POS pages).
                            </span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
