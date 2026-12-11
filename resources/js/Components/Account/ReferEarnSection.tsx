import React, { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import api from '../../lib/api';
import {
    Check,
    Clock,
    Copy,
    ExternalLink,
    Gift,
    IndianRupee,
    Link2,
    MousePointerClick,
    Share2,
    ShieldAlert,
    ShoppingBag,
    Sparkles,
    Tag,
} from 'lucide-react';

interface CommissionItem {
    id: number;
    order_number: string;
    order_net_amount: number;
    commission_amount: number;
    status: 'pending' | 'hold_return_window' | 'available' | 'cancelled';
    delivered_at: string | null;
    eligible_at: string | null;
    days_until_unlock: number | null;
    unlocked_at: string | null;
    cancellation_reason: string | null;
    created_at: string;
}

interface RedemptionItem {
    id: number;
    amount: number;
    reward_type: 'gift_card' | 'coupon' | 'cashout';
    payout_method?: 'upi' | 'bank' | null;
    reward_code: string | null;
    utr_reference?: string | null;
    admin_notes?: string | null;
    status: string;
    created_at: string;
}

interface PayoutDetails {
    upi_id: string | null;
    bank_account_name: string | null;
    bank_account_number: string | null;
    bank_ifsc: string | null;
    bank_name: string | null;
    is_complete: boolean;
}

const FALLING_SYMBOLS = [
    { char: '₹', left: '6%', size: 'text-2xl', color: 'text-emerald-400/40', duration: '6.5s', delay: '0s' },
    { char: '%', left: '16%', size: 'text-xl', color: 'text-indigo-400/35', duration: '8s', delay: '1.2s' },
    { char: '✦', left: '26%', size: 'text-lg', color: 'text-amber-400/45', duration: '7.2s', delay: '2.5s' },
    { char: '₹', left: '38%', size: 'text-3xl', color: 'text-gray-300/60', duration: '9s', delay: '0.6s' },
    { char: '%', left: '50%', size: 'text-2xl', color: 'text-emerald-400/35', duration: '6.8s', delay: '3.1s' },
    { char: '₹', left: '62%', size: 'text-xl', color: 'text-amber-400/40', duration: '7.8s', delay: '1.8s' },
    { char: '✦', left: '74%', size: 'text-2xl', color: 'text-indigo-400/30', duration: '8.4s', delay: '0.4s' },
    { char: '%', left: '84%', size: 'text-3xl', color: 'text-gray-300/60', duration: '7.4s', delay: '2.2s' },
    { char: '₹', left: '93%', size: 'text-xl', color: 'text-emerald-400/40', duration: '6.2s', delay: '3.8s' },
];

function FallingRewardsBackdrop() {
    return (
        <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden select-none">
            <div className="absolute -top-16 left-1/4 w-64 h-32 rounded-full bg-indigo-100/70 blur-3xl" />
            <div className="absolute -top-12 right-1/4 w-56 h-32 rounded-full bg-emerald-100/60 blur-3xl" />
            {FALLING_SYMBOLS.map((item, idx) => (
                <span
                    key={idx}
                    style={{
                        left: item.left,
                        top: '-10%',
                        ['--fall-duration' as any]: item.duration,
                        ['--fall-delay' as any]: item.delay,
                    }}
                    className={`absolute font-black ${item.color} ${item.size} animate-refer-fall`}
                >
                    {item.char}
                </span>
            ))}
        </div>
    );
}

interface ReferralDashboardData {
    program_enabled: boolean;
    enrolled: boolean;
    status: 'invited' | 'pending' | 'active' | 'suspended' | null;
    referral_code?: string;
    code_locked?: boolean;
    tracking_url?: string;
    stats?: {
        total_clicks: number;
        unique_clicks: number;
        total_purchases: number;
        pending_balance: number;
        available_balance: number;
        redeemed_balance: number;
        lifetime_earned: number;
        payout_threshold: number;
        threshold_progress_percent: number;
        can_redeem: boolean;
    };
    settings: {
        commission_type: 'percentage' | 'flat';
        commission_value: number;
        payout_threshold: number;
        return_window_days: number;
        allow_gift_card: boolean;
        allow_coupon: boolean;
        allow_cashout: boolean;
    };
    payout_details?: PayoutDetails;
    mini_store?: {
        enabled: boolean;
        url: string;
        store_title: string;
        store_bio: string;
        avatar_url: string | null;
        banner_url: string | null;
        category_ids: number[];
        product_ids: number[];
    };
    commissions?: CommissionItem[];
    redemptions?: RedemptionItem[];
}

export default function ReferEarnSection() {
    const { settings: pageSettings } = usePage().props as any;
    const storeName = pageSettings?.store_name || 'Vyora';
    const [data, setData] = useState<ReferralDashboardData | null>(null);
    const [loading, setLoading] = useState(true);
    const [actionLoading, setActionLoading] = useState(false);
    const [copied, setCopied] = useState(false);
    const [copiedCode, setCopiedCode] = useState<string | null>(null);
    const getInitialMainTab = (): 'earnings' | 'payout-details' | 'mini-store' => {
        if (typeof window !== 'undefined') {
            const s = new URLSearchParams(window.location.search).get('section');
            if (s === 'mini-store' || s === 'payout-details' || s === 'earnings') {
                return s;
            }
        }
        return 'earnings';
    };
    const [mainTab, setMainTab] = useState<'earnings' | 'payout-details' | 'mini-store'>(getInitialMainTab);
    const [historyTab, setHistoryTab] = useState<'commissions' | 'redemptions'>('commissions');
    const [redeemAmount, setRedeemAmount] = useState('');
    const [rewardType, setRewardType] = useState<'gift_card' | 'coupon' | 'cashout'>('cashout');
    const [payoutMethod, setPayoutMethod] = useState<'upi' | 'bank'>('upi');
    const [payoutForm, setPayoutForm] = useState({
        upi_id: '',
        bank_account_name: '',
        bank_account_number: '',
        bank_ifsc: '',
        bank_name: '',
    });
    const [savingPayout, setSavingPayout] = useState(false);
    const [editingCode, setEditingCode] = useState(false);
    const [customCode, setCustomCode] = useState('');
    const [codeCheck, setCodeCheck] = useState<{ checking: boolean; available: boolean | null; message: string | null }>({
        checking: false,
        available: null,
        message: null,
    });
    const [savingCode, setSavingCode] = useState(false);
    const [miniStoreForm, setMiniStoreForm] = useState({
        store_title: '',
        store_bio: '',
        mini_store_enabled: true,
        category_ids: [] as number[],
        product_ids: [] as number[],
    });
    const [avatarFile, setAvatarFile] = useState<File | null>(null);
    const [bannerFile, setBannerFile] = useState<File | null>(null);
    const [avatarPreview, setAvatarPreview] = useState<string | null>(null);
    const [bannerPreview, setBannerPreview] = useState<string | null>(null);
    const [storeOptions, setStoreOptions] = useState<{
        loaded: boolean;
        categories: { id: number; name: string; slug: string }[];
        products: { id: number; name: string; slug: string; price_formatted: string; image: string | null; category?: string }[];
    }>({ loaded: false, categories: [], products: [] });
    const [productSearch, setProductSearch] = useState('');
    const [savingMiniStore, setSavingMiniStore] = useState(false);
    const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string; code?: string } | null>(null);

    const loadDashboard = async () => {
        setLoading(true);
        try {
            const res = await api.get('/api/referrals/dashboard');
            setData(res.data);
            if (res.data?.referral_code) {
                setCustomCode(res.data.referral_code);
            }
            if (res.data?.mini_store) {
                setMiniStoreForm({
                    store_title: res.data.mini_store.store_title || '',
                    store_bio: res.data.mini_store.store_bio || '',
                    mini_store_enabled: Boolean(res.data.mini_store.enabled),
                    category_ids: res.data.mini_store.category_ids || [],
                    product_ids: res.data.mini_store.product_ids || [],
                });
                setAvatarPreview(res.data.mini_store.avatar_url || null);
                setBannerPreview(res.data.mini_store.banner_url || null);
            }
            if (res.data?.payout_details) {
                setPayoutForm({
                    upi_id: res.data.payout_details.upi_id || '',
                    bank_account_name: res.data.payout_details.bank_account_name || '',
                    bank_account_number: res.data.payout_details.bank_account_number || '',
                    bank_ifsc: res.data.payout_details.bank_ifsc || '',
                    bank_name: res.data.payout_details.bank_name || '',
                });
            }
            if (res.data?.stats?.available_balance >= res.data?.settings?.payout_threshold) {
                setRedeemAmount(String(Math.floor(res.data.stats.available_balance)));
            } else if (res.data?.settings?.payout_threshold) {
                setRedeemAmount(String(res.data.settings.payout_threshold));
            }
            if (res.data?.settings) {
                if (res.data.settings.allow_cashout) {
                    setRewardType('cashout');
                } else if (res.data.settings.allow_gift_card) {
                    setRewardType('gift_card');
                } else if (res.data.settings.allow_coupon) {
                    setRewardType('coupon');
                }
            }
        } catch {
            setFeedback({ type: 'error', text: 'Unable to load Refer & Earn details.' });
        } finally {
            setLoading(false);
        }
    };

    const handleMainTabChange = (tab: 'earnings' | 'payout-details' | 'mini-store') => {
        setMainTab(tab);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('section', tab);
            window.history.replaceState({}, '', url.toString());
        }
        if (tab === 'mini-store') {
            loadMiniStoreOptions();
        }
    };

    useEffect(() => {
        loadDashboard();
        if (mainTab === 'mini-store') {
            loadMiniStoreOptions();
        }
    }, []);

    const copyText = (text: string, codeKey?: string) => {
        navigator.clipboard.writeText(text);
        if (codeKey) {
            setCopiedCode(codeKey);
            setTimeout(() => setCopiedCode(null), 2000);
        } else {
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        }
    };

    const handleAcceptInvite = async () => {
        setActionLoading(true);
        setFeedback(null);
        try {
            const res = await api.post('/api/referrals/accept-invite');
            setFeedback({ type: 'success', text: res.data.message || 'Referral link activated!' });
            await loadDashboard();
        } catch (err: any) {
            setFeedback({ type: 'error', text: err.response?.data?.message || 'Could not accept invite.' });
        } finally {
            setActionLoading(false);
        }
    };

    const handleRequestAccess = async (e?: React.FormEvent) => {
        if (e) e.preventDefault();
        const trimmed = customCode.trim().toUpperCase();
        if (trimmed.length > 0 && (trimmed.length < 4 || trimmed.length > 20 || !/^[A-Z0-9_-]+$/.test(trimmed))) {
            setCodeCheck({
                checking: false,
                available: false,
                message: 'Referral code must be 4–20 characters (letters, numbers, - and _ only).',
            });
            return;
        }

        setActionLoading(true);
        setFeedback(null);
        try {
            const res = await api.post('/api/referrals/request-access', {
                code: trimmed || undefined,
            });
            setFeedback({ type: 'success', text: res.data.message || 'Application submitted!' });
            await loadDashboard();
        } catch (err: any) {
            setFeedback({ type: 'error', text: err.response?.data?.message || 'Could not submit request.' });
        } finally {
            setActionLoading(false);
        }
    };

    const handleCodeInputChange = (value: string) => {
        const sanitized = value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
        setCustomCode(sanitized);
        if (sanitized.length > 0 && sanitized.length < 4) {
            setCodeCheck({ checking: false, available: false, message: 'Must be at least 4 characters (4–20 chars).' });
        } else {
            setCodeCheck({ checking: false, available: null, message: null });
        }
    };

    const handleCheckCodeAvailability = async () => {
        const trimmed = customCode.trim().toUpperCase();
        if (trimmed.length < 4 || trimmed.length > 20) {
            setCodeCheck({ checking: false, available: false, message: 'Referral code must be 4 to 20 characters.' });
            return;
        }
        if (!/^[A-Z0-9_-]+$/.test(trimmed)) {
            setCodeCheck({ checking: false, available: false, message: 'Only letters, numbers, - and _ are allowed.' });
            return;
        }

        setCodeCheck({ checking: true, available: null, message: null });
        try {
            const res = await api.get(`/api/referrals/check-code?code=${encodeURIComponent(trimmed)}`);
            setCodeCheck({
                checking: false,
                available: Boolean(res.data?.available),
                message: res.data?.message || null,
            });
        } catch (err: any) {
            setCodeCheck({
                checking: false,
                available: false,
                message: err.response?.data?.message || 'Unable to check availability.',
            });
        }
    };

    const handleSaveCustomCode = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!codeCheck.available) return;
        setSavingCode(true);
        setFeedback(null);
        try {
            const res = await api.post('/api/referrals/update-code', { code: customCode });
            setFeedback({ type: 'success', text: res.data.message || 'Referral code updated!' });
            setEditingCode(false);
            setCodeCheck({ checking: false, available: null, message: null });
            await loadDashboard();
        } catch (err: any) {
            setCodeCheck({
                checking: false,
                available: false,
                message: err.response?.data?.message || 'Could not update referral code.',
            });
        } finally {
            setSavingCode(false);
        }
    };

    const loadMiniStoreOptions = async () => {
        if (storeOptions.loaded) return;
        try {
            const res = await api.get('/api/referrals/mini-store/options');
            setStoreOptions({
                loaded: true,
                categories: res.data?.categories || [],
                products: res.data?.products?.data || res.data?.products || [],
            });
        } catch {
            setFeedback({ type: 'error', text: 'Unable to load categories and products.' });
        }
    };

    const toggleCategory = (id: number) => {
        setMiniStoreForm((prev) => ({
            ...prev,
            category_ids: prev.category_ids.includes(id)
                ? prev.category_ids.filter((c) => c !== id)
                : [...prev.category_ids, id],
        }));
    };

    const toggleProduct = (id: number) => {
        setMiniStoreForm((prev) => ({
            ...prev,
            product_ids: prev.product_ids.includes(id)
                ? prev.product_ids.filter((p) => p !== id)
                : [...prev.product_ids, id],
        }));
    };

    const handleSaveMiniStore = async (e: React.FormEvent) => {
        e.preventDefault();
        setSavingMiniStore(true);
        setFeedback(null);
        try {
            const fd = new FormData();
            fd.append('store_title', miniStoreForm.store_title);
            fd.append('store_bio', miniStoreForm.store_bio);
            fd.append('mini_store_enabled', miniStoreForm.mini_store_enabled ? '1' : '0');
            miniStoreForm.category_ids.forEach((id) => fd.append('category_ids[]', String(id)));
            miniStoreForm.product_ids.forEach((id) => fd.append('product_ids[]', String(id)));
            if (avatarFile) fd.append('avatar', avatarFile);
            if (bannerFile) fd.append('banner', bannerFile);

            const res = await api.post('/api/referrals/mini-store', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setFeedback({ type: 'success', text: res.data.message || 'Mini Store saved!' });
            setAvatarFile(null);
            setBannerFile(null);
            await loadDashboard();
        } catch (err: any) {
            setFeedback({ type: 'error', text: err.response?.data?.message || 'Could not save Mini Store.' });
        } finally {
            setSavingMiniStore(false);
        }
    };

    const handleSavePayoutDetails = async (e: React.FormEvent) => {
        e.preventDefault();
        setSavingPayout(true);
        setFeedback(null);
        try {
            const res = await api.post('/api/referrals/payout-details', payoutForm);
            setFeedback({ type: 'success', text: res.data.message || 'Payout details saved!' });
            await loadDashboard();
        } catch (err: any) {
            setFeedback({ type: 'error', text: err.response?.data?.message || 'Could not save payout details.' });
        } finally {
            setSavingPayout(false);
        }
    };

    const handleRedeem = async (e: React.FormEvent) => {
        e.preventDefault();
        setActionLoading(true);
        setFeedback(null);
        try {
            const res = await api.post('/api/referrals/redeem', {
                amount: Number(redeemAmount),
                reward_type: rewardType,
                payout_method: rewardType === 'cashout' ? payoutMethod : undefined,
            });
            setFeedback({
                type: 'success',
                text: res.data.message,
                code: res.data.redemption?.reward_code || undefined,
            });
            await loadDashboard();
        } catch (err: any) {
            setFeedback({ type: 'error', text: err.response?.data?.message || 'Redemption failed.' });
        } finally {
            setActionLoading(false);
        }
    };

    if (loading) {
        return (
            <div className="py-12 flex justify-center">
                <div className="w-6 h-6 border-2 border-gray-300 border-t-black rounded-full animate-spin" />
            </div>
        );
    }

    if (!data || !data.program_enabled) {
        return (
            <div className="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_20px_rgba(0,0,0,0.04)] overflow-hidden">
                <div className="flex items-center gap-3 px-6 py-4 border-b border-gray-50">
                    <div className="w-8 h-8 rounded-xl bg-gray-50 flex items-center justify-center">
                        <Share2 className="w-4 h-4 text-gray-700" />
                    </div>
                    <h2 className="text-sm font-bold text-gray-900 uppercase tracking-wider">Refer &amp; Earn</h2>
                </div>
                <div className="px-6 py-10 text-center">
                    <p className="text-sm font-medium text-gray-500">The Refer &amp; Earn program is currently paused.</p>
                </div>
            </div>
        );
    }

    const rateText = data.settings.commission_type === 'flat'
        ? `₹${data.settings.commission_value} per qualifying order`
        : `${data.settings.commission_value}% commission on every referred order`;

    // Not enrolled yet
    if (!data.enrolled) {
        return (
            <div className="space-y-6">
                {feedback && (
                    <div className={`px-4 py-3 rounded-xl text-sm font-medium ${feedback.type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200'}`}>
                        {feedback.text}
                    </div>
                )}
                <div className="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_20px_rgba(0,0,0,0.04)] overflow-hidden">
                    <div className="flex items-center gap-3 px-6 py-4 border-b border-gray-50">
                        <div className="w-8 h-8 rounded-xl bg-gray-50 flex items-center justify-center">
                            <Share2 className="w-4 h-4 text-gray-700" />
                        </div>
                        <h2 className="text-sm font-bold text-gray-900 uppercase tracking-wider">Refer &amp; Earn</h2>
                    </div>
                    <div className="px-6 py-6">
                        <h3 className="text-lg font-bold text-gray-900 mb-1.5">Share Your Style, Earn Rewards</h3>
                        <p className="text-sm text-gray-500 max-w-xl mb-6">
                            Earn <strong className="text-gray-900">{rateText}</strong> when friends shop through your personal referral link. Once their order passes the {data.settings.return_window_days}-day return window and you reach ₹{data.settings.payout_threshold}, convert your earnings into a Gift Card, Coupon, or UPI/Bank Cashout.
                        </p>
                        <form onSubmit={handleRequestAccess} className="max-w-xl space-y-4">
                            <div>
                                <label className="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">
                                    Choose Your Referral Name / Code (One-Time)
                                </label>
                                <div className="flex flex-col sm:flex-row gap-2">
                                    <input
                                        type="text"
                                        value={customCode}
                                        onChange={(e) => handleCodeInputChange(e.target.value)}
                                        minLength={4}
                                        maxLength={20}
                                        pattern="[A-Za-z0-9_-]{4,20}"
                                        placeholder="e.g. KARAN_24 (optional, 4-20 chars)"
                                        className="flex-1 px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-gray-900 placeholder:text-gray-400 text-sm font-mono uppercase focus:outline-none focus:border-gray-900 focus:ring-1 focus:ring-gray-900"
                                    />
                                    <button
                                        type="button"
                                        onClick={handleCheckCodeAvailability}
                                        disabled={codeCheck.checking || customCode.length < 4}
                                        className="px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-800 text-xs font-bold uppercase tracking-wider rounded-xl transition disabled:opacity-50 shrink-0"
                                    >
                                        {codeCheck.checking ? 'Checking...' : 'Check Availability'}
                                    </button>
                                </div>
                                {codeCheck.message && (
                                    <p className={`text-xs font-medium mt-1.5 ${codeCheck.available ? 'text-emerald-600' : 'text-rose-600'}`}>
                                        {codeCheck.message}
                                    </p>
                                )}
                                <p className="text-[11px] text-gray-400 mt-1.5">
                                    4–20 characters (letters, numbers, - and _). Once set, it is permanently locked.
                                </p>
                            </div>

                            <button
                                type="submit"
                                disabled={actionLoading || (customCode.trim().length > 0 && codeCheck.available === false)}
                                className="px-6 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-gray-800 transition-all disabled:opacity-50 active:scale-[0.98]"
                            >
                                {actionLoading ? 'Submitting...' : 'Request Referral Access'}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        );
    }

    // Invited (needs user acceptance)
    if (data.status === 'invited') {
        return (
            <div className="bg-blue-50 border border-blue-200 rounded-2xl p-6 space-y-4">
                <div className="flex items-center gap-2 text-blue-900 font-bold text-lg">
                    <Gift className="w-5 h-5" /> You&apos;re Invited to Vyora Refer &amp; Earn!
                </div>
                <p className="text-sm text-blue-800">
                    Accept your invite to activate your personal referral link and start earning {rateText}.
                </p>
                <button
                    onClick={handleAcceptInvite}
                    disabled={actionLoading}
                    className="px-6 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-gray-800 transition disabled:opacity-50"
                >
                    {actionLoading ? 'Activating...' : 'Accept & Activate My Link'}
                </button>
            </div>
        );
    }

    if (data.status === 'pending') {
        return (
            <div className="bg-amber-50 border border-amber-200 rounded-2xl p-6">
                <h3 className="text-base font-bold text-amber-900">Application Under Review</h3>
                <p className="text-sm text-amber-800 mt-1">
                    Your Refer &amp; Earn request has been received. Our team will review and activate your referral link shortly.
                </p>
            </div>
        );
    }

    if (data.status === 'suspended') {
        return (
            <div className="bg-red-50 border border-red-200 rounded-2xl p-6">
                <h3 className="text-base font-bold text-red-900">Referral Account Suspended</h3>
                <p className="text-sm text-red-800 mt-1">
                    Your referral privileges are currently paused. Please contact support for assistance.
                </p>
            </div>
        );
    }

    const stats = data.stats!;
    const remainingToThreshold = Math.max(0, stats.payout_threshold - stats.available_balance);
    const whatsappShareUrl = `https://wa.me/?text=${encodeURIComponent(`Check out Vyora! Shop using my link: ${data.tracking_url}`)}`;

    return (
        <div className="space-y-6">
            {feedback && (
                <div className={`px-4 py-3 rounded-xl text-sm font-medium flex flex-wrap items-center justify-between gap-2 ${feedback.type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200'}`}>
                    <span>{feedback.text}</span>
                    {feedback.code && (
                        <button
                            type="button"
                            onClick={() => copyText(feedback.code!, 'feedback')}
                            className="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-700 text-white text-xs font-bold rounded-lg"
                        >
                            <code>{feedback.code}</code>
                            {copiedCode === 'feedback' ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                        </button>
                    )}
                </div>
            )}

            {/* 3-Tab Switcher */}
            <div className="flex flex-wrap items-center gap-2 bg-gray-100 p-1 rounded-xl w-fit">
                <button
                    type="button"
                    onClick={() => handleMainTabChange('earnings')}
                    className={`px-4 py-2 rounded-lg text-xs font-bold transition ${mainTab === 'earnings' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'}`}
                >
                    Earnings &amp; Referrals
                </button>
                <button
                    type="button"
                    onClick={() => handleMainTabChange('mini-store')}
                    className={`px-4 py-2 rounded-lg text-xs font-bold transition ${mainTab === 'mini-store' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'}`}
                >
                    My Mini Store
                </button>
                {data.settings.allow_cashout && (
                    <button
                        type="button"
                        onClick={() => handleMainTabChange('payout-details')}
                        className={`inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition ${mainTab === 'payout-details' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'}`}
                    >
                        <span>Cashout Payout Details</span>
                        <span className={`w-2 h-2 rounded-full ${data.payout_details?.is_complete ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                    </button>
                )}
            </div>

            {mainTab === 'earnings' && (
            <>
            {/* Tracking Link Card */}
            <div className="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_20px_rgba(0,0,0,0.04)] overflow-hidden">
                <div className="flex items-center justify-between px-6 py-4 border-b border-gray-50">
                    <div className="flex items-center gap-3">
                        <div className="w-8 h-8 rounded-xl bg-gray-50 flex items-center justify-center">
                            <Share2 className="w-4 h-4 text-gray-700" />
                        </div>
                        <h2 className="text-sm font-bold text-gray-900 uppercase tracking-wider">Your Referral Link</h2>
                    </div>
                    <span className="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold uppercase">
                        Active
                    </span>
                </div>
                <div className="px-6 py-6 space-y-4">
                <p className="text-xs text-gray-500">Earn <strong className="text-gray-900">{rateText}</strong> (auto-apply coupons still work for your friends).</p>

                <div className="flex flex-col sm:flex-row gap-2">
                    <div className="flex-1 flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-mono text-gray-800 truncate">
                        <Link2 className="w-4 h-4 text-gray-400 shrink-0" />
                        <span className="truncate">{data.tracking_url}</span>
                    </div>
                    <button
                        type="button"
                        onClick={() => copyText(data.tracking_url || '')}
                        className="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-gray-800 transition-all shrink-0 active:scale-[0.98]"
                    >
                        {copied ? <><Check className="w-4 h-4 text-emerald-400" /> Copied</> : <><Copy className="w-4 h-4" /> Copy Link</>}
                    </button>
                    <a
                        href={whatsappShareUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 text-white text-xs font-bold rounded-xl hover:bg-emerald-500 transition shadow-sm shrink-0"
                    >
                        <Share2 className="w-4 h-4" /> WhatsApp
                    </a>
                </div>

                <div className="pt-3 border-t border-gray-100">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-xs text-gray-600">
                            Referral Code: <strong className="font-mono text-gray-900">{data.referral_code}</strong>
                        </span>
                        {data.code_locked ? (
                            <span className="px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[10px] font-bold uppercase tracking-wider">
                                Locked
                            </span>
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    setEditingCode(!editingCode);
                                    setCodeCheck({ checking: false, available: null, message: null });
                                    setCustomCode(data.referral_code || '');
                                }}
                                className="text-xs font-bold text-gray-900 underline hover:text-gray-600"
                            >
                                {editingCode ? 'Cancel' : 'Customize Code (One-Time)'}
                            </button>
                        )}
                    </div>

                    {editingCode && !data.code_locked && (
                        <form onSubmit={handleSaveCustomCode} className="mt-3 space-y-2">
                            <div className="flex flex-col sm:flex-row gap-2">
                                <input
                                    type="text"
                                    value={customCode}
                                    onChange={(e) => handleCodeInputChange(e.target.value)}
                                    minLength={4}
                                    maxLength={20}
                                    pattern="[A-Za-z0-9_-]{4,20}"
                                    required
                                    placeholder="e.g. KARAN_24 (4-20 chars)"
                                    className="flex-1 px-3.5 py-2 rounded-xl bg-gray-50 border border-gray-200 text-gray-900 placeholder:text-gray-400 text-xs sm:text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-gray-900 focus:bg-white"
                                />
                                <button
                                    type="button"
                                    onClick={handleCheckCodeAvailability}
                                    disabled={codeCheck.checking || customCode.length < 4}
                                    className="px-4 py-2 bg-white border border-gray-200 hover:bg-gray-50 text-gray-800 text-xs font-bold rounded-xl transition disabled:opacity-50"
                                >
                                    {codeCheck.checking ? 'Checking...' : 'Check Availability'}
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingCode || !codeCheck.available}
                                    className="px-4 py-2 bg-gray-900 hover:bg-black text-white text-xs font-bold rounded-xl transition disabled:opacity-40"
                                >
                                    {savingCode ? 'Saving...' : 'Use This Code'}
                                </button>
                            </div>
                            {codeCheck.message && (
                                <p className={`text-xs font-medium ${codeCheck.available ? 'text-emerald-600' : 'text-rose-600'}`}>
                                    {codeCheck.message}
                                </p>
                            )}
                            <p className="text-[11px] text-gray-400">
                                4–20 characters. Letters, numbers, hyphens (-), and underscores (_) only.
                            </p>
                        </form>
                    )}
                </div>
                </div>
            </div>

            {/* Stats Grid */}
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <div className="bg-white border border-gray-200 rounded-2xl p-4">
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <IndianRupee className="w-3.5 h-3.5" /> Available
                    </div>
                    <p className="text-2xl font-bold text-emerald-600 mt-1">₹{stats.available_balance.toFixed(2)}</p>
                    <p className="text-[11px] text-gray-500 mt-0.5">Ready to withdraw</p>
                </div>
                <div className="bg-white border border-gray-200 rounded-2xl p-4">
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <Clock className="w-3.5 h-3.5" /> In Return Hold
                    </div>
                    <p className="text-2xl font-bold text-amber-600 mt-1">₹{stats.pending_balance.toFixed(2)}</p>
                    <p className="text-[11px] text-gray-500 mt-0.5">{data.settings.return_window_days}-day return policy</p>
                </div>
                <div className="bg-white border border-gray-200 rounded-2xl p-4">
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <Check className="w-3.5 h-3.5" /> Transferred
                    </div>
                    <p className="text-2xl font-bold text-indigo-600 mt-1">₹{stats.redeemed_balance.toFixed(2)}</p>
                    <p className="text-[11px] text-gray-500 mt-0.5">₹{stats.lifetime_earned.toFixed(2)} total earned</p>
                </div>
                <div className="bg-white border border-gray-200 rounded-2xl p-4">
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <MousePointerClick className="w-3.5 h-3.5" /> Link Visits
                    </div>
                    <p className="text-2xl font-bold text-gray-900 mt-1">{stats.total_clicks}</p>
                    <p className="text-[11px] text-gray-500 mt-0.5">{stats.unique_clicks} unique visitors</p>
                </div>
                <div className="bg-white border border-gray-200 rounded-2xl p-4 col-span-2 sm:col-span-1">
                    <div className="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <ShoppingBag className="w-3.5 h-3.5" /> Orders &amp; Lifetime
                    </div>
                    <p className="text-2xl font-bold text-gray-900 mt-1">{stats.total_purchases}</p>
                    <p className="text-[11px] text-gray-500 mt-0.5">₹{stats.lifetime_earned.toFixed(0)} earned</p>
                </div>
            </div>

            {/* Payout Threshold & Convert to Gift Card / Coupon */}
            <div className="bg-white border border-gray-200 rounded-2xl p-5 space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 className="text-sm font-bold text-gray-900">Checkout Redemption Threshold</h3>
                        <p className="text-xs text-gray-500 mt-0.5">
                            {stats.can_redeem
                                ? `You've unlocked checkout conversion! Convert ₹${stats.payout_threshold}+ into a Gift Card or Coupon.`
                                : `Earn ₹${remainingToThreshold.toFixed(0)} more in available balance to reach the ₹${stats.payout_threshold} threshold.`}
                        </p>
                    </div>
                    <span className="text-xs font-bold text-gray-900">
                        ₹{stats.available_balance.toFixed(0)} / ₹{stats.payout_threshold}
                    </span>
                </div>

                <div className="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                    <div
                        className={`h-full transition-all duration-500 ${stats.can_redeem ? 'bg-emerald-500' : 'bg-black'}`}
                        style={{ width: `${stats.threshold_progress_percent}%` }}
                    />
                </div>

                {stats.can_redeem && (
                    <form onSubmit={handleRedeem} className="pt-3 border-t border-gray-100 space-y-3">
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <div>
                                <label className="block text-xs font-semibold text-gray-600 mb-1">Amount (₹)</label>
                                <input
                                    type="number"
                                    min={stats.payout_threshold}
                                    max={stats.available_balance}
                                    step="1"
                                    value={redeemAmount}
                                    onChange={(e) => setRedeemAmount(e.target.value)}
                                    required
                                    className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-gray-600 mb-1">Redeem As</label>
                                <select
                                    value={rewardType}
                                    onChange={(e) => setRewardType(e.target.value as 'gift_card' | 'coupon' | 'cashout')}
                                    className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black"
                                >
                                    {data.settings.allow_cashout && (
                                        <option value="cashout">Cashout (UPI / Bank Transfer)</option>
                                    )}
                                    {data.settings.allow_gift_card && (
                                        <option value="gift_card">Vyora Gift Card (Stacks with Auto-Coupon)</option>
                                    )}
                                    {data.settings.allow_coupon && (
                                        <option value="coupon">Single-Use Coupon Code</option>
                                    )}
                                </select>
                            </div>
                            {rewardType === 'cashout' ? (
                                <div>
                                    <label className="block text-xs font-semibold text-gray-600 mb-1">Transfer Method</label>
                                    <select
                                        value={payoutMethod}
                                        onChange={(e) => setPayoutMethod(e.target.value as 'upi' | 'bank')}
                                        className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black"
                                    >
                                        <option value="upi">UPI Transfer ({payoutForm.upi_id || 'Add UPI below'})</option>
                                        <option value="bank">Bank Transfer ({payoutForm.bank_account_number ? `••••${payoutForm.bank_account_number.slice(-4)}` : 'Add Bank below'})</option>
                                    </select>
                                </div>
                            ) : (
                                <button
                                    type="submit"
                                    disabled={actionLoading}
                                    className="px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-gray-800 transition disabled:opacity-50"
                                >
                                    {actionLoading ? 'Converting...' : 'Convert Now'}
                                </button>
                            )}
                        </div>

                        {rewardType === 'cashout' && (
                            <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <p className="text-xs text-gray-500">
                                    {data.payout_details?.is_complete
                                        ? 'Your cashout request will be reviewed and transferred by our team.'
                                        : (
                                            <>
                                                Please save both your UPI ID and Bank Account details first.{' '}
                                                <button
                                                    type="button"
                                                    onClick={() => handleMainTabChange('payout-details')}
                                                    className="font-bold text-black underline hover:text-gray-700"
                                                >
                                                    Add Payout Details &rarr;
                                                </button>
                                            </>
                                        )}
                                </p>
                                <button
                                    type="submit"
                                    disabled={actionLoading || !data.payout_details?.is_complete}
                                    className="px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-gray-800 transition disabled:opacity-50"
                                >
                                    {actionLoading ? 'Submitting...' : 'Request Cashout'}
                                </button>
                            </div>
                        )}
                    </form>
                )}
            </div>

            {/* Transaction & Referral History */}
            <div className="bg-white border border-gray-200 rounded-2xl overflow-hidden">
                <div className="px-5 py-3 border-b border-gray-100 flex items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setHistoryTab('commissions')}
                        className={`px-3.5 py-1.5 rounded-lg text-xs font-bold transition ${historyTab === 'commissions' ? 'bg-black text-white' : 'text-gray-600 hover:bg-gray-100'}`}
                    >
                        Referred Orders ({data.commissions?.length || 0})
                    </button>
                    <button
                        type="button"
                        onClick={() => setHistoryTab('redemptions')}
                        className={`px-3.5 py-1.5 rounded-lg text-xs font-bold transition ${historyTab === 'redemptions' ? 'bg-black text-white' : 'text-gray-600 hover:bg-gray-100'}`}
                    >
                        Conversion History ({data.redemptions?.length || 0})
                    </button>
                </div>

                {historyTab === 'commissions' ? (
                    <div className="divide-y divide-gray-100">
                        {(!data.commissions || data.commissions.length === 0) ? (
                            <p className="p-8 text-center text-xs text-gray-500">No referred orders yet. Share your link to start earning!</p>
                        ) : (
                            data.commissions.map((c) => (
                                <div key={c.id} className="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-sm font-semibold text-gray-900">{c.order_number}</p>
                                        <p className="text-xs text-gray-500">
                                            Order Value: ₹{c.order_net_amount.toFixed(0)}
                                            {c.status === 'hold_return_window' && c.days_until_unlock !== null && (
                                                <span className="ml-2 text-amber-600 font-medium">
                                                    · Unlocks in {c.days_until_unlock} day{c.days_until_unlock === 1 ? '' : 's'}
                                                </span>
                                            )}
                                            {c.status === 'cancelled' && c.cancellation_reason && (
                                                <span className="ml-2 text-red-600">· {c.cancellation_reason}</span>
                                            )}
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-sm font-bold text-gray-900">+₹{c.commission_amount.toFixed(2)}</p>
                                        <span className={`inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                                            c.status === 'available' ? 'bg-emerald-100 text-emerald-700' :
                                            c.status === 'hold_return_window' ? 'bg-amber-100 text-amber-700' :
                                            c.status === 'cancelled' ? 'bg-red-100 text-red-700' :
                                            'bg-gray-100 text-gray-700'
                                        }`}>
                                            {c.status.replace(/_/g, ' ')}
                                        </span>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                ) : (
                    <div className="divide-y divide-gray-100">
                        {(!data.redemptions || data.redemptions.length === 0) ? (
                            <p className="p-8 text-center text-xs text-gray-500">No conversions yet.</p>
                        ) : (
                            data.redemptions.map((r) => (
                                <div key={r.id} className="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex items-center gap-3">
                                        <div className="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center">
                                            {r.reward_type === 'gift_card' ? (
                                                <Gift className="w-4 h-4 text-gray-700" />
                                            ) : r.reward_type === 'cashout' ? (
                                                <IndianRupee className="w-4 h-4 text-gray-700" />
                                            ) : (
                                                <Tag className="w-4 h-4 text-gray-700" />
                                            )}
                                        </div>
                                        <div>
                                            <p className="text-sm font-semibold text-gray-900 uppercase">
                                                {r.reward_type.replace('_', ' ')}
                                                {r.reward_type === 'cashout' && r.payout_method ? ` (${r.payout_method})` : ''}
                                            </p>
                                            {r.reward_code ? (
                                                <div className="flex items-center gap-1.5 text-xs text-gray-500">
                                                    <span className="text-[11px]">{r.reward_type === 'cashout' ? 'UTR:' : 'Code:'}</span>
                                                    <code className="bg-gray-100 px-1.5 py-0.5 rounded text-gray-800">{r.reward_code}</code>
                                                    <button type="button" onClick={() => copyText(r.reward_code!, String(r.id))} className="text-gray-400 hover:text-black">
                                                        {copiedCode === String(r.id) ? <Check className="w-3.5 h-3.5 text-emerald-600" /> : <Copy className="w-3.5 h-3.5" />}
                                                    </button>
                                                </div>
                                            ) : (
                                                <p className="text-xs text-gray-500">
                                                    {r.status === 'pending_payout' ? 'Awaiting admin transfer' : (r.admin_notes || 'Processed')}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-sm font-bold text-emerald-600">₹{r.amount.toFixed(2)}</p>
                                        <span className={`inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                                            r.status === 'paid' || r.status === 'completed' ? 'bg-emerald-100 text-emerald-700' :
                                            r.status === 'pending_payout' ? 'bg-amber-100 text-amber-700' :
                                            'bg-red-100 text-red-700'
                                        }`}>
                                            {r.status.replace('_', ' ')}
                                        </span>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>
            </>
            )}

            {/* Tab 2: Cashout Payout Details (UPI & Bank Account) */}
            {mainTab === 'payout-details' && data.settings.allow_cashout && (
                <div className="bg-white border border-gray-200 rounded-2xl p-6 space-y-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 className="text-base font-bold text-gray-900">Cashout Payout Details (UPI &amp; Bank Account)</h3>
                            <p className="text-xs text-gray-500 mt-0.5">Add both your UPI ID and Bank Account details to enable cashout requests.</p>
                        </div>
                        <span className={`px-2.5 py-1 rounded-full text-[10px] font-bold uppercase ${data.payout_details?.is_complete ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}`}>
                            {data.payout_details?.is_complete ? 'Saved & Ready' : 'Required for Cashout'}
                        </span>
                    </div>

                    <div className="bg-rose-50 border border-rose-200 rounded-xl p-4 flex items-start gap-3 text-rose-900">
                        <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                        <div className="text-xs leading-relaxed">
                            <p className="font-bold text-rose-950 uppercase tracking-wide mb-0.5">Security Notice</p>
                            <p>
                                <strong>{storeName}</strong> will <strong>never</strong> ask you to pay an upfront amount, share an OTP or PIN, or approve any payment request. Your UPI and bank details are used solely to <strong>send</strong> your referral payouts—never to receive payments from you.
                            </p>
                        </div>
                    </div>

                    <form onSubmit={handleSavePayoutDetails} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-semibold text-gray-600 mb-1">UPI ID *</label>
                            <input
                                type="text"
                                required
                                placeholder="name@okaxis"
                                value={payoutForm.upi_id}
                                onChange={(e) => setPayoutForm({ ...payoutForm, upi_id: e.target.value })}
                                className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-gray-600 mb-1">Account Holder Name *</label>
                            <input
                                type="text"
                                required
                                placeholder="As per bank passbook"
                                value={payoutForm.bank_account_name}
                                onChange={(e) => setPayoutForm({ ...payoutForm, bank_account_name: e.target.value })}
                                className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-gray-600 mb-1">Bank Account Number *</label>
                            <input
                                type="text"
                                required
                                placeholder="Account number"
                                value={payoutForm.bank_account_number}
                                onChange={(e) => setPayoutForm({ ...payoutForm, bank_account_number: e.target.value })}
                                className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-black"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-gray-600 mb-1">IFSC Code *</label>
                            <input
                                type="text"
                                required
                                placeholder="HDFC0001234"
                                value={payoutForm.bank_ifsc}
                                onChange={(e) => setPayoutForm({ ...payoutForm, bank_ifsc: e.target.value.toUpperCase() })}
                                className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-black"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-gray-600 mb-1">Bank Name (Optional)</label>
                            <input
                                type="text"
                                placeholder="HDFC / SBI / ICICI"
                                value={payoutForm.bank_name}
                                onChange={(e) => setPayoutForm({ ...payoutForm, bank_name: e.target.value })}
                                className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                            />
                        </div>
                        <div>
                            <button
                                type="submit"
                                disabled={savingPayout}
                                className="w-full px-5 py-2.5 bg-gray-900 text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-black transition disabled:opacity-50"
                            >
                                {savingPayout ? 'Saving...' : 'Save Payout Details'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Tab 3: My Mini Store (Link-in-Bio) */}
            {mainTab === 'mini-store' && (
                <div className="space-y-5">
                    {data.mini_store?.url && (
                        <div className="bg-white border border-gray-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div className="min-w-0">
                                <p className="text-[11px] font-bold uppercase tracking-wider text-gray-400">Your Link-in-Bio Mini Store URL</p>
                                <p className="text-xs sm:text-sm font-mono text-gray-900 truncate mt-0.5">{data.mini_store.url}</p>
                            </div>
                            <div className="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    onClick={() => copyText(data.mini_store?.url || '', 'ministore')}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-black transition"
                                >
                                    {copiedCode === 'ministore' ? <><Check className="w-3.5 h-3.5 text-emerald-400" /> Copied</> : <><Copy className="w-3.5 h-3.5" /> Copy URL</>}
                                </button>
                                <a
                                    href={data.mini_store.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-200 text-gray-800 text-xs font-bold rounded-xl hover:bg-gray-50 transition"
                                >
                                    Preview <ExternalLink className="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>
                    )}

                    <form onSubmit={handleSaveMiniStore} className="bg-white border border-gray-200 rounded-2xl p-6 space-y-5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 className="text-base font-bold text-gray-900">Customize Your Mini Store</h3>
                                <p className="text-xs text-gray-500 mt-0.5">Add your photo, banner, categories, and favorite products.</p>
                            </div>
                            <label className="inline-flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={miniStoreForm.mini_store_enabled}
                                    onChange={(e) => setMiniStoreForm({ ...miniStoreForm, mini_store_enabled: e.target.checked })}
                                    className="w-4 h-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                                />
                                <span>Publicly Visible</span>
                            </label>
                        </div>

                        {/* Photo & Banner Uploads */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="border border-gray-200 rounded-xl p-4 space-y-3">
                                <label className="block text-xs font-bold uppercase tracking-wider text-gray-500">Profile Photo</label>
                                <div className="flex items-center gap-3">
                                    <div className="w-16 h-16 rounded-full bg-gray-100 border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center text-gray-400 font-bold">
                                        {avatarPreview ? <img src={avatarPreview} alt="Avatar" className="w-full h-full object-cover" /> : 'Photo'}
                                    </div>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        onChange={(e) => {
                                            const f = e.target.files?.[0] || null;
                                            setAvatarFile(f);
                                            if (f) setAvatarPreview(URL.createObjectURL(f));
                                        }}
                                        className="text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-gray-100 file:text-gray-800 hover:file:bg-gray-200"
                                    />
                                </div>
                            </div>

                            <div className="border border-gray-200 rounded-xl p-4 space-y-3">
                                <label className="block text-xs font-bold uppercase tracking-wider text-gray-500">Store Banner</label>
                                <div className="flex items-center gap-3">
                                    <div className="w-28 h-16 rounded-xl bg-gray-100 border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center text-gray-400 text-xs font-bold">
                                        {bannerPreview ? <img src={bannerPreview} alt="Banner" className="w-full h-full object-cover" /> : 'Banner'}
                                    </div>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        onChange={(e) => {
                                            const f = e.target.files?.[0] || null;
                                            setBannerFile(f);
                                            if (f) setBannerPreview(URL.createObjectURL(f));
                                        }}
                                        className="text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-gray-100 file:text-gray-800 hover:file:bg-gray-200"
                                    />
                                </div>
                            </div>
                        </div>

                        {/* Title & Bio */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-semibold text-gray-600 mb-1">Mini Store Title *</label>
                                <input
                                    type="text"
                                    required
                                    maxLength={120}
                                    value={miniStoreForm.store_title}
                                    onChange={(e) => setMiniStoreForm({ ...miniStoreForm, store_title: e.target.value })}
                                    placeholder="e.g. Karan's Streetwear Picks"
                                    className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-gray-600 mb-1">Short Bio (Optional)</label>
                                <input
                                    type="text"
                                    maxLength={500}
                                    value={miniStoreForm.store_bio}
                                    onChange={(e) => setMiniStoreForm({ ...miniStoreForm, store_bio: e.target.value })}
                                    placeholder="My favorite fits & essentials"
                                    className="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-black"
                                />
                            </div>
                        </div>

                        {/* Categories Picker */}
                        <div>
                            <label className="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">
                                Categories to Show ({miniStoreForm.category_ids.length} selected)
                            </label>
                            <div className="flex flex-wrap gap-2">
                                {storeOptions.categories.map((cat) => {
                                    const active = miniStoreForm.category_ids.includes(cat.id);
                                    return (
                                        <button
                                            key={cat.id}
                                            type="button"
                                            onClick={() => toggleCategory(cat.id)}
                                            className={`px-3.5 py-1.5 rounded-full text-xs font-bold border transition ${
                                                active
                                                    ? 'bg-gray-900 text-white border-gray-900'
                                                    : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'
                                            }`}
                                        >
                                            {active ? '✓ ' : '+ '}{cat.name}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Products Picker */}
                        <div className="space-y-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <label className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                    Products to Feature ({miniStoreForm.product_ids.length} selected)
                                </label>
                                <input
                                    type="text"
                                    value={productSearch}
                                    onChange={(e) => setProductSearch(e.target.value)}
                                    placeholder="Filter products..."
                                    className="px-3 py-1.5 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-black"
                                />
                            </div>

                            <div className="max-h-72 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 border border-gray-100 rounded-xl p-2 bg-gray-50/50">
                                {storeOptions.products
                                    .filter((p) => !productSearch.trim() || p.name.toLowerCase().includes(productSearch.toLowerCase()))
                                    .map((product) => {
                                        const selected = miniStoreForm.product_ids.includes(product.id);
                                        return (
                                            <button
                                                key={product.id}
                                                type="button"
                                                onClick={() => toggleProduct(product.id)}
                                                className={`flex items-center gap-3 p-2.5 rounded-xl border text-left transition ${
                                                    selected
                                                        ? 'bg-white border-gray-900 ring-1 ring-gray-900'
                                                        : 'bg-white border-gray-200 hover:border-gray-300'
                                                }`}
                                            >
                                                <div className="w-11 h-11 rounded-lg bg-gray-100 overflow-hidden shrink-0">
                                                    {product.image && <img src={product.image} alt={product.name} className="w-full h-full object-cover" />}
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <p className="text-xs font-bold text-gray-900 truncate">{product.name}</p>
                                                    <p className="text-[11px] text-gray-500">{product.price_formatted}</p>
                                                </div>
                                                <span className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 ${
                                                    selected ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-400'
                                                }`}>
                                                    {selected ? '✓' : '+'}
                                                </span>
                                            </button>
                                        );
                                    })}
                            </div>
                        </div>

                        <div className="pt-2">
                            <button
                                type="submit"
                                disabled={savingMiniStore}
                                className="px-6 py-2.5 bg-gray-900 text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-black transition disabled:opacity-50"
                            >
                                {savingMiniStore ? 'Saving Mini Store...' : 'Save Mini Store'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </div>
    );
}
