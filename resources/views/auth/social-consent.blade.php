<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete your Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
        
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Almost there!</h1>
            <p class="text-gray-500 text-sm">Please review our terms to complete your setup.</p>
        </div>

        <form id="consent-form" action="{{ route('social.consent.process') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="payload" value="{{ $payload }}">

            <div>
                <label for="phone_number" class="block text-sm font-semibold text-gray-900 mb-1.5">
                    Phone Number <span class="text-red-500">*</span>
                    @if(!empty($whatsappOtpEnabled))
                        <span class="text-xs font-normal text-gray-500 ml-1">(WhatsApp OTP)</span>
                    @endif
                </label>
                @php
                    $selectedCode = old('country_code', $existingCountryCode ?? '+91');
                    $countryCodes = [
                        '+91' => 'IN (+91)',
                        '+1' => 'US/CA (+1)',
                        '+44' => 'UK (+44)',
                        '+971' => 'UAE (+971)',
                        '+61' => 'AU (+61)',
                        '+65' => 'SG (+65)',
                        '+49' => 'DE (+49)',
                        '+33' => 'FR (+33)',
                        '+966' => 'SA (+966)',
                        '+81' => 'JP (+81)',
                    ];
                @endphp
                <div class="flex gap-2">
                    <select name="country_code" aria-label="Country Code"
                        class="w-32 shrink-0 px-3 py-3 rounded-xl border border-gray-200 bg-white focus:border-black focus:ring-2 focus:ring-black/10 outline-none text-sm font-medium text-gray-900">
                        @foreach($countryCodes as $code => $label)
                            <option value="{{ $code }}" {{ $selectedCode === $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number', $existingPhone ?? '') }}" required
                        inputmode="numeric" placeholder="9876543210"
                        class="flex-1 px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none text-sm text-gray-900">
                </div>
                <p class="text-gray-500 mt-1 text-xs">Required for order updates, delivery alerts, and WhatsApp notifications.</p>
                @error('country_code')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                @error('phone_number')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                @error('phone')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                <!-- Terms Consent -->
                <label class="flex items-start gap-3 cursor-pointer group">
                    <div class="flex items-center h-5 mt-0.5">
                        <input type="checkbox" name="has_consented_to_terms" value="1" required
                            class="w-5 h-5 rounded border-gray-300 text-black focus:ring-black transition-colors"
                            {{ old('has_consented_to_terms', $alreadyConsentedTerms ?? false) ? 'checked' : '' }}>
                    </div>
                    <div class="text-sm">
                        <span class="font-semibold text-gray-900">I agree to the Terms of Service & Privacy Policy</span>
                        <p class="text-gray-500 mt-1 text-xs">Required to create your account and process orders.</p>
                        @error('has_consented_to_terms')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </label>

                <hr class="border-gray-200">

                <!-- Marketing Consent -->
                <label class="flex items-start gap-3 cursor-pointer group">
                    <div class="flex items-center h-5 mt-0.5">
                        <input type="checkbox" name="has_consented_to_marketing" value="1"
                            class="w-5 h-5 rounded border-gray-300 text-black focus:ring-black transition-colors"
                            {{ old('has_consented_to_marketing') ? 'checked' : '' }}>
                    </div>
                    <div class="text-sm">
                        <span class="font-medium text-gray-900">I want to receive offers & updates</span>
                        <p class="text-gray-500 mt-1 text-xs">Optional. We'll send you exclusive discounts.</p>
                    </div>
                </label>
            </div>

            @if(!empty($whatsappOtpEnabled))
                <div id="otp-section" class="{{ ($errors->has('otp') || old('otp')) ? '' : 'hidden' }} space-y-2 bg-gray-50 p-4 rounded-xl border border-gray-200">
                    <div class="flex items-center justify-between">
                        <label for="otp" class="block text-sm font-semibold text-gray-900">
                            Enter 6-digit WhatsApp OTP <span class="text-red-500">*</span>
                        </label>
                        <button type="button" id="resend-otp-btn" class="text-xs font-semibold text-black underline hover:text-gray-700">
                            Resend OTP
                        </button>
                    </div>
                    <input type="text" id="otp" name="otp" value="{{ old('otp', '') }}" maxlength="6" inputmode="numeric" pattern="\d{6}"
                        placeholder="000000"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white focus:border-black focus:ring-2 focus:ring-black/10 outline-none text-center text-lg font-mono tracking-[0.4em] text-gray-900">
                    @error('otp')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <p id="otp-ajax-error" class="hidden text-red-500 text-xs bg-red-50 border border-red-200 rounded-lg px-3 py-2"></p>
                <p id="otp-ajax-success" class="hidden text-green-700 text-xs bg-green-50 border border-green-200 rounded-lg px-3 py-2"></p>

                <button type="submit" id="consent-submit-btn"
                    class="w-full bg-black hover:bg-gray-900 text-white font-semibold py-3.5 px-4 rounded-xl transition-all shadow-md hover:shadow-lg focus:ring-2 focus:ring-black focus:ring-offset-2">
                    {{ ($errors->has('otp') || old('otp')) ? 'Verify OTP & Create Account' : 'Send WhatsApp OTP & Continue' }}
                </button>
            @else
                <button type="submit" 
                    class="w-full bg-black hover:bg-gray-900 text-white font-semibold py-3.5 px-4 rounded-xl transition-all shadow-md hover:shadow-lg focus:ring-2 focus:ring-black focus:ring-offset-2">
                    Create Account
                </button>
            @endif
        </form>

    </div>

    @if(!empty($whatsappOtpEnabled))
    <script>
        (function () {
            const form = document.getElementById('consent-form');
            const otpSection = document.getElementById('otp-section');
            const otpInput = document.getElementById('otp');
            const submitBtn = document.getElementById('consent-submit-btn');
            const resendBtn = document.getElementById('resend-otp-btn');
            const errBox = document.getElementById('otp-ajax-error');
            const okBox = document.getElementById('otp-ajax-success');
            let otpSent = {{ ($errors->has('otp') || old('otp')) ? 'true' : 'false' }};

            function showError(msg) {
                errBox.textContent = msg;
                errBox.classList.remove('hidden');
                okBox.classList.add('hidden');
            }

            function showSuccess(msg) {
                okBox.textContent = msg;
                okBox.classList.remove('hidden');
                errBox.classList.add('hidden');
            }

            async function requestOtp() {
                errBox.classList.add('hidden');
                okBox.classList.add('hidden');
                submitBtn.disabled = true;
                const prevText = submitBtn.textContent;
                submitBtn.textContent = 'Sending OTP...';

                try {
                    const formData = new FormData(form);
                    const res = await fetch(@json(route('social.consent.send-otp')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': formData.get('_token')
                        },
                        body: formData
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors)[0][0] : (data?.error || data?.message || 'Failed to send OTP.');
                        showError(firstErr);
                        submitBtn.textContent = prevText;
                        return;
                    }

                    if (data.requires_otp === false) {
                        otpSent = true;
                        form.submit();
                        return;
                    }

                    otpSent = true;
                    otpSection.classList.remove('hidden');
                    otpInput.required = true;
                    otpInput.focus();
                    submitBtn.textContent = 'Verify OTP & Create Account';
                    showSuccess(data.message || 'OTP sent to your WhatsApp number.');
                } catch (e) {
                    showError('Network error while sending OTP. Please try again.');
                    submitBtn.textContent = prevText;
                } finally {
                    submitBtn.disabled = false;
                }
            }

            form.addEventListener('submit', function (e) {
                if (!otpSent) {
                    e.preventDefault();
                    requestOtp();
                }
            });

            resendBtn.addEventListener('click', function () {
                requestOtp();
            });
        })();
    </script>
    @endif

</body>
</html>
