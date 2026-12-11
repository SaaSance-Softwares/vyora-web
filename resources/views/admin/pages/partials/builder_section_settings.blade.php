<div class="section-settings-panel mt-5 bg-slate-50/90 rounded-xl border border-slate-200/80 p-3.5 overflow-hidden transition-all duration-200">
    <button type="button"
        class="flex items-center gap-3 w-full text-left group"
        onclick="toggleSectionSettings(this)">
        <div class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 shadow-2xs flex items-center justify-center text-slate-600 group-hover:bg-slate-900 group-hover:text-white group-hover:border-slate-900 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="text-xs font-bold text-slate-800">Layout, Spacing & Visibility</h4>
            <p class="text-[11px] text-slate-500 truncate">Dimensions, colors, padding & device visibility</p>
        </div>
        <div class="w-6 h-6 rounded-md bg-white border border-slate-200/80 flex items-center justify-center text-slate-400">
            <svg class="section-settings-chevron w-3 h-3 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </button>

    <div class="section-settings-body hidden pt-4 mt-3 border-t border-slate-200/70 space-y-4">
        {{-- Section Dimensions --}}
        <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="text-[11px] font-semibold text-slate-600">Section Width</label>
                <div class="relative">
                    <select class="global-section-width w-full h-9 bg-white border border-slate-200 rounded-lg px-3 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 transition-all appearance-none cursor-pointer" onchange="triggerAutoSave()">
                        <option value="default">Follow Page Layout</option>
                        <option value="full">Full Width (Edge to Edge)</option>
                        <option value="contained">Boxed (Contained)</option>
                    </select>
                    <div class="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                    </div>
                </div>
            </div>
            <div class="space-y-1">
                <label class="text-[11px] font-semibold text-slate-600">Section Height</label>
                <div class="relative">
                    <select class="global-section-height w-full h-9 bg-white border border-slate-200 rounded-lg px-3 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 transition-all appearance-none cursor-pointer" onchange="triggerAutoSave()">
                        <option value="auto">Auto (Fit Content)</option>
                        <option value="small">Small (400px)</option>
                        <option value="medium">Medium (600px)</option>
                        <option value="large">Large (700px)</option>
                        <option value="fullscreen">Full Screen (100vh)</option>
                    </select>
                    <div class="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                    </div>
                </div>
            </div>
        </div>

        {{-- Colors --}}
        <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-600 block">Background Color</label>
                <div class="flex items-center gap-2">
                    <label class="flex items-center gap-1.5 px-2.5 py-1.5 bg-white rounded-lg border border-slate-200 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" class="section-has-bg rounded border-slate-300 text-violet-600 focus:ring-0" onchange="toggleBgPicker(this)">
                        <span>Custom</span>
                    </label>
                    <div class="section-bg-picker-wrapper hidden">
                        <input type="color" class="section-bg-color h-8 w-12 bg-white border border-slate-200 rounded-lg cursor-pointer p-0.5" value="#f5f5f5">
                    </div>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-600 block">Text Color</label>
                <div class="flex items-center gap-2">
                    <label class="flex items-center gap-1.5 px-2.5 py-1.5 bg-white rounded-lg border border-slate-200 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" class="section-has-text-color rounded border-slate-300 text-violet-600 focus:ring-0" onchange="toggleTextColorPicker(this)">
                        <span>Custom</span>
                    </label>
                    <div class="section-text-color-picker-wrapper hidden">
                        <input type="color" class="section-text-color h-8 w-12 bg-white border border-slate-200 rounded-lg cursor-pointer p-0.5" value="#000000">
                    </div>
                </div>
            </div>
        </div>

        {{-- Spacing --}}
        <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5 bg-white p-2.5 rounded-lg border border-slate-200/70">
                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Inner Padding</label>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-[10px] text-slate-400 block mb-0.5">Top/Btm</span>
                        <select class="section-inner-padding-y w-full h-8 bg-slate-50 border border-slate-200 rounded-md px-2 text-xs font-semibold text-slate-800 cursor-pointer">
                            <option value="0">None</option>
                            <option value="4">XS</option>
                            <option value="8">SM</option>
                            <option value="12">MD</option>
                            <option value="16">LG</option>
                            <option value="24">XL</option>
                            <option value="32">2XL</option>
                        </select>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block mb-0.5">Left/Right</span>
                        <select class="section-inner-padding-x w-full h-8 bg-slate-50 border border-slate-200 rounded-md px-2 text-xs font-semibold text-slate-800 cursor-pointer">
                            <option value="0">None</option>
                            <option value="4">XS</option>
                            <option value="8">SM</option>
                            <option value="12">MD</option>
                            <option value="16">LG</option>
                            <option value="24">XL</option>
                            <option value="32">2XL</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5 bg-white p-2.5 rounded-lg border border-slate-200/70">
                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Outer Margin</label>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-[10px] text-slate-400 block mb-0.5">Top/Btm</span>
                        <select class="section-outer-margin-y w-full h-8 bg-slate-50 border border-slate-200 rounded-md px-2 text-xs font-semibold text-slate-800 cursor-pointer">
                            <option value="0">None</option>
                            <option value="4">XS</option>
                            <option value="8">SM</option>
                            <option value="12">MD</option>
                            <option value="16">LG</option>
                            <option value="24">XL</option>
                            <option value="32">2XL</option>
                        </select>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block mb-0.5">Left/Right</span>
                        <select class="section-outer-margin-x w-full h-8 bg-slate-50 border border-slate-200 rounded-md px-2 text-xs font-semibold text-slate-800 cursor-pointer">
                            <option value="0">None</option>
                            <option value="4">XS</option>
                            <option value="8">SM</option>
                            <option value="12">MD</option>
                            <option value="16">LG</option>
                            <option value="24">XL</option>
                            <option value="32">2XL</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Visibility --}}
        <div class="space-y-1.5">
            <label class="text-[11px] font-semibold text-slate-600 block">Device Visibility</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="relative flex items-center justify-center gap-1.5 py-2 px-3 bg-white rounded-lg border border-slate-200 cursor-pointer transition-all has-[:checked]:border-slate-900 has-[:checked]:bg-slate-900 has-[:checked]:text-white text-slate-600">
                    <input type="checkbox" class="section-show-mobile hidden" checked>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span class="text-xs font-bold">Show on Mobile</span>
                </label>
                <label class="relative flex items-center justify-center gap-1.5 py-2 px-3 bg-white rounded-lg border border-slate-200 cursor-pointer transition-all has-[:checked]:border-slate-900 has-[:checked]:bg-slate-900 has-[:checked]:text-white text-slate-600">
                    <input type="checkbox" class="section-show-desktop hidden" checked>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <span class="text-xs font-bold">Show on Desktop</span>
                </label>
            </div>
        </div>
    </div>
</div>
