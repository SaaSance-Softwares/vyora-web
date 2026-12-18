@extends('layouts.admin')

@section('header', 'Admin Setting')

@section('content')
<form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="w-full space-y-6 pb-24">
        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Admin Settings</h1>
                <p class="text-sm text-gray-500 mt-0.5">Update your administrator profile, contact info, and account password.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-black transition-colors shadow-sm">
                    Save Changes
                </button>
            </div>
        </div>

        {{-- ── PROFILE INFORMATION ─────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <div class="flex items-center space-x-4 mb-6">
                <div class="w-12 h-12 bg-gray-900 rounded-xl flex items-center justify-center text-white text-lg font-black shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Profile Information</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Update your account name, email address, and phone number.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                        placeholder="e.g. +91 9876543210"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
            </div>
        </div>

        {{-- ── SECURITY ─────────────────────────────────── --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-6">
            <h3 class="text-base font-bold text-gray-900 mb-1">Change Password</h3>
            <p class="text-xs text-gray-500 mb-6">To update your password, fill in the fields below. Leave empty if you don't want to change it.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">New Password</label>
                    <input type="password" name="password" autocomplete="new-password"
                        placeholder="Min 8 characters"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Confirm New Password</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password"
                        placeholder="Re-enter password"
                        class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                </div>
            </div>
        </div>
    </div>

    {{-- ── STICKY SAVE BAR ──────────────────────────────── --}}
    <div class="bg-gray-50 border-t border-gray-200 p-5 flex justify-end rounded-b-lg mt-6">
        <button type="submit" class="bg-gray-900 text-white px-8 py-2.5 rounded-lg font-bold text-sm hover:bg-black transition-colors">
            Save Changes
        </button>
    </div>
</form>
@endsection
