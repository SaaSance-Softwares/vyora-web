@extends('layouts.admin')

@section('content')
<div class="w-full space-y-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-[#003087] rounded-xl flex items-center justify-center shrink-0 shadow-sm">
                <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-.013.076-.026.175-.041.254-.93 4.778-4.005 7.201-9.138 7.201h-2.19a.563.563 0 0 0-.556.479l-1.187 7.527h-.506l-.24 1.516a.56.56 0 0 0 .554.647h3.882c.46 0 .85-.334.922-.788.06-.26.76-4.852.816-5.09a.932.932 0 0 1 .923-.788h.58c3.76 0 6.705-1.528 7.565-5.946.36-1.847.174-3.388-.777-4.471z"/>
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">{{ $integration['name'] }}</h1>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-blue-100 text-blue-800">
                        Payment Gateway
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-0.5">{{ $integration['description'] }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.online-store.integrations.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                Back to Integrations
            </a>
        </div>
    </div>

    <form action="{{ route('admin.online-store.integrations.update', 'paypal') }}" method="POST">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Form --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Status --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 mb-1">Enable Integration</h2>
                            <p class="text-sm text-gray-500">Allow customers to pay via PayPal at checkout</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="enabled" value="1" class="sr-only peer" {{ $saved['enabled'] ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                        </label>
                    </div>
                </div>

                {{-- API Credentials --}}
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-base font-bold text-gray-900">API Credentials</h2>
                        <a href="https://developer.paypal.com/dashboard/applications" target="_blank" class="text-xs font-semibold text-gray-400 hover:text-blue-600 transition-colors">PayPal Developer →</a>
                    </div>

                    <div class="p-6 space-y-6">
                        {{-- Mode Toggle --}}
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Environment</label>
                            <div class="flex gap-4">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="mode" value="sandbox" class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-600" {{ $saved['mode'] !== 'live' ? 'checked' : '' }}>
                                    <span class="text-sm font-bold text-gray-900">Sandbox (Test)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="mode" value="live" class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-600" {{ $saved['mode'] === 'live' ? 'checked' : '' }}>
                                    <span class="text-sm font-bold text-gray-900">Live Mode</span>
                                </label>
                            </div>
                        </div>

                        {{-- Client ID --}}
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Client ID</label>
                            <input type="text" name="client_id" value="{{ $saved['client_id'] }}" required
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-blue-600 rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400"
                                placeholder="AZxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                        </div>

                        {{-- Client Secret --}}
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Client Secret</label>
                            <div class="relative">
                                <input type="password" name="client_secret" id="paypalSecret" value="{{ $saved['client_secret'] }}" required
                                    class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-blue-600 rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400 pr-12"
                                    placeholder="••••••••••••••••••••">
                                <button type="button" onclick="togglePayPalSecret()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Stored encrypted in the database. Leave unchanged to keep existing secret.</p>
                        </div>

                        {{-- Webhook ID --}}
                        <div>
                            <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Webhook ID (Optional)</label>
                            <input type="text" name="webhook_id" value="{{ $saved['webhook_id'] ?? '' }}"
                                class="w-full bg-gray-50 border-0 ring-1 ring-inset ring-gray-200 focus:ring-2 focus:ring-inset focus:ring-blue-600 rounded-xl px-4 py-3 text-sm font-medium text-gray-900 placeholder:text-gray-400"
                                placeholder="WH-xxxxxxxxxxxxxxxx">
                            <p class="mt-2 text-xs text-gray-500">Used to verify incoming PayPal webhook signatures (<code class="bg-gray-100 px-1 py-0.5 rounded text-gray-600">PAYMENT.CAPTURE.COMPLETED</code>).</p>
                        </div>
                    </div>

                    <div class="bg-gray-50/70 px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                        <div id="testResult" class="text-sm font-semibold hidden"></div>
                        <button type="button" id="testBtn" onclick="testConnection()" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Test Connection
                        </button>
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
                                Create a REST API App in <a href="https://developer.paypal.com/dashboard/applications" target="_blank" class="font-bold text-blue-600 hover:underline">PayPal Developer Dashboard</a>.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Paste your Client ID & Client Secret, then test the connection.
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-gray-900 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span class="text-xs text-gray-600 leading-relaxed">
                                Add the Webhook URL below and switch to Live Mode when ready.
                            </span>
                        </li>
                    </ol>
                </div>

                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-3">Webhook URL</h3>
                    <p class="text-[11px] text-gray-500 mb-3">Add this URL in PayPal App → Webhooks</p>
                    <div class="bg-gray-50 rounded-xl p-3 flex items-center justify-between gap-2">
                        <code class="text-[11px] text-gray-700 break-all">{{ url('/api/webhooks/paypal') }}</code>
                        <button type="button" onclick="navigator.clipboard.writeText('{{ url('/api/webhooks/paypal') }}')" class="shrink-0 text-gray-400 hover:text-gray-700 transition-colors" title="Copy">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function togglePayPalSecret() {
    const input = document.getElementById('paypalSecret');
    input.type = input.type === 'password' ? 'text' : 'password';
}

async function testConnection() {
    const btn = document.getElementById('testBtn');
    const result = document.getElementById('testResult');
    btn.disabled = true;
    btn.textContent = 'Testing...';
    result.className = 'text-sm font-semibold hidden';

    try {
        const res = await fetch('{{ route('admin.online-store.integrations.paypal.test') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
        });
        const data = await res.json();
        result.className = `text-sm font-semibold flex items-center gap-2 ${data.success ? 'text-green-600' : 'text-red-600'}`;
        result.textContent = data.message;
    } catch (e) {
        result.className = 'text-sm font-semibold text-red-600 flex items-center gap-2';
        result.textContent = '✗ Network error. Please try again.';
    }

    btn.disabled = false;
    btn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg> Test Connection`;
}
</script>
@endpush
@endsection
