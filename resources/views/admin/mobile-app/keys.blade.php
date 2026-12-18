@extends('layouts.admin')

@section('header', 'Mobile App - API & Security Keys')

@section('content')
<div class="w-full space-y-6 pb-20" x-data="{
    apiKey: '{{ $apiKey ?? '' }}',
    saltKey: '{{ $saltKey ?? '' }}',
    showApiKey: false,
    showSaltKey: false,
    copiedApi: false,
    copiedSalt: false,
    showRotateModal: false,
    showRevokeModal: false,
    copyText(text, type) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            if (type === 'api') {
                this.copiedApi = true;
                setTimeout(() => this.copiedApi = false, 2000);
            } else {
                this.copiedSalt = true;
                setTimeout(() => this.copiedSalt = false, 2000);
            }
        });
    }
}">

    {{-- Header & Subtitle --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight">API Key & App Build Security</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your store's Mobile API Key and Salt Key, configure bundle identifiers, and control app compilation access.</p>
        </div>

        @if(!empty($apiKey))
            <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $buildEnabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    <span class="w-2 h-2 rounded-full mr-2 {{ $buildEnabled ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                    {{ $buildEnabled ? 'App Build Active' : 'App Build Off' }}
                </span>
            </div>
        @endif
    </div>

    @if(empty($apiKey))
        {{-- ── INITIAL STATE: NO KEYS GENERATED YET ── --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8 sm:p-12 text-center shadow-sm">
            <div class="w-20 h-20 bg-gray-50 border border-gray-200 rounded-3xl mx-auto flex items-center justify-center mb-6 shadow-inner">
                <svg class="w-10 h-10 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                </svg>
            </div>
            
            <h2 class="text-2xl font-black text-gray-900 tracking-tight mb-2">No Security Keys Generated</h2>
            <p class="text-sm text-gray-500 max-w-2xl mx-auto mb-8 leading-relaxed">
                To protect your store and catalog against unauthorized mobile builds and API scraping, external apps cannot connect without an authorized <span class="font-bold text-gray-800">API Key</span> and <span class="font-bold text-gray-800">Salt Key</span>. Generating your keys will allow you to enable the <span class="font-bold text-gray-800">App Build</span> feature and unlock the Dashboard, Analytics, and UI Customisation modules.
            </p>

            <form action="{{ route('admin.mobile-app.keys.generate') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center px-6 py-3.5 bg-black hover:bg-gray-800 text-white text-sm font-bold rounded-xl transition shadow-lg hover:shadow-black/20 transform hover:-translate-y-0.5">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Generate API & Salt Keys
                </button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-12 pt-8 border-t border-gray-100 text-left">
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <div class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-700 mb-3 font-mono font-bold text-xs">01</div>
                    <p class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-1">Dual Key Architecture</p>
                    <p class="text-xs text-gray-500 leading-relaxed">API Key identifies the client while the Salt Key signs and verifies cryptographic payloads.</p>
                </div>
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <div class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-700 mb-3 font-mono font-bold text-xs">02</div>
                    <p class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-1">Bundle Protection</p>
                    <p class="text-xs text-gray-500 leading-relaxed">Bind requests exclusively to your verified Android Package Name & iOS Bundle ID.</p>
                </div>
                <div class="p-4 rounded-xl bg-gray-50/70 border border-gray-100">
                    <div class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-700 mb-3 font-mono font-bold text-xs">03</div>
                    <p class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-1">Commercial Safety</p>
                    <p class="text-xs text-gray-500 leading-relaxed">Revoke or rotate both keys instantly if an unauthorized build or leak is detected.</p>
                </div>
            </div>
        </div>

    @else
        {{-- ── ACTIVE STATE: 2 KEYS ARE CONFIGURED ── --}}
        
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-gray-100 gap-4">
                <div>
                    <h3 class="text-lg font-black text-gray-900 tracking-tight">Active Security Keys</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Two-key security: API Key identifies the mobile application client and Salt Key verifies cryptographic request signatures.</p>
                </div>
                <div class="flex items-center space-x-2 text-xs text-gray-500">
                    <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <span>Created: {{ $keyCreatedAt ? \Carbon\Carbon::parse($keyCreatedAt)->format('d M Y, h:i A') : 'Active' }}</span>
                </div>
            </div>

            {{-- KEY 1: API KEY (MASKED) --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        1. API Key (Client Identifier)
                    </label>
                    <span class="text-[11px] text-gray-400">Header: <code class="font-mono bg-gray-100 px-1 py-0.5 rounded text-gray-700">X-Vyora-App-Key</code></span>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 flex flex-col md:flex-row items-center justify-between gap-3">
                    <div class="w-full flex items-center space-x-3 overflow-hidden">
                        <div class="w-8 h-8 rounded-lg bg-gray-900 text-white flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-mono text-sm font-semibold text-gray-900 truncate" x-text="showApiKey ? apiKey : '{{ substr($apiKey, 0, 8) }}••••••••••••••••••••••••••••••••{{ substr($apiKey, -4) }}'"></p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-shrink-0 w-full md:w-auto justify-end">
                        <button type="button" @click="showApiKey = !showApiKey" class="px-3 py-1.5 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-bold rounded-lg transition inline-flex items-center">
                            <span x-text="showApiKey ? 'Hide' : 'Reveal'"></span>
                        </button>
                        <button type="button" @click="copyText(apiKey, 'api')" class="px-3.5 py-1.5 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-lg transition inline-flex items-center shadow-sm">
                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                            <span x-text="copiedApi ? 'Copied!' : 'Copy Key'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- KEY 2: SALT KEY (MASKED) --}}
            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        2. Salt Key (Cryptographic HMAC Salt)
                    </label>
                    <span class="text-[11px] text-gray-400">Header: <code class="font-mono bg-gray-100 px-1 py-0.5 rounded text-gray-700">X-Vyora-Signature</code> / <code class="font-mono bg-gray-100 px-1 py-0.5 rounded text-gray-700">X-Vyora-Salt-Key</code></span>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 flex flex-col md:flex-row items-center justify-between gap-3">
                    <div class="w-full flex items-center space-x-3 overflow-hidden">
                        <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-mono text-sm font-semibold text-gray-900 truncate" x-text="showSaltKey ? saltKey : '{{ substr($saltKey ?? '', 0, 8) }}••••••••••••••••••••••••••••••••{{ substr($saltKey ?? '', -4) }}'"></p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-shrink-0 w-full md:w-auto justify-end">
                        <button type="button" @click="showSaltKey = !showSaltKey" class="px-3 py-1.5 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-bold rounded-lg transition inline-flex items-center">
                            <span x-text="showSaltKey ? 'Hide' : 'Reveal'"></span>
                        </button>
                        <button type="button" @click="copyText(saltKey, 'salt')" class="px-3.5 py-1.5 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-lg transition inline-flex items-center shadow-sm">
                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                            <span x-text="copiedSalt ? 'Copied!' : 'Copy Salt'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Actions: Rotate / Revoke --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pt-4 border-t border-gray-100 text-xs gap-3">
                @if($buildEnabled)
                    <div class="flex items-center space-x-2 text-amber-700 bg-amber-50 px-3 py-1.5 rounded-lg border border-amber-200">
                        <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        <span>Keys are locked while <strong>App Build Mode is active</strong>. Turn off App Build to rotate or revoke credentials.</span>
                    </div>
                    <div class="flex items-center space-x-3 opacity-40 cursor-not-allowed select-none">
                        <span class="text-gray-400 font-semibold inline-flex items-center">
                            <svg class="w-3.5 h-3.5 mr-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            Rotate Keys
                        </span>
                        <span class="text-gray-300">|</span>
                        <span class="text-gray-400 font-semibold inline-flex items-center">
                            Revoke Keys
                        </span>
                    </div>
                @else
                    <span class="text-gray-400">Need to rotate or revoke credentials?</span>
                    <div class="flex items-center space-x-3">
                        <button type="button" @click="showRotateModal = true" class="text-gray-700 hover:text-black font-semibold transition inline-flex items-center">
                            <svg class="w-3.5 h-3.5 mr-1 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Rotate Keys
                        </button>
                        <span class="text-gray-300">|</span>
                        <button type="button" @click="showRevokeModal = true" class="text-rose-600 hover:text-rose-700 font-semibold transition inline-flex items-center">
                            <svg class="w-3.5 h-3.5 mr-1 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Revoke Keys
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- 2. App Build & Platform Settings --}}
        <form action="{{ route('admin.mobile-app.settings.update') }}" method="POST" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 shadow-sm space-y-6">
            @csrf

            <div>
                <h3 class="text-lg font-black text-gray-900 tracking-tight">App Build & Access Control</h3>
                <p class="text-xs text-gray-500 mt-0.5">Toggle live app compilation readiness and lock requests to your authorized bundle identifiers.</p>
            </div>

            {{-- Master Switch: App Build --}}
            <div class="flex items-center justify-between p-5 rounded-xl border {{ $buildEnabled ? 'bg-emerald-50/50 border-emerald-200' : 'bg-gray-50 border-gray-200' }}">
                <div class="space-y-1 pr-4">
                    <div class="flex items-center space-x-2">
                        <h4 class="text-sm font-bold text-gray-900">App Build Mode</h4>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded {{ $buildEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' }}">
                            {{ $buildEnabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500">
                        When enabled, the App Dashboard, App Analytics, and App UI Customisation modules are unlocked, and the mobile app is authorized to connect.
                    </p>
                </div>

                <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                    <input type="checkbox" name="build_enabled" value="1" {{ $buildEnabled ? 'checked' : '' }} class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                </label>
            </div>

            {{-- Bundle ID --}}
            <div class="space-y-2">
                <label for="bundle_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Allowed Bundle ID / Package Name (Recommended)
                </label>
                <div class="max-w-xl">
                    <input type="text" name="bundle_id" id="bundle_id" value="{{ old('bundle_id', $bundleId) }}" placeholder="e.g. com.vyora.user_app" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:border-black focus:ring-1 focus:ring-black text-sm font-mono placeholder-gray-400">
                </div>
                <p class="text-xs text-gray-400">Rejects mobile requests if the caller application bundle ID does not match this identifier.</p>
            </div>

            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-black hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition shadow-sm">
                    Save Settings
                </button>
            </div>
        </form>

        {{-- 3. Unlocked Modules Preview (Only when App Build is ON) --}}
        @if($buildEnabled)
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-gray-900 tracking-tight">Unlocked Mobile App Suite</h3>
                        <p class="text-xs text-gray-500">Access your live app overview, telemetry, and design customization.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <a href="{{ route('admin.mobile-app.dashboard') }}" class="group p-5 bg-white rounded-2xl border border-gray-100 shadow-sm hover:border-black hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-gray-100 group-hover:bg-black group-hover:text-white text-gray-800 flex items-center justify-center mb-3 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900 mb-1 group-hover:text-black">App Dashboard</h4>
                        <p class="text-xs text-gray-500">View build status, target platforms (iOS/Android), and releases.</p>
                    </a>

                    <a href="{{ route('admin.mobile-app.analytics') }}" class="group p-5 bg-white rounded-2xl border border-gray-100 shadow-sm hover:border-black hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-gray-100 group-hover:bg-black group-hover:text-white text-gray-800 flex items-center justify-center mb-3 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900 mb-1 group-hover:text-black">App Analytics</h4>
                        <p class="text-xs text-gray-500">Real-time mobile engagement, active devices, and checkout metrics.</p>
                    </a>

                    <a href="{{ route('admin.mobile-app.ui') }}" class="group p-5 bg-white rounded-2xl border border-gray-100 shadow-sm hover:border-black hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-gray-100 group-hover:bg-black group-hover:text-white text-gray-800 flex items-center justify-center mb-3 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900 mb-1 group-hover:text-black">App UI Customisation</h4>
                        <p class="text-xs text-gray-500">Branding theme colors, splash screen icons, and banner slots.</p>
                    </a>
                </div>
            </div>
        @else
            <div class="p-6 rounded-2xl bg-gray-50 border border-gray-200 text-center">
                <div class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center mx-auto mb-3 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <h4 class="text-sm font-bold text-gray-800 mb-1">App Build Mode is Off</h4>
                <p class="text-xs text-gray-500 max-w-md mx-auto">Toggle the <span class="font-semibold text-gray-700">App Build Mode</span> switch above to ON and click <span class="font-semibold text-gray-700">Save Settings</span> to unlock the App Dashboard, Analytics, and UI Customisation pages.</p>
            </div>
        @endif

    @endif

    {{-- Rotate Keys Modal --}}
    <div x-show="showRotateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
        <div @click.away="showRotateModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Rotate API & Salt Keys?</h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                    Generating new credentials will immediately invalidate the current keys. Existing mobile app builds will lose API connectivity until updated with the new credentials.
                </p>
            </div>
            <div class="flex items-center justify-end space-x-3 pt-2">
                <button type="button" @click="showRotateModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900">Cancel</button>
                <form action="{{ route('admin.mobile-app.keys.regenerate') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition">Yes, Rotate Keys</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Revoke Keys Modal --}}
    <div x-show="showRevokeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
        <div @click.away="showRevokeModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <div class="w-12 h-12 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Revoke All Mobile Credentials?</h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                    This will permanently delete both the API Key and Salt Key and turn off App Build mode. All mobile app builds and external mobile requests will be completely blocked.
                </p>
            </div>
            <div class="flex items-center justify-end space-x-3 pt-2">
                <button type="button" @click="showRevokeModal = false" class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900">Cancel</button>
                <form action="{{ route('admin.mobile-app.keys.revoke') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition">Yes, Revoke Keys</button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
