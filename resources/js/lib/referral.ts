import api from './api';

const STORAGE_KEY = 'vyora_ref';
const EXPIRY_KEY = 'vyora_ref_expires_at';
const TRACKED_SESSION_KEY = 'vyora_ref_tracked_code';

export function getStoredReferralCode(): string | null {
    try {
        const code = localStorage.getItem(STORAGE_KEY);
        const expiresAt = localStorage.getItem(EXPIRY_KEY);
        if (code && expiresAt) {
            if (Date.now() < Number(expiresAt)) {
                return code;
            }
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem(EXPIRY_KEY);
        }

        const match = document.cookie.match(/(?:^|;\s*)vyora_ref=([^;]+)/);
        if (match && match[1]) {
            const cookieCode = decodeURIComponent(match[1]).trim();
            if (/^[A-Za-z0-9_-]{4,32}$/.test(cookieCode)) {
                return cookieCode;
            }
        }
    } catch {
        // Ignore storage errors
    }
    return null;
}

function persistReferralCode(code: string, attributionDays = 30) {
    try {
        const clean = code.trim().toUpperCase();
        const expiresAt = Date.now() + attributionDays * 24 * 60 * 60 * 1000;
        localStorage.setItem(STORAGE_KEY, clean);
        localStorage.setItem(EXPIRY_KEY, String(expiresAt));
        document.cookie = `vyora_ref=${encodeURIComponent(clean)}; max-age=${attributionDays * 86400}; path=/; SameSite=Lax`;
    } catch {
        // Ignore storage errors
    }
}

export async function captureReferralFromUrl(): Promise<void> {
    try {
        const params = new URLSearchParams(window.location.search);
        const ref = params.get('ref');
        if (!ref || !ref.trim()) {
            return;
        }

        const cleanCode = ref.trim().toUpperCase();
        persistReferralCode(cleanCode, 30);

        if (sessionStorage.getItem(TRACKED_SESSION_KEY) === cleanCode) {
            return;
        }

        const res = await api.post('/api/referrals/track', {
            referral_code: cleanCode,
            landing_url: window.location.href,
        });

        if (res.data?.valid) {
            persistReferralCode(res.data.referral_code || cleanCode, res.data.attribution_days || 30);
            sessionStorage.setItem(TRACKED_SESSION_KEY, cleanCode);
        }
    } catch {
        // Non-blocking
    }
}
