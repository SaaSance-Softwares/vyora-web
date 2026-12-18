import { useState, useEffect, useRef, useCallback } from 'react';
import { useCartStore, CartItem } from '@/store/cart';
import { useWishlistStore, WishlistItem } from '@/store/wishlist';
import { useAuthStore } from '@/store/auth';
import { useUIStore } from '@/store/ui';
import { formatPrice, getStoreCurrency } from '@/lib/utils';
import { trackInitiateCheckout } from '@/lib/tracking';
import { getStoredReferralCode } from '@/lib/referral';

import { Link, Head, usePage } from '@inertiajs/react';
import api from '@/lib/api';
import CheckoutAddress from '@/Components/checkout/CheckoutAddress';
import CountryCodePicker from '@/Components/auth/CountryCodePicker';
import { MilestoneTimeline, MilestoneCoupon } from '@/Components/checkout/MilestoneTimeline';
import {
    Trash2, Plus, Minus, Tag, Ticket, X, ChevronRight, ChevronUp,
    ShoppingBag, ArrowRight, AlertCircle, Check, MapPin, Lock, Gift, RefreshCcw, RotateCcw,
    Home, Heart, Sparkles
} from 'lucide-react';

/* ── Coupon Modal ─────────────────────────────────────────────────────────── */
function CouponModal({ open, onClose, coupons, onApply, applying }: {
    open: boolean; onClose: () => void; coupons: any[];
    onApply: (c: string) => void; applying: boolean;
}) {
    if (!open) return null;
    return (
        <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4">
            <div className="absolute inset-0 bg-black/30 backdrop-blur-[2px]" onClick={onClose} />
            <div className="relative bg-white w-full max-w-sm rounded-2xl shadow-xl z-10 overflow-hidden">
                <div className="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                    <p className="font-bold text-gray-900 text-sm">Coupons & Offers</p>
                    <button onClick={onClose} className="p-1.5 hover:bg-gray-100 rounded-lg transition-colors"><X size={16} /></button>
                </div>
                <div className="p-4 max-h-[55vh] overflow-y-auto space-y-2.5">
                    {coupons.length === 0
                        ? <p className="text-center text-gray-400 py-8 text-sm">No active coupons right now.</p>
                        : coupons.map((c: any) => (
                            <div key={c.id} className="flex items-center justify-between p-3.5 border border-gray-100 rounded-xl hover:border-gray-300 transition-all bg-gray-50">
                                <div className="min-w-0 mr-3">
                                    <span className="inline-block bg-gray-900 text-white text-[9px] font-black px-2 py-0.5 rounded tracking-widest mb-1">{c.code}</span>
                                    <p className="text-xs font-semibold text-gray-800 leading-snug">{c.name}</p>
                                    {c.min_cart_value && <p className="text-[10px] text-gray-400 mt-0.5">Min: {formatPrice(c.min_cart_value)}</p>}
                                </div>
                                <button onClick={() => onApply(c.code)} disabled={applying}
                                    className="shrink-0 text-[10px] font-black uppercase tracking-wider text-black border border-black px-3 py-1.5 rounded-lg hover:bg-black hover:text-white transition-all disabled:opacity-40">
                                    Apply
                                </button>
                            </div>
                        ))}
                </div>
            </div>
        </div>
    );
}

/* ── Cart Item ────────────────────────────────────────────────────────────── */
function CartRow({ item, update, remove, itemDiscount = 0 }: {
    item: CartItem;
    update: (id: number, q: number) => void;
    remove: (id: number) => void;
    itemDiscount?: number;
}) {
    const itemTotal = Number(item.price) * (item.quantity || 1);
    const hasMagicDiscount = itemDiscount > 0;
    const discountedTotal = Math.max(0, Math.round(itemTotal - itemDiscount));

    return (
        <div className="flex flex-col py-5 border-b border-gray-100 last:border-0">
            <div className="flex gap-4">
                <Link href={`/product/${item.slug}`} className="relative w-20 h-24 bg-gray-50 rounded-xl overflow-hidden shrink-0 border border-gray-100">
                    {item.image && <img src={item.image} alt={item.name} fill className="object-cover" unoptimized />}
                </Link>

                <div className="flex-1 min-w-0">
                    <div className="flex justify-between items-start gap-2">
                        <Link href={`/product/${item.slug}`}>
                            <h3 className="text-sm font-semibold text-gray-900 hover:text-gray-600 transition-colors leading-snug line-clamp-2">{item.name}</h3>
                        </Link>
                        <button onClick={() => remove(item.skuId)} className="text-gray-300 hover:text-red-400 transition-colors shrink-0 mt-0.5">
                            <Trash2 size={15} />
                        </button>
                    </div>

                    <div className="flex items-center gap-2 mt-2 flex-wrap">
                        {item.colorName && (
                            <span className="flex items-center gap-1.5 text-[10px] font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
                                <span className="w-2.5 h-2.5 rounded-full border border-white shadow-sm" style={{ backgroundColor: item.colorHex || '#aaa' }} />
                                {item.colorName}
                            </span>
                        )}
                        {item.sizeName && (
                            <span className="text-[10px] font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
                                Size {item.sizeName}
                            </span>
                        )}
                    </div>

                    <div className="flex items-center justify-between mt-3">
                        <div className="flex items-center gap-2 border border-gray-200 rounded-lg">
                            <button onClick={() => update(item.skuId, Math.max(1, item.quantity - 1))} className="px-2.5 py-1.5 hover:bg-gray-50 transition-colors text-gray-500">
                                <Minus size={12} strokeWidth={3} />
                            </button>
                            <span className="text-sm font-bold text-gray-900 w-7 text-center">{item.quantity}</span>
                            <button onClick={() => update(item.skuId, item.quantity + 1)} className="px-2.5 py-1.5 hover:bg-gray-50 transition-colors text-gray-500">
                                <Plus size={12} strokeWidth={3} />
                            </button>
                        </div>
                        <div className="flex flex-col items-end">
                            {hasMagicDiscount ? (
                                <>
                                    <p className="text-sm font-bold text-gray-900">{formatPrice(discountedTotal)}</p>
                                    <p className="text-[10px] text-gray-400 line-through mt-0.5">{formatPrice(itemTotal)}</p>
                                </>
                            ) : (
                                <>
                                    <p className="text-sm font-bold text-gray-900">{formatPrice(itemTotal)}</p>
                                    {item.mrp && item.mrp > item.price ? (
                                        <p className="text-[10px] text-gray-400 line-through mt-0.5">{formatPrice(item.mrp * item.quantity)}</p>
                                    ) : null}
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </div>
            {(item.deliveryDate || item.exchangeDays !== null || item.returnDays !== null) && (
                <>
                    <hr className="mt-4 mb-3 border-gray-100" />
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600 bg-gray-50/50 py-2 px-3 rounded-lg border border-gray-100/50">
                        {item.deliveryDate && (
                            <div className="flex items-center gap-1.5">
                                <svg className="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
                                <span>Delivered by <span className="font-semibold text-gray-900">{item.deliveryDate}</span></span>
                            </div>
                        )}
                        
                        {(item.exchangeDays !== null || item.returnDays !== null) && (
                            <div className="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3 text-[11px]">
                                {item.exchangeDays !== null && item.exchangeDays !== undefined && (
                                    <span className="flex items-center gap-1">
                                        <RefreshCcw size={12} className="text-gray-400" />
                                        Exchange within <span className="font-medium text-gray-800">{item.exchangeDays} days</span> from the date of delivery
                                    </span>
                                )}
                                {item.returnDays !== null && item.returnDays !== undefined && (
                                    <span className="flex items-center gap-1">
                                        <RotateCcw size={12} className="text-gray-400" />
                                        Return within <span className="font-medium text-gray-800">{item.returnDays} days</span> from the date of delivery
                                    </span>
                                )}
                            </div>
                        )}
                    </div>
                </>
            )}
        </div>
    );
}

/* ── Labelled input ───────────────────────────────────────────────────────── */
function Field({ label, value, onChange, placeholder, type = 'text', span = false, readOnly = false }: {
    label: string; value: string; onChange: (v: string) => void;
    placeholder?: string; type?: string; span?: boolean; readOnly?: boolean;
}) {
    return (
        <div className={span ? '' : ''}>
            <label className="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">{label}</label>
            <input type={type} value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} readOnly={readOnly}
                className="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 focus:outline-none focus:border-gray-500 focus:ring-1 focus:ring-gray-200 transition-all read-only:bg-gray-50 read-only:text-gray-500 read-only:cursor-not-allowed read-only:focus:ring-0 read-only:focus:border-gray-200" />
        </div>
    );
}

/* ── Page ─────────────────────────────────────────────────────────────────── */
export default function CheckoutPage() {
    const { settings: sharedSettings } = usePage<any>().props;
    const storeName = sharedSettings?.store_name || 'Store';
    const cart = useCartStore();
    const wishlist = useWishlistStore();
    const subtotal = cart.items.reduce((s, i) => s + Number(i.price) * (i.quantity || 1), 0);
    const { user } = useAuthStore();
    const { openAuthModal, openQuickView } = useUIStore();
    const [mounted, setMounted] = useState(false);

    const buynowBg = sharedSettings?.pc_buynow_bg_color || sharedSettings?.primary_color || '#16a34a';
    const buynowText = sharedSettings?.pc_buynow_text_color || '#ffffff';

    const [recommendedProducts, setRecommendedProducts] = useState<any[]>([]);
    const [addingRecommendedId, setAddingRecommendedId] = useState<number | null>(null);
    const [mobileAddressModal, setMobileAddressModal] = useState(false);

    const [couponInput, setCouponInput] = useState('');
    const [publicCoupons, setPublicCoupons] = useState<any[]>([]);
    const [magicCoupons, setMagicCoupons] = useState<any[]>([]);
    const [milestoneCoupons, setMilestoneCoupons] = useState<MilestoneCoupon[]>([]);
    const [couponModal, setCouponModal] = useState(false);
    const [applying, setApplying] = useState(false);
    const [couponCode, setCouponCode] = useState('');
    const [couponErr, setCouponErr] = useState('');
    const userDismissedRef = useRef<boolean>(false);
    const prevItemsLengthRef = useRef<number>(cart.items.length);

    // Reset user dismissal if user adds more items to the cart
    useEffect(() => {
        if (cart.items.length > prevItemsLengthRef.current) {
            userDismissedRef.current = false;
        }
        prevItemsLengthRef.current = cart.items.length;
    }, [cart.items.length]);

    // Re-validate coupon on mount to prevent stale localStorage data
    useEffect(() => {
        if (mounted && cart.appliedCoupon && cart.items.length > 0) {
            const revalidate = async () => {
                try {
                    const res = await api.post('/api/coupons/apply', {
                        code: cart.appliedCoupon!.code,
                        cart: {
                            subtotal: cart.items.reduce((s, i) => s + (Number(i.price) * i.quantity), 0),
                            items: cart.items.map(i => ({
                                product_id: i.productId,
                                price: i.price,
                                original_price: i.mrp || i.price,
                                quantity: i.quantity
                            }))
                        }
                    });
                    if (res.data.success) {
                        // Update if amount changed in backend
                        if (res.data.data.discount_amount !== cart.appliedCoupon!.discountAmount) {
                            cart.setAppliedCoupon({
                                code: cart.appliedCoupon!.code,
                                discountAmount: res.data.data.discount_amount
                            });
                        }
                    } else {
                        cart.setAppliedCoupon(null);
                    }
                } catch (e) {
                    cart.setAppliedCoupon(null);
                }
            };
            revalidate();
        }
    }, [mounted, cart.items.length, cart.items.reduce((acc, i) => acc + i.quantity, 0)]);

    const [selectedAddr, setSelectedAddr] = useState<any>(null);
    const [guest, setGuest] = useState({ name: '', email: '', phone: '', line1: '', line2: '', city: '', district: '', state: '', zip: '', country: 'India' });
    const [locked, setLocked] = useState({ city: false, district: false, state: false, country: true });
    const [activeCountryId, setActiveCountryId] = useState<number | null>(null);
    const [guestCountryCode, setGuestCountryCode] = useState('+91');
    const g = (k: string, v: string) => setGuest(p => ({ ...p, [k]: v }));

    const [placing, setPlacing] = useState(false);
    const [orderErr, setOrderErr] = useState('');
    const [orderUUID, setOrderUUID] = useState('');
    const [settings, setSettings] = useState<any>(null);
    const [paymentMethod, setPaymentMethod] = useState<'prepaid' | 'cod'>('prepaid');
    const stripeEnabled = settings?.integrations?.['integration.stripe']?.enabled === '1';
    const paypalEnabled = settings?.integrations?.['integration.paypal']?.enabled === '1';
    const razorpayEnabled = settings?.integrations?.['integration.razorpay']?.enabled === '1';
    const enabledGateways: Array<{ id: 'stripe' | 'paypal' | 'razorpay'; label: string; sub: string }> = [
        ...(stripeEnabled ? [{ id: 'stripe' as const, label: 'Card / Apple Pay / Google Pay (Stripe)', sub: 'Global credit & debit cards via Stripe' }] : []),
        ...(paypalEnabled ? [{ id: 'paypal' as const, label: 'PayPal', sub: 'Pay with PayPal balance or card' }] : []),
        ...(razorpayEnabled ? [{ id: 'razorpay' as const, label: 'Online Payment / UPI / Cards (Razorpay)', sub: 'UPI, Net Banking, Wallets & Cards' }] : []),
    ];
    const [selectedGateway, setSelectedGateway] = useState<'stripe' | 'paypal' | 'razorpay'>(
        enabledGateways[0]?.id || 'razorpay'
    );
    const [paymentModal, setPaymentModal] = useState(false);

    // Gift card
    const [gcInput, setGcInput] = useState('');
    const [gcApplied, setGcApplied] = useState<{ code: string; balance: number } | null>(null);
    const [gcValidating, setGcValidating] = useState(false);
    const [gcErr, setGcErr] = useState('');
    const hasFiredTrackingRef = useRef(false);

    useEffect(() => {
        if (cart.items && cart.items.length > 0 && !hasFiredTrackingRef.current) {
            hasFiredTrackingRef.current = true;
            const customerData = user ? {
                email: user.email,
                phone: user.phone,
                name: user.name,
            } : (guest.email || guest.phone ? {
                email: guest.email,
                phone: guest.phone,
                name: guest.name,
                city: guest.city,
                state: guest.state,
                zip: guest.zip,
            } : undefined);

            const cartTotal = cart.items.reduce((acc, i) => acc + (parseFloat(String(i.price)) || 0) * (i.quantity || 1), 0);
            trackInitiateCheckout(cartTotal, cart.items, customerData);
        }
    }, [cart.items, user]);

    useEffect(() => {
        setMounted(true);
        api.get('/api/settings').then(r => setSettings(r.data)).catch(() => { });

        api.get('/api/localization/countries').then(res => {
            if (res.data && res.data.length > 0) {
                setActiveCountryId(res.data[0].id);
                setGuest(p => ({ ...p, country: res.data[0].name }));
            }
        }).catch(() => {});

        api.get('/api/coupons/public').then(async r => {
            setPublicCoupons(r.data.checkout_coupons || []);
            const fetchedMagic = r.data.magic_coupons || [];
            setMagicCoupons(fetchedMagic);
            const milestones: MilestoneCoupon[] = r.data.milestone_coupons || [];
            setMilestoneCoupons(milestones);

            // Auto Apply Logic (Best Unlocked Milestone or Magic Coupon)
            const state = useCartStore.getState();
            if (!state.appliedCoupon && state.items.length > 0) {
                const sub = state.items.reduce((s, i) => s + i.price * i.quantity, 0);
                const items = state.items.map(i => ({ product_id: i.productId, price: i.price, original_price: i.mrp || i.price, quantity: i.quantity }));

                // 1. Check if eligible for any milestone coupon (try highest threshold first)
                const eligibleMilestones = milestones
                    .filter(m => sub >= Number(m.min_cart_value))
                    .sort((a, b) => Number(b.min_cart_value) - Number(a.min_cart_value));

                let applied = false;
                if (eligibleMilestones.length > 0) {
                    for (const em of eligibleMilestones) {
                        try {
                            const applyRes = await api.post('/api/coupons/apply', { code: em.code, cart: { subtotal: sub, items } });
                            if (applyRes.data.success) {
                                state.setAppliedCoupon({ code: applyRes.data.data.coupon.code, discountAmount: applyRes.data.data.discount_amount });
                                applied = true;
                                break;
                            }
                        } catch (e) {
                            // ignore background apply errors
                        }
                    }
                }

                // 2. Fallback to magic coupons if no milestone applied
                if (!applied && fetchedMagic.length > 0) {
                    for (const mc of fetchedMagic) {
                        try {
                            const applyRes = await api.post('/api/coupons/apply', { code: mc.code, cart: { subtotal: sub, items } });
                            if (applyRes.data.success) {
                                state.setAppliedCoupon({ code: applyRes.data.data.coupon.code, discountAmount: applyRes.data.data.discount_amount });
                                break;
                            }
                        } catch (e) {
                            // ignore background auto-apply errors
                        }
                    }
                }
            }
        }).catch(() => { });
    }, []);

    // Fetch Recommended Products for Mobile Checkout
    const fetchRecommendations = useCallback(async () => {
        if (!mounted || cart.items.length === 0) return;
        try {
            const productIds = cart.items.map(i => i.productId).join(',');
            const res = await api.get('/api/cart/recommendations', {
                params: { subtotal, cart_product_ids: productIds }
            });
            if (res.data?.products) {
                setRecommendedProducts(res.data.products);
            }
        } catch (e) {
            // ignore recommendation load errors
        }
    }, [mounted, subtotal, cart.items.length]);

    useEffect(() => {
        fetchRecommendations();
    }, [fetchRecommendations]);

    const handleQuickAddRecommended = async (prod: any) => {
        setAddingRecommendedId(prod.id);
        try {
            const res = await api.get(`/api/products/${prod.slug}`);
            const data = res.data.data || res.data;
            const hasMultipleVariants = data.variants && data.variants.length > 1;
            const hasAttributes = data.variants?.some((v: any) => v.attributes && v.attributes.length > 0);
            if (hasMultipleVariants || hasAttributes || data.size_chart) {
                openQuickView(data, 'cart');
            } else {
                const v = data.variants?.[0];
                cart.addItem({
                    skuId: v?.id || data.id,
                    skuCode: v?.code || undefined,
                    productId: data.id,
                    name: data.name,
                    slug: data.slug,
                    variant: '',
                    price: v?.price ?? data.price,
                    mrp: v?.mrp ?? data.mrp,
                    image: data.image || data.images?.[0]?.url || '',
                    quantity: 1,
                    deliveryDate: data.delivery_timeline?.formatted_date || undefined,
                    exchangeDays: data.is_exchangeable ? data.exchange_days : null,
                    returnDays: data.is_returnable ? data.return_days : null,
                });
            }
        } catch (e) {
            // fallback
        } finally {
            setAddingRecommendedId(null);
        }
    };

    const handleMoveWishlistToCart = async (wItem: WishlistItem) => {
        if (wItem.skuId) {
            cart.addItem({
                skuId: wItem.skuId,
                productId: wItem.productId,
                name: wItem.name,
                slug: wItem.slug,
                variant: wItem.variant || '',
                price: wItem.price,
                mrp: wItem.mrp,
                image: wItem.image,
                quantity: 1,
                colorName: wItem.colorName,
                colorHex: wItem.colorHex,
                sizeName: wItem.sizeName,
                size: wItem.size,
                deliveryDate: wItem.deliveryDate,
            });
            wishlist.removeItem(wItem.productId);
            return;
        }
        try {
            const res = await api.get(`/api/products/${wItem.slug}`);
            const data = res.data.data || res.data;
            openQuickView(data, 'cart');
        } catch (e) {}
    };

    // Sync guest email to cart store for abandoned carts
    useEffect(() => {
        if (guest.email && guest.email.includes('@')) {
            cart.setGuestEmail(guest.email);
        }
    }, [guest.email]);

    // Reactive Auto-Apply, Auto-Upgrade, Auto-Downgrade & Recalculate for Milestone Coupons in Checkout
    useEffect(() => {
        if (!mounted) return;
        if (cart.items.length === 0) {
            if (cart.appliedCoupon) {
                cart.setAppliedCoupon(null);
            }
            return;
        }

        const sub = cart.items.reduce((s, i) => s + Number(i.price) * i.quantity, 0);
        const items = cart.items.map(i => ({ product_id: i.productId, price: i.price, original_price: i.mrp || i.price, quantity: i.quantity }));

        const eligibleMilestones = milestoneCoupons
            .filter(m => sub >= Number(m.min_cart_value))
            .sort((a, b) => Number(b.min_cart_value) - Number(a.min_cart_value));

        const bestMilestone = eligibleMilestones[0];
        const currentCode = cart.appliedCoupon?.code?.toUpperCase();
        const isCurrentAMilestone = milestoneCoupons.some(m => m.code.toUpperCase() === currentCode);
        const isCurrentAMagic = magicCoupons.some(mc => mc.code?.toUpperCase() === currentCode);

        // Case A: Best milestone available
        if (bestMilestone) {
            // Auto-switch to best milestone if:
            // 1. No coupon is applied AND user hasn't explicitly dismissed coupons, OR
            // 2. Currently applied coupon is a milestone coupon (upgrade/downgrade), OR
            // 3. Currently applied coupon is a magic coupon (auto-upgrade to milestone)
            if ((!cart.appliedCoupon && !userDismissedRef.current) || isCurrentAMilestone || isCurrentAMagic) {
                if (currentCode !== bestMilestone.code.toUpperCase()) {
                    const autoApply = async () => {
                        try {
                            const res = await api.post('/api/coupons/apply', {
                                code: bestMilestone.code,
                                cart: { subtotal: sub, items }
                            });
                            if (res.data.success) {
                                cart.setAppliedCoupon({
                                    code: res.data.data.coupon.code,
                                    discountAmount: res.data.data.discount_amount
                                });
                            }
                        } catch (e) {
                            // ignore background auto-apply errors
                        }
                    };
                    autoApply();
                }
            }
        } else {
            // Case B: No milestones are eligible (subtotal dropped below all milestone tiers)
            // If the currently applied coupon is a milestone coupon, auto-remove it and fall back to magic coupon!
            if (isCurrentAMilestone) {
                cart.setAppliedCoupon(null);
            } else if (!cart.appliedCoupon && !userDismissedRef.current && magicCoupons.length > 0) {
                const autoApplyMagic = async () => {
                    for (const mc of magicCoupons) {
                        try {
                            const res = await api.post('/api/coupons/apply', {
                                code: mc.code,
                                cart: { subtotal: sub, items }
                            });
                            if (res.data.success) {
                                cart.setAppliedCoupon({
                                    code: res.data.data.coupon.code,
                                    discountAmount: res.data.data.discount_amount
                                });
                                break;
                            }
                        } catch (e) {}
                    }
                };
                autoApplyMagic();
            }
        }
    }, [mounted, subtotal, milestoneCoupons, magicCoupons, cart.items.length, cart.items.reduce((acc, i) => acc + (i.quantity || 1), 0), cart.appliedCoupon?.code]);

    useEffect(() => {
        const fetchPincode = async () => {
            if (guest.zip.length === 6 && activeCountryId) {
                try {
                    const res = await api.get(`/api/localization/postal-code/${activeCountryId}/${guest.zip}`);
                    if (res.data.found) {
                        setGuest(p => ({
                            ...p,
                            city: res.data.city || p.city,
                            district: res.data.district || p.district,
                            state: res.data.state || p.state,
                        }));
                        setLocked(p => ({
                            ...p,
                            city: !!res.data.city,
                            district: !!res.data.district,
                            state: !!res.data.state,
                        }));
                    } else {
                        setLocked(p => ({ ...p, city: false, district: false, state: false }));
                    }
                } catch (e) {
                    setLocked(p => ({ ...p, city: false, district: false, state: false }));
                }
            } else if (guest.zip.length < 6) {
                setLocked(p => ({ ...p, city: false, district: false, state: false }));
            }
        };
        fetchPincode();
    }, [guest.zip, activeCountryId]);

    const handleApplyCoupon = async (code: string) => {
        userDismissedRef.current = false;
        const c = (code || couponInput).trim().toUpperCase();
        if (!c) return;
        setApplying(true); setCouponErr('');
        const sub = cart.items.reduce((s, i) => s + i.price * i.quantity, 0);
        try {
            const r = await api.post('/api/coupons/apply', {
                code: c,
                cart: { subtotal: sub, items: cart.items.map(i => ({ product_id: i.productId, price: i.price, original_price: i.mrp || i.price, quantity: i.quantity })) }
            });
            if (r.data.success) {
                cart.setAppliedCoupon({ code: r.data.data.coupon.code, discountAmount: r.data.data.discount_amount });
                setCouponModal(false); setCouponInput('');
            } else { setCouponErr(r.data.message); }
        } catch (e: any) { setCouponErr(e.response?.data?.message || 'Invalid coupon.'); }
        finally { setApplying(false); }
    };

    const handleValidateGiftCard = async () => {
        const c = gcInput.trim().toUpperCase();
        if (!c) return;
        setGcValidating(true); setGcErr('');
        try {
            const r = await api.post('/api/gift-cards/validate', { code: c });
            if (r.data.success) {
                setGcApplied({ code: c, balance: r.data.remaining_amount });
                setGcInput('');
            } else { setGcErr(r.data.message); }
        } catch (e: any) { setGcErr(e.response?.data?.message || 'Invalid gift card.'); }
        finally { setGcValidating(false); }
    };

    const maxOrderAmount = parseFloat(settings?.max_order_amount || '0') || 0;

    const handlePlaceOrder = async () => {
        if (maxOrderAmount > 0 && total > maxOrderAmount) {
            setOrderErr(`Maximum order value allowed per order is ${formatPrice(maxOrderAmount)}.`);
            return;
        }
        if (placing) return;
        setOrderErr('');
        let addrPayload: any, custPayload: any;
        if (user && selectedAddr) {
            addrPayload = { address_id: selectedAddr.id, line1: selectedAddr.address_line1, line2: selectedAddr.address_line2 || '', city: selectedAddr.city, state: selectedAddr.state, zip: selectedAddr.zip_code, country: selectedAddr.country, district: selectedAddr.district };
            custPayload = { name: selectedAddr.name, email: selectedAddr.email || user.email, phone: selectedAddr.phone };
        } else {
            const { name, email, phone, line1, city, state, zip } = guest;
            if (!name || !email || !phone || !line1 || !city || !state || !zip) { setOrderErr('Please fill all delivery fields.'); return; }
            
            let finalPhone = phone.trim().replace(/[\s\-]/g, '');
            if (finalPhone.startsWith(guestCountryCode)) {
                finalPhone = finalPhone.substring(guestCountryCode.length);
            }
            const rawCode = guestCountryCode.replace('+', '');
            if (finalPhone.startsWith(rawCode)) {
                finalPhone = finalPhone.substring(rawCode.length);
            }
            finalPhone = `${guestCountryCode}${finalPhone}`;

            addrPayload = { line1, line2: guest.line2, city, district: guest.district, state, zip, country: guest.country };
            custPayload = { name, email, phone: finalPhone };
        }
        setPlacing(true);
        try {
            const r = await api.post('/api/checkout', {
                customer: custPayload, address: addrPayload,
                payment_method: paymentMethod,
                coupon_code: cart.appliedCoupon?.code || null,
                gift_card_code: gcApplied?.code || null,
                referral_code: getStoredReferralCode(),
                cart_token: (cart as any).cartToken || null,
                items: cart.items.map(i => ({ sku_id: i.skuId, quantity: i.quantity, image: i.image }))
            });

            if (r.data.success) {
                const orderUUID = r.data.order_uuid;
                const upfrontAmount = r.data.upfront_amount || 0;

                // If COD (without upfront payment) or Total is 0, we are done
                if ((paymentMethod === 'cod' && upfrontAmount <= 0) || total <= 0) {
                    cart.clearCart(); // Clear only when order is finalized
                    setOrderUUID(orderUUID);
                    window.location.href = `/checkout/thank-you/${orderUUID}`;
                    return;
                }

                // Prepaid / Upfront Flow: Route to selected gateway
                const activeGateway = enabledGateways.find(g => g.id === selectedGateway)?.id || enabledGateways[0]?.id || 'razorpay';

                if (activeGateway === 'stripe') {
                    try {
                        const stripeRes = await api.post('/api/payments/stripe/initiate', { order_uuid: orderUUID });
                        if (stripeRes.data?.checkout_url) {
                            window.location.href = stripeRes.data.checkout_url;
                            return;
                        }
                        throw new Error('Could not initiate Stripe checkout.');
                    } catch (err: any) {
                        setOrderErr(err.response?.data?.message || 'Could not initiate Stripe payment.');
                        setPlacing(false);
                        try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                    }
                    return;
                }

                if (activeGateway === 'paypal') {
                    try {
                        const paypalRes = await api.post('/api/payments/paypal/initiate', { order_uuid: orderUUID });
                        if (paypalRes.data?.approve_url) {
                            window.location.href = paypalRes.data.approve_url;
                            return;
                        }
                        throw new Error('Could not initiate PayPal checkout.');
                    } catch (err: any) {
                        setOrderErr(err.response?.data?.message || 'Could not initiate PayPal payment.');
                        setPlacing(false);
                        try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                    }
                    return;
                }

                // Razorpay Flow
                try {
                    const initRes = await api.post('/api/payment/initiate', { order_uuid: orderUUID });
                    const options = {
                        key: initRes.data.key,
                        amount: initRes.data.amount,
                        currency: getStoreCurrency(),
                        name: initRes.data.name,
                        description: initRes.data.description,
                        order_id: initRes.data.order_id,
                        handler: async (response: any) => {
                            try {
                                const verifyRes = await api.post('/api/payment/verify', {
                                    ...response,
                                    order_uuid: orderUUID
                                });
                                if (verifyRes.data.success) {
                                    cart.clearCart(); // Clear only on successful payment
                                    setOrderUUID(orderUUID);
                                    window.location.href = `/checkout/thank-you/${orderUUID}`;
                                } else {
                                    setOrderErr('Payment verification failed.');
                                    try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                                }
                            } catch (err: any) {
                                setOrderErr(err.response?.data?.message || 'Verification failed.');
                                try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                            }
                        },
                        prefill: initRes.data.prefill,
                        theme: { color: '#000000' },
                        modal: {
                            ondismiss: async () => {
                                setOrderErr('Payment cancelled.');
                                setPlacing(false);
                                try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                            }
                        }
                    };
                    const rzp = new (window as any).Razorpay(options);
                    rzp.open();
                } catch (err: any) {
                    setOrderErr(err.response?.data?.message || 'Could not initiate payment.');
                    setPlacing(false);
                    try { await api.post('/api/payment/failed', { order_uuid: orderUUID }); } catch (e) {}
                }
            } else {
                setOrderErr(r.data.message);
                setPlacing(false);
            }
        } catch (e: any) {
            setOrderErr(e.response?.data?.message || 'Something went wrong. Please try again.');
            setPlacing(false);
        }
    };

    if (!mounted) return <div className="min-h-[60vh]" />;

    /* Success */
    if (orderUUID) return (
        <div className="max-w-md mx-auto px-4 py-28 text-center">
            <div className="w-16 h-16 bg-green-50 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <Check className="w-8 h-8 text-green-500" />
            </div>
            <h1 className="text-2xl font-bold text-gray-900 mb-2">Order Confirmed!</h1>
            <p className="text-sm text-gray-500 mb-1">Thank you for your purchase.</p>
            <p className="text-xs text-gray-400 font-mono mb-10">{orderUUID}</p>
            <div className="flex gap-3 justify-center">
                <Link href="/orders" className="bg-black text-white text-sm font-semibold px-6 py-3 rounded-xl hover:bg-gray-800 transition-all flex items-center gap-2">
                    My Orders <ArrowRight size={15} />
                </Link>
                <Link href="/shop" className="border border-gray-200 text-gray-600 text-sm font-semibold px-6 py-3 rounded-xl hover:border-gray-400 transition-all">
                    Keep Shopping
                </Link>
            </div>
        </div>
    );

    /* Empty */
    if (cart.items.length === 0) return (
        <div className="max-w-sm mx-auto px-4 py-28 text-center">
            <ShoppingBag className="w-12 h-12 text-gray-200 mx-auto mb-5" />
            <h1 className="text-xl font-bold text-gray-900 mb-2">Your bag is empty</h1>
            <p className="text-sm text-gray-400 mb-8">Add items to get started.</p>
            <Link href="/shop" className="inline-flex items-center gap-2 bg-black text-white text-sm font-semibold px-6 py-3 rounded-xl hover:bg-gray-800 transition-all">
                Browse Shop <ArrowRight size={15} />
            </Link>
        </div>
    );

    const mrpTotal = cart.items.reduce((s, i) => s + Math.max(Number(i.mrp) || 0, Number(i.price)) * i.quantity, 0);
    const mrpDiscount = mrpTotal > subtotal ? mrpTotal - subtotal : 0;
    const discount = cart.appliedCoupon?.discountAmount || 0;
    const subtotalAfterDiscount = Math.max(0, subtotal - discount);

    let taxAmount = 0;
    const taxBreakdown: Record<string, number> = {};
    let trueSubtotalAfterDiscount = 0;
    let trueSubtotalBeforeDiscount = 0;

    const isTaxEnabled = settings?.is_tax_enabled == '1';
    const taxLabel = settings?.tax_label || 'Tax';
    const taxInclusive = settings?.tax_inclusion === 'include';

    cart.items.forEach(item => {
        const itemTotal = item.price * item.quantity;
        const itemDiscount = subtotal > 0 ? (itemTotal / subtotal) * discount : 0;
        const itemFinal = itemTotal - itemDiscount;
        let itemTax = 0;
        let trueItemFinal = itemFinal;
        let trueItemTotal = itemTotal;

        if (isTaxEnabled) {
            let taxRate = 0;
            if (item.tax_class && settings?.taxes) {
                const t = settings.taxes.find((t: any) => t.id === item.tax_class);
                if (t) taxRate = parseFloat(t.rate);
            }

            if (taxRate > 0) {
                if (taxInclusive) {
                    trueItemFinal = itemFinal / (1 + (taxRate / 100));
                    trueItemTotal = itemTotal / (1 + (taxRate / 100));
                    itemTax = itemFinal - trueItemFinal;
                } else {
                    trueItemFinal = itemFinal;
                    trueItemTotal = itemTotal;
                    itemTax = itemFinal * (taxRate / 100);
                }
                const rateKey = taxRate.toString();
                taxBreakdown[rateKey] = (taxBreakdown[rateKey] || 0) + itemTax;
                taxAmount += itemTax;
            }
        }
        trueSubtotalAfterDiscount += trueItemFinal;
        trueSubtotalBeforeDiscount += trueItemTotal;
    });

    const calcShipping = (rule: any) => {
        if (!rule) return 0;
        if (rule.type === 'free') return 0;
        if (rule.type === 'included') return 0;
        if (rule.type === 'flat') return parseFloat(rule.fee) || 0;
        if (rule.type === 'conditional') {
            return subtotalAfterDiscount >= (parseFloat(rule.threshold) || 0) ? 0 : (parseFloat(rule.fee) || 0);
        }
        if (rule.type === 'tiered') {
            const tiers = rule.tiers || [];
            for (const t of tiers) {
                if (subtotalAfterDiscount <= (parseFloat(t.up_to) || 0)) {
                    return parseFloat(t.fee) || 0;
                }
            }
            return tiers.length > 0 ? (parseFloat(tiers[tiers.length - 1].fee) || 0) : 0;
        }
        return 0;
    };

    const codApplicableCharge = calcShipping(settings?.shipping_rules?.cod);

    let shipping = 0;
    let shippingType = 'Calculated at next step';
    let prepaidDiscount = 0;

    const activeRule = paymentMethod === 'prepaid' ? settings?.shipping_rules?.prepaid : settings?.shipping_rules?.cod;

    if (activeRule) {
        if (activeRule.type === 'free') {
            shipping = 0;
            shippingType = 'Free';
        } else if (activeRule.type === 'included') {
            shipping = 0;
            shippingType = 'Included';
        } else if (activeRule.type === 'flat') {
            shipping = parseFloat(activeRule.fee) || 0;
            shippingType = shipping === 0 ? 'Free' : formatPrice(shipping);
        } else if (activeRule.type === 'conditional') {
            if (subtotalAfterDiscount >= (parseFloat(activeRule.threshold) || 0)) {
                shipping = 0;
                shippingType = 'Free';
            } else {
                shipping = parseFloat(activeRule.fee) || 0;
                shippingType = shipping === 0 ? 'Free' : formatPrice(shipping);
            }
        } else if (activeRule.type === 'tiered') {
            const tiers = activeRule.tiers || [];
            let matchedFee = 0;
            let applied = false;
            for (const t of tiers) {
                if (subtotalAfterDiscount <= (parseFloat(t.up_to) || 0)) {
                    matchedFee = parseFloat(t.fee) || 0;
                    applied = true;
                    break;
                }
            }
            if (!applied && tiers.length > 0) {
                matchedFee = parseFloat(tiers[tiers.length - 1].fee) || 0;
            }
            shipping = matchedFee;
            shippingType = shipping === 0 ? 'Free' : formatPrice(shipping);
        }

        if (paymentMethod === 'prepaid') {
            if (activeRule.discount_type === 'percent') {
                prepaidDiscount = (subtotalAfterDiscount * (parseFloat(activeRule.discount_value) || 0)) / 100;
            } else if (activeRule.discount_type === 'flat') {
                prepaidDiscount = parseFloat(activeRule.discount_value) || 0;
            }
        }
    }

    let trueShipping = shipping;
    if (isTaxEnabled && shipping > 0) {
        const shippingTaxRate = parseFloat(settings?.shipping_tax_rate || '18');
        if (shippingTaxRate > 0) {
            let shippingTax = 0;
            if (taxInclusive) {
                trueShipping = shipping / (1 + (shippingTaxRate / 100));
                shippingTax = shipping - trueShipping;
            } else {
                trueShipping = shipping;
                shippingTax = shipping * (shippingTaxRate / 100);
            }
            const rateKey = shippingTaxRate.toString();
            taxBreakdown[rateKey] = (taxBreakdown[rateKey] || 0) + shippingTax;
            taxAmount += shippingTax;
        }
    }

    const gcDiscount = gcApplied ? Math.min(gcApplied.balance, taxInclusive ? subtotal - discount + shipping - prepaidDiscount : subtotal - discount + shipping + taxAmount - prepaidDiscount) : 0;

    const total = taxInclusive 
        ? Math.max(0, subtotal - discount + shipping - prepaidDiscount - gcDiscount) 
        : Math.max(0, subtotal - discount + shipping + taxAmount - prepaidDiscount - gcDiscount);

    const exceedsMaxOrder = maxOrderAmount > 0 && total > maxOrderAmount;

    const totalSavings = mrpDiscount + discount + prepaidDiscount + gcDiscount;

    const codRule = settings?.shipping_rules?.cod;
    const codMinOrderAmount = parseFloat(codRule?.min_order_amount) || 0;
    const isCodAvailable = codMinOrderAmount === 0 || subtotalAfterDiscount >= codMinOrderAmount;

    let codUpfrontAmount = 0;
    if (codRule && codRule.upfront_type !== 'none') {
        if (codRule.upfront_type === 'fee_only') {
            codUpfrontAmount = codApplicableCharge;
        } else if (codRule.upfront_type === 'tiered') {
            const upfrontTiers = codRule.upfront_tiers || [];
            for (const t of upfrontTiers) {
                if (total <= (parseFloat(t.up_to) || 0)) {
                    codUpfrontAmount = parseFloat(t.fee) || 0;
                    break;
                }
            }
        }
        codUpfrontAmount = Math.min(codUpfrontAmount, total);
    }

    const hasSelectedAddress = user
        ? !!selectedAddr
        : Boolean(guest.name && guest.email && guest.phone && guest.line1 && guest.city && guest.state && guest.zip);

    const mobileAddressTitle = user
        ? (selectedAddr ? selectedAddr.name : 'Select Address')
        : (guest.name || 'Guest Address');

    const mobileAddressSubtitle = user
        ? (selectedAddr
            ? [selectedAddr.address_line1, selectedAddr.address_line2, selectedAddr.city, selectedAddr.zip_code].filter(Boolean).join(', ')
            : 'Tap to choose or add a delivery address')
        : (hasSelectedAddress
            ? [guest.line1, guest.line2, guest.city, guest.zip].filter(Boolean).join(', ')
            : 'Tap to enter your delivery address');

    const handleMobilePlaceOrder = () => {
        if (!hasSelectedAddress) {
            setMobileAddressModal(true);
            return;
        }
        handlePlaceOrder();
    };

    return (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 pt-5 pb-40 lg:py-16">
            <Head title="Checkout">
                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            </Head>
            
            {/* Processing Modal */}
            {placing && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div className="absolute inset-0 bg-white/80 backdrop-blur-sm"></div>
                    <div className="relative bg-white border border-gray-100 p-8 rounded-3xl shadow-2xl flex flex-col items-center max-w-sm w-full mx-auto text-center z-10 animate-in fade-in zoom-in-95 duration-200">
                        <div className="relative w-16 h-16 mb-6">
                            <div className="absolute inset-0 border-4 border-gray-100 rounded-full"></div>
                            <div className="absolute inset-0 border-4 border-black rounded-full border-t-transparent animate-spin"></div>
                        </div>
                        <h3 className="text-xl font-bold text-gray-900 mb-2">Processing Order</h3>
                        <p className="text-sm text-gray-500 leading-relaxed">
                            Please wait while we secure your items and send your order confirmations... Do not close this window.
                        </p>
                    </div>
                </div>
            )}

            {/* Header */}
            <div className="mb-5 lg:mb-10">
                <h1 className="text-xl lg:text-2xl font-bold text-gray-900">Checkout</h1>
                <p className="text-xs lg:text-sm text-gray-400 mt-0.5 lg:mt-1">{cart.items.length} {cart.items.length === 1 ? 'item' : 'items'} in your bag</p>
            </div>

            {/* ── MOBILE VIEW (ONLY) ─────────────────────────────────────────── */}
            <div className="lg:hidden space-y-4">
                {/* 1. Milestone in compressed view */}
                {milestoneCoupons.length > 0 && (
                    <MilestoneTimeline
                        subtotal={subtotal}
                        milestones={milestoneCoupons}
                        appliedCoupon={cart.appliedCoupon}
                        onApply={handleApplyCoupon}
                        applying={applying}
                        compact
                    />
                )}

                {/* 2. List of items to checkout */}
                <section>
                    <div className="bg-white border-y sm:border sm:rounded-2xl px-4 divide-y divide-gray-50 -mx-4 sm:mx-0">
                        {cart.items.map(item => {
                            const itemTotal = Number(item.price) * (item.quantity || 1);
                            const itemDisc = subtotal > 0 ? (itemTotal / subtotal) * discount : 0;
                            return (
                                <CartRow
                                    key={item.skuId}
                                    item={item}
                                    update={cart.updateQuantity}
                                    remove={cart.removeItem}
                                    itemDiscount={itemDisc}
                                />
                            );
                        })}
                    </div>
                </section>

                {/* 3. Recommended products */}
                {recommendedProducts.length > 0 && (
                    <section className="bg-white border border-gray-100 rounded-2xl p-4 space-y-3">
                        <div className="flex items-center gap-1.5">
                            <Sparkles size={14} className="text-amber-500 shrink-0" />
                            <h2 className="text-xs font-bold text-gray-900 uppercase tracking-wider">
                                {sharedSettings?.cart_drawer_recommendations_title || 'Recommended For You'}
                            </h2>
                        </div>
                        <div className="flex gap-3 overflow-x-auto pb-1 -mx-1 px-1">
                            {recommendedProducts.map((prod) => (
                                <div key={prod.id} className="w-36 shrink-0 border border-gray-100 rounded-xl p-2 bg-gray-50/60 flex flex-col justify-between gap-2">
                                    <div>
                                        <Link href={`/product/${prod.slug}`} className="block aspect-[3/4] bg-white rounded-lg overflow-hidden border border-gray-100 mb-2">
                                            {prod.image ? (
                                                <img src={prod.image} alt={prod.name} className="w-full h-full object-cover" />
                                            ) : (
                                                <div className="w-full h-full flex items-center justify-center text-[10px] text-gray-300 font-bold">NO IMG</div>
                                            )}
                                        </Link>
                                        <p className="text-xs font-semibold text-gray-900 line-clamp-1">{prod.name}</p>
                                        <div className="flex items-baseline gap-1.5 mt-0.5">
                                            <span className="text-xs font-bold text-gray-900">{formatPrice(prod.coupon_price ?? prod.price)}</span>
                                            {(prod.coupon_price ? prod.price : prod.mrp) > (prod.coupon_price ?? prod.price) && (
                                                <span className="text-[10px] text-gray-400 line-through">
                                                    {formatPrice(prod.coupon_price ? prod.price : prod.mrp)}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleQuickAddRecommended(prod)}
                                        disabled={addingRecommendedId === prod.id}
                                        className="w-full py-1.5 rounded-lg bg-black text-white text-[10px] font-bold uppercase tracking-wider hover:bg-gray-800 disabled:opacity-50"
                                    >
                                        {addingRecommendedId === prod.id ? 'Adding…' : 'Add'}
                                    </button>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                {/* 4. Wishlist products (only if wishlist has items) */}
                {wishlist.items.length > 0 && (
                    <section className="bg-white border border-gray-100 rounded-2xl p-4 space-y-3">
                        <div className="flex items-center gap-1.5">
                            <Heart size={13} className="text-red-500 shrink-0" />
                            <h2 className="text-xs font-bold text-gray-900 uppercase tracking-wider">From Your Wishlist</h2>
                        </div>
                        <div className="flex gap-3 overflow-x-auto pb-1 -mx-1 px-1">
                            {wishlist.items.map((wItem) => (
                                <div key={wItem.productId} className="w-36 shrink-0 border border-gray-100 rounded-xl p-2 bg-gray-50/60 flex flex-col justify-between gap-2">
                                    <div>
                                        <Link href={`/product/${wItem.slug}`} className="block aspect-[3/4] bg-white rounded-lg overflow-hidden border border-gray-100 mb-2">
                                            {wItem.image ? (
                                                <img src={wItem.image} alt={wItem.name} className="w-full h-full object-cover" />
                                            ) : (
                                                <div className="w-full h-full flex items-center justify-center text-[10px] text-gray-300 font-bold">NO IMG</div>
                                            )}
                                        </Link>
                                        <p className="text-xs font-semibold text-gray-900 line-clamp-1">{wItem.name}</p>
                                        <div className="flex items-baseline gap-1.5 mt-0.5">
                                            <span className="text-xs font-bold text-gray-900">{formatPrice(wItem.price)}</span>
                                            {wItem.mrp && wItem.mrp > wItem.price && (
                                                <span className="text-[10px] text-gray-400 line-through">{formatPrice(wItem.mrp)}</span>
                                            )}
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleMoveWishlistToCart(wItem)}
                                        className="w-full py-1.5 rounded-lg border border-black text-black bg-white text-[10px] font-bold uppercase tracking-wider hover:bg-black hover:text-white transition-colors"
                                    >
                                        Move to Bag
                                    </button>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                {/* 5. Coupon & Gift Card apply section */}
                <section className="space-y-3">
                    <div className="bg-white border border-gray-100 rounded-2xl p-4">
                        <div className="flex items-center gap-2 mb-3">
                            <Tag size={14} className="text-gray-500" />
                            <p className="text-sm font-semibold text-gray-700">Apply Coupon</p>
                        </div>
                        {cart.appliedCoupon ? (
                            <div className="flex items-center justify-between bg-green-50 border border-green-100 rounded-xl px-4 py-3">
                                <div>
                                    <p className="text-xs font-black text-green-700 tracking-widest uppercase">{cart.appliedCoupon.code}</p>
                                    <p className="text-xs text-green-600 mt-0.5">−{formatPrice(discount)} saved</p>
                                </div>
                                <button
                                    onClick={() => {
                                        userDismissedRef.current = true;
                                        cart.setAppliedCoupon(null);
                                    }}
                                    className="text-green-400 hover:text-green-700 transition-colors p-1"
                                    title="Remove coupon"
                                >
                                    <X size={15} />
                                </button>
                            </div>
                        ) : (
                            <div className="space-y-2">
                                <div className="flex gap-2">
                                    <input
                                        value={couponInput}
                                        onChange={e => setCouponInput(e.target.value.toUpperCase())}
                                        onKeyDown={e => e.key === 'Enter' && handleApplyCoupon('')}
                                        placeholder="Coupon code"
                                        className="flex-1 min-w-0 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 uppercase font-mono tracking-wider focus:outline-none focus:border-gray-500 transition-all"
                                    />
                                    <button onClick={() => handleApplyCoupon('')} disabled={!couponInput || applying}
                                        className="bg-gray-900 text-white text-xs font-bold px-4 rounded-lg hover:bg-black transition-all disabled:opacity-30 shrink-0">
                                        {applying ? '…' : 'Apply'}
                                    </button>
                                </div>
                                {couponErr && <p className="text-xs text-red-500 flex items-center gap-1"><AlertCircle size={11} />{couponErr}</p>}
                                <button onClick={() => setCouponModal(true)} className="w-full flex items-center justify-between text-xs text-gray-500 hover:text-gray-800 py-1.5 px-1 transition-colors">
                                    <span className="flex items-center gap-1.5"><Ticket size={13} />View available coupons</span>
                                    <ChevronRight size={13} />
                                </button>
                            </div>
                        )}
                    </div>

                    <div className="bg-white border border-gray-100 rounded-2xl p-4">
                        <div className="flex items-center gap-2 mb-3">
                            <Gift size={14} className="text-gray-500" />
                            <p className="text-sm font-semibold text-gray-700">Gift Card</p>
                        </div>
                        {gcApplied ? (
                            <div className="flex items-center justify-between bg-violet-50 border border-violet-100 rounded-xl px-4 py-3">
                                <div>
                                    <p className="text-xs font-black text-violet-700 tracking-widest uppercase">{gcApplied.code}</p>
                                    <p className="text-xs text-violet-500 mt-0.5">−{formatPrice(gcDiscount)} applied · {formatPrice(gcApplied.balance - gcDiscount)} left on card</p>
                                </div>
                                <button onClick={() => setGcApplied(null)} className="text-violet-300 hover:text-violet-700 transition-colors p-1"><X size={15} /></button>
                            </div>
                        ) : (
                            <div className="space-y-2">
                                <div className="flex gap-2">
                                    <input
                                        value={gcInput}
                                        onChange={e => setGcInput(e.target.value.toUpperCase())}
                                        onKeyDown={e => e.key === 'Enter' && handleValidateGiftCard()}
                                        placeholder="Gift card code"
                                        className="flex-1 min-w-0 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 uppercase font-mono tracking-wider focus:outline-none focus:border-gray-500 transition-all"
                                    />
                                    <button onClick={handleValidateGiftCard} disabled={!gcInput || gcValidating}
                                        className="bg-violet-700 text-white text-xs font-bold px-4 rounded-lg hover:bg-violet-800 transition-all disabled:opacity-30 shrink-0">
                                        {gcValidating ? '…' : 'Apply'}
                                    </button>
                                </div>
                                {gcErr && <p className="text-xs text-red-500 flex items-center gap-1"><AlertCircle size={11} />{gcErr}</p>}
                            </div>
                        )}
                    </div>
                </section>

                {/* 6. Price breakdown with milestone card */}
                <section className="space-y-4">
                    {milestoneCoupons.length > 0 && (
                        <MilestoneTimeline
                            subtotal={subtotal}
                            milestones={milestoneCoupons}
                            appliedCoupon={cart.appliedCoupon}
                            onApply={handleApplyCoupon}
                            applying={applying}
                        />
                    )}

                    <div className="bg-white border border-gray-100 rounded-2xl p-4">
                        <p className="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-3">Order Summary</p>
                        <div className="space-y-2 text-sm">
                            <div className="flex justify-between text-gray-600">
                                <span>MRP Total</span>
                                <span className="font-medium text-gray-900">{formatPrice(mrpTotal)}</span>
                            </div>
                            {mrpDiscount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Discount on MRP</span>
                                    <span>−{formatPrice(mrpDiscount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-gray-600 font-medium">
                                <span>Cart Subtotal</span>
                                <span>{formatPrice(subtotal)}</span>
                            </div>
                            {discount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Coupon Discount {cart.appliedCoupon?.code && `(${cart.appliedCoupon.code})`}</span>
                                    <span>−{formatPrice(discount)}</span>
                                </div>
                            )}
                            {prepaidDiscount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Prepaid Discount</span>
                                    <span>−{formatPrice(prepaidDiscount)}</span>
                                </div>
                            )}
                            {gcDiscount > 0 && (
                                <div className="flex justify-between text-violet-600">
                                    <span>Gift Card ({gcApplied?.code})</span>
                                    <span>−{formatPrice(gcDiscount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-gray-500">
                                <span>Shipping</span>
                                <span>
                                    {shippingType === 'Free' || shippingType === 'Included' ? shippingType : (shippingType === 'Calculated at next step' ? shippingType : formatPrice(shipping))}
                                </span>
                            </div>
                            {isTaxEnabled && settings?.show_tax_in_cart_checkout !== '0' && (
                                <>
                                    {Object.entries(taxBreakdown).map(([rate, amount]) => (
                                        <div key={rate} className="flex justify-between text-gray-500 text-xs">
                                            <span>{taxLabel} @ {rate}% {taxInclusive ? '(Included)' : '(Excluded)'}</span>
                                            <span>{formatPrice(amount)}</span>
                                        </div>
                                    ))}
                                </>
                            )}
                            {totalSavings > 0 && (
                                <div className="flex justify-between text-green-600 font-medium pt-1">
                                    <span>Total Savings</span>
                                    <span>{formatPrice(totalSavings)}</span>
                                </div>
                            )}
                            <div className="h-px bg-gray-100 my-1" />
                            <div className="flex justify-between font-bold text-gray-900 text-base">
                                <span>Total</span>
                                <span>{formatPrice(total)}</span>
                            </div>
                            {paymentMethod === 'cod' && codUpfrontAmount > 0 && (
                                <div className="mt-2 p-3 bg-orange-50 border border-orange-100 rounded-lg space-y-1.5">
                                    <div className="flex justify-between text-sm text-orange-800 font-semibold">
                                        <span>To Pay Now (Upfront)</span>
                                        <span>{formatPrice(codUpfrontAmount)}</span>
                                    </div>
                                    <div className="flex justify-between text-xs text-orange-700">
                                        <span>To Pay on Delivery</span>
                                        <span>{formatPrice(Math.max(0, total - codUpfrontAmount))}</span>
                                    </div>
                                </div>
                            )}
                        </div>
                        {orderErr && (
                            <div className="mt-3 p-3 bg-red-50 border border-red-100 rounded-xl flex items-start gap-2 text-xs text-red-600">
                                <AlertCircle size={13} className="mt-0.5 shrink-0" /> {orderErr}
                            </div>
                        )}
                    </div>
                </section>
            </div>

            {/* ── DESKTOP VIEW ───────────────────────────────────────────────── */}
            <div className="hidden lg:flex flex-row gap-10 items-start">

                {/* ── LEFT ─────────────────────────────────────────────────── */}
                <div className="flex-1 space-y-10 min-w-0">

                    {/* Cart Items */}
                    <section>
                        <div className="bg-white border-y sm:border sm:rounded-2xl px-4 sm:px-5 divide-y divide-gray-50 -mx-4 sm:mx-0">
                            {cart.items.map(item => {
                                const itemTotal = Number(item.price) * (item.quantity || 1);
                                const itemDisc = subtotal > 0 ? (itemTotal / subtotal) * discount : 0;
                                return (
                                    <CartRow key={item.skuId} item={item} update={cart.updateQuantity} remove={cart.removeItem} itemDiscount={itemDisc} />
                                );
                            })}
                        </div>
                    </section>

                    {/* Auth Prompt for Guests */}
                    {!user && (
                        <div className="bg-white border border-gray-100 rounded-2xl p-6 text-center shadow-sm -mx-4 sm:mx-0">
                            <h3 className="text-base font-bold text-gray-900 mb-2">Already have an account?</h3>
                            <button 
                                onClick={() => openAuthModal('login')}
                                className="inline-flex items-center justify-center px-8 py-3 bg-black text-white text-sm font-semibold rounded-xl hover:bg-gray-800 transition-colors w-full sm:w-auto"
                            >
                                Sign In to Checkout
                            </button>
                            <p className="text-xs text-gray-500 mt-3 max-w-xs mx-auto leading-relaxed">
                                To manage your order properly and get your saved address here, login now.
                            </p>
                        </div>
                    )}

                    {/* Delivery */}
                    <section>
                        <h2 className="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-1.5">
                            <MapPin size={12} /> Delivery Address
                        </h2>
                        {user ? (
                            <div className="bg-white border border-gray-100 rounded-2xl p-5">
                                <CheckoutAddress selectedId={selectedAddr?.id ?? null} onChange={setSelectedAddr} />
                            </div>
                        ) : (
                            <div className="bg-white border border-gray-100 rounded-2xl p-5 space-y-4">
                                <div className="grid grid-cols-1 gap-3">
                                    <Field label="Full Name" value={guest.name} onChange={v => g('name', v)} placeholder="Your name" />
                                    
                                    <div className="">
                                        <label className="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Phone</label>
                                        <div className="flex bg-white rounded-lg overflow-hidden focus-within:ring-1 focus-within:ring-gray-200 focus-within:border-gray-500 border border-gray-200 transition-all">
                                            <CountryCodePicker value={guestCountryCode} onChange={setGuestCountryCode} />
                                            <input 
                                                value={guest.phone} 
                                                onChange={e => g('phone', e.target.value)} 
                                                placeholder="10-digit"
                                                className="flex-1 bg-transparent px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 focus:outline-none" 
                                            />
                                        </div>
                                    </div>

                                    <Field label="Email" value={guest.email} onChange={v => g('email', v)} placeholder="you@email.com" type="email" span />
                                    <Field label="Address Line 1" value={guest.line1} onChange={v => g('line1', v)} placeholder="House, Street" span />
                                    <Field label="Address Line 2" value={guest.line2} onChange={v => g('line2', v)} placeholder="Area, Landmark (optional)" span />
                                    <Field label="Pincode" value={guest.zip} onChange={v => g('zip', v)} span={true} />
                                    <Field label="State" value={guest.state} onChange={v => g('state', v)} readOnly={locked.state} />
                                    <Field label="City" value={guest.city} onChange={v => g('city', v)} readOnly={locked.city} />
                                    <Field label="District" value={guest.district} onChange={v => g('district', v)} readOnly={locked.district} placeholder="District (optional)" />
                                    <Field label="Country" value={guest.country} onChange={v => g('country', v)} readOnly={locked.country} />
                                </div>
                            </div>
                        )}
                    </section>
                </div>

                {/* ── RIGHT ────────────────────────────────────────────────── */}
                <div className="w-full lg:w-[340px] shrink-0 space-y-4 lg:sticky lg:top-24">

                    {/* Coupon */}
                    <div className="bg-white border border-gray-100 rounded-2xl p-5">
                        <div className="flex items-center gap-2 mb-4">
                            <Tag size={14} className="text-gray-500" />
                            <p className="text-sm font-semibold text-gray-700">Apply Coupon</p>
                        </div>

                        {milestoneCoupons.length > 0 && (
                            <MilestoneTimeline
                                subtotal={subtotal}
                                milestones={milestoneCoupons}
                                appliedCoupon={cart.appliedCoupon}
                                onApply={handleApplyCoupon}
                                applying={applying}
                            />
                        )}

                        {cart.appliedCoupon ? (
                            <div className="flex items-center justify-between bg-green-50 border border-green-100 rounded-xl px-4 py-3">
                                <div>
                                    <p className="text-xs font-black text-green-700 tracking-widest uppercase">{cart.appliedCoupon.code}</p>
                                    <p className="text-xs text-green-600 mt-0.5">−{formatPrice(discount)} saved</p>
                                </div>
                                <button
                                    onClick={() => {
                                        userDismissedRef.current = true;
                                        cart.setAppliedCoupon(null);
                                    }}
                                    className="text-green-400 hover:text-green-700 transition-colors p-1"
                                    title="Remove coupon"
                                >
                                    <X size={15} />
                                </button>
                            </div>
                        ) : (
                            <div className="space-y-2">
                                <div className="flex gap-2">
                                    <input
                                        value={couponInput}
                                        onChange={e => setCouponInput(e.target.value.toUpperCase())}
                                        onKeyDown={e => e.key === 'Enter' && handleApplyCoupon('')}
                                        placeholder="Coupon code"
                                        className="flex-1 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 uppercase font-mono tracking-wider focus:outline-none focus:border-gray-500 transition-all"
                                    />
                                    <button onClick={() => handleApplyCoupon('')} disabled={!couponInput || applying}
                                        className="bg-gray-900 text-white text-xs font-bold px-4 rounded-lg hover:bg-black transition-all disabled:opacity-30">
                                        {applying ? '…' : 'Apply'}
                                    </button>
                                </div>
                                {couponErr && <p className="text-xs text-red-500 flex items-center gap-1"><AlertCircle size={11} />{couponErr}</p>}
                                <button onClick={() => setCouponModal(true)} className="w-full flex items-center justify-between text-xs text-gray-500 hover:text-gray-800 py-2 px-1 transition-colors">
                                    <span className="flex items-center gap-1.5"><Ticket size={13} />View available coupons</span>
                                    <ChevronRight size={13} />
                                </button>
                            </div>
                        )}
                    </div>

                    {/* Gift Card */}
                    <div className="bg-white border border-gray-100 rounded-2xl p-5">
                        <div className="flex items-center gap-2 mb-4">
                            <Gift size={14} className="text-gray-500" />
                            <p className="text-sm font-semibold text-gray-700">Gift Card</p>
                        </div>

                        {gcApplied ? (
                            <div className="flex items-center justify-between bg-violet-50 border border-violet-100 rounded-xl px-4 py-3">
                                <div>
                                    <p className="text-xs font-black text-violet-700 tracking-widest uppercase">{gcApplied.code}</p>
                                    <p className="text-xs text-violet-500 mt-0.5">−{formatPrice(gcDiscount)} applied · {formatPrice(gcApplied.balance - gcDiscount)} left on card</p>
                                </div>
                                <button onClick={() => setGcApplied(null)} className="text-violet-300 hover:text-violet-700 transition-colors p-1"><X size={15} /></button>
                            </div>
                        ) : (
                            <div className="space-y-2">
                                <div className="flex gap-2">
                                    <input
                                        value={gcInput}
                                        onChange={e => setGcInput(e.target.value.toUpperCase())}
                                        onKeyDown={e => e.key === 'Enter' && handleValidateGiftCard()}
                                        placeholder="Gift card code"
                                        className="flex-1 border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 uppercase font-mono tracking-wider focus:outline-none focus:border-gray-500 transition-all"
                                    />
                                    <button onClick={handleValidateGiftCard} disabled={!gcInput || gcValidating}
                                        className="bg-violet-700 text-white text-xs font-bold px-4 rounded-lg hover:bg-violet-800 transition-all disabled:opacity-30">
                                        {gcValidating ? '…' : 'Apply'}
                                    </button>
                                </div>
                                {gcErr && <p className="text-xs text-red-500 flex items-center gap-1"><AlertCircle size={11} />{gcErr}</p>}
                            </div>
                        )}
                    </div>

                    {/* Summary */}
                    <div className="bg-white border border-gray-100 rounded-2xl p-5">
                        <p className="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-4">Order Summary</p>

                        <div className="space-y-2.5 text-sm">
                            <div className="flex justify-between text-gray-600">
                                <span>MRP Total</span>
                                <span className="font-medium text-gray-900">{formatPrice(mrpTotal)}</span>
                            </div>
                            {mrpDiscount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Discount on MRP</span>
                                    <span>−{formatPrice(mrpDiscount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-gray-600 font-medium">
                                <span>Cart Subtotal</span>
                                <span>{formatPrice(subtotal)}</span>
                            </div>
                            {discount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Coupon Discount {cart.appliedCoupon?.code && `(${cart.appliedCoupon.code})`}</span>
                                    <span>−{formatPrice(discount)}</span>
                                </div>
                            )}
                            {prepaidDiscount > 0 && (
                                <div className="flex justify-between text-green-600">
                                    <span>Prepaid Discount</span>
                                    <span>−{formatPrice(prepaidDiscount)}</span>
                                </div>
                            )}
                            {gcDiscount > 0 && (
                                <div className="flex justify-between text-violet-600">
                                    <span>Gift Card ({gcApplied?.code})</span>
                                    <span>−{formatPrice(gcDiscount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-gray-500">
                                <span>Shipping</span>
                                <span>
                                    {shippingType === 'Free' || shippingType === 'Included' ? shippingType : (shippingType === 'Calculated at next step' ? shippingType : formatPrice(shipping))}
                                </span>
                            </div>
                            {isTaxEnabled && settings?.show_tax_in_cart_checkout !== '0' && (
                                <>
                                    {Object.entries(taxBreakdown).map(([rate, amount]) => (
                                        <div key={rate} className="flex justify-between text-gray-500 text-xs">
                                            <span>{taxLabel} @ {rate}% {taxInclusive ? '(Included)' : '(Excluded)'}</span>
                                            <span>{formatPrice(amount)}</span>
                                        </div>
                                    ))}
                                </>
                            )}
                            {totalSavings > 0 && (
                                <div className="flex justify-between text-green-600 font-medium pt-1">
                                    <span>Total Savings</span>
                                    <span>{formatPrice(totalSavings)}</span>
                                </div>
                            )}

                            <div className="h-px bg-gray-100 my-1" />
                            <div className="flex justify-between font-bold text-gray-900 text-base">
                                <span>Total</span>
                                <span>{formatPrice(total)}</span>
                            </div>
                            
                            {paymentMethod === 'cod' && codUpfrontAmount > 0 && (
                                <div className="mt-2 p-3 bg-orange-50 border border-orange-100 rounded-lg space-y-2">
                                    <div className="flex justify-between text-sm text-orange-800 font-semibold">
                                        <span>To Pay Now (Upfront)</span>
                                        <span>{formatPrice(codUpfrontAmount)}</span>
                                    </div>
                                    <div className="flex justify-between text-xs text-orange-700">
                                        <span>To Pay on Delivery</span>
                                        <span>{formatPrice(Math.max(0, total - codUpfrontAmount))}</span>
                                    </div>
                                </div>
                            )}
                        </div>

                        {orderErr && (
                            <div className="mt-4 p-3 bg-red-50 border border-red-100 rounded-xl flex items-start gap-2 text-xs text-red-600">
                                <AlertCircle size={13} className="mt-0.5 shrink-0" /> {orderErr}
                            </div>
                        )}

                        <div className="mt-5 border border-gray-200 rounded-xl p-4 cursor-pointer hover:border-gray-400 transition-colors bg-gray-50/50" onClick={() => setPaymentModal(true)}>
                            <div className="flex justify-between items-center">
                                <div>
                                    <p className="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-0.5">Payment Method</p>
                                    <p className="text-sm font-bold text-gray-900">{paymentMethod === 'prepaid' ? 'Online Payment / UPI' : 'Cash on Delivery (COD)'}</p>
                                </div>
                                <span className="text-xs font-bold text-gray-500 underline underline-offset-2">Change</span>
                            </div>
                        </div>

                        {exceedsMaxOrder && (
                            <div className="mt-4 flex items-start gap-2 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                <AlertCircle size={14} className="mt-0.5 shrink-0" />
                                <span>Maximum order value allowed per order is <strong>{formatPrice(maxOrderAmount)}</strong>. Please reduce your cart total to proceed.</span>
                            </div>
                        )}

                        <button onClick={handlePlaceOrder} disabled={placing || exceedsMaxOrder || (!!user && !selectedAddr)}
                            className="mt-5 w-full bg-gray-900 text-white py-3.5 rounded-xl font-semibold text-sm hover:bg-black transition-all active:scale-[0.98] flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed">
                            {placing ? 'Placing Order…' : 'Place Order'}
                            {!placing && <ArrowRight size={16} />}
                        </button>

                        {user && !selectedAddr && (
                            <p className="text-center text-[10px] text-gray-400 mt-3">Select a delivery address above to continue</p>
                        )}
                    </div>
                </div>
            </div>

            <CouponModal open={couponModal} onClose={() => setCouponModal(false)} coupons={publicCoupons} onApply={handleApplyCoupon} applying={applying} />

            {/* Mobile Sticky Bottom Address + Pay Bar */}
            <div className="lg:hidden fixed bottom-[calc(3.5rem+env(safe-area-inset-bottom))] left-0 right-0 z-40 bg-white border-t border-gray-200 shadow-[0_-6px_24px_rgba(0,0,0,0.08)]">
                {/* Address Row */}
                <div className="flex items-center justify-between gap-2 px-4 py-2.5 border-b border-gray-100">
                    <div className="flex items-center gap-2.5 min-w-0">
                        <div className="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200/70 flex items-center justify-center shrink-0">
                            <Home size={14} className="text-amber-600" />
                        </div>
                        <div className="min-w-0">
                            <p className="text-xs text-gray-700 truncate">
                                Delivering to <span className="font-bold text-gray-900">{mobileAddressTitle}</span>
                            </p>
                            <p className="text-[11px] text-gray-500 truncate">{mobileAddressSubtitle}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => setMobileAddressModal(true)}
                        className="shrink-0 text-xs font-bold text-emerald-700 hover:text-emerald-800 px-2 py-1"
                    >
                        {hasSelectedAddress ? 'Change' : 'Add Address'}
                    </button>
                </div>

                {/* Pay Using + Place Order Row */}
                <div className="flex items-center justify-between gap-3 px-4 py-2.5">
                    <button
                        type="button"
                        onClick={() => setPaymentModal(true)}
                        className="flex flex-col items-start min-w-0 text-left"
                    >
                        <span className="flex items-center gap-1 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            Pay Using <ChevronUp size={12} />
                        </span>
                        <span className="text-xs font-bold text-gray-900 truncate mt-0.5">
                            {paymentMethod === 'prepaid' ? 'UPI / Online' : 'Cash on Delivery'}
                        </span>
                    </button>

                    <button
                        type="button"
                        onClick={handleMobilePlaceOrder}
                        disabled={placing || exceedsMaxOrder}
                        style={{ backgroundColor: buynowBg, color: buynowText }}
                        className="flex-1 max-w-[230px] rounded-xl px-4 py-2.5 flex items-center justify-between gap-3 shadow-md active:scale-[0.98] transition-all disabled:opacity-50"
                    >
                        <div className="flex flex-col items-start leading-tight">
                            <span className="text-sm font-black">{formatPrice(total)}</span>
                            <span className="text-[9px] font-bold uppercase tracking-wider opacity-90">Total</span>
                        </div>
                        <span className="text-xs font-bold flex items-center gap-1 whitespace-nowrap">
                            {placing ? 'Placing…' : 'Place Order'}
                            {!placing && <ChevronRight size={14} />}
                        </span>
                    </button>
                </div>
            </div>

            {/* Mobile Address Selector / Form Modal */}
            {mobileAddressModal && (
                <div className="fixed inset-0 z-50 flex items-end justify-center lg:hidden">
                    <div className="absolute inset-0 bg-black/40 backdrop-blur-[2px]" onClick={() => setMobileAddressModal(false)} />
                    <div className="relative bg-white w-full rounded-t-2xl shadow-2xl z-10 max-h-[85vh] flex flex-col overflow-hidden">
                        <div className="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
                            <p className="font-bold text-gray-900 text-sm flex items-center gap-1.5">
                                <MapPin size={15} /> Delivery Address
                            </p>
                            <button onClick={() => setMobileAddressModal(false)} className="p-1.5 hover:bg-gray-100 rounded-lg transition-colors">
                                <X size={16} />
                            </button>
                        </div>
                        <div className="p-4 overflow-y-auto flex-1 space-y-4">
                            {!user && (
                                <div className="bg-gray-50 border border-gray-100 rounded-xl p-3 flex items-center justify-between gap-3">
                                    <p className="text-xs text-gray-600">Have an account? Sign in for saved addresses.</p>
                                    <button
                                        type="button"
                                        onClick={() => { setMobileAddressModal(false); openAuthModal('login'); }}
                                        className="shrink-0 px-3 py-1.5 bg-black text-white text-[11px] font-bold rounded-lg"
                                    >
                                        Sign In
                                    </button>
                                </div>
                            )}

                            {user ? (
                                <CheckoutAddress
                                    selectedId={selectedAddr?.id ?? null}
                                    onChange={(addr) => {
                                        setSelectedAddr(addr);
                                        setMobileAddressModal(false);
                                    }}
                                />
                            ) : (
                                <div className="space-y-3">
                                    <Field label="Full Name" value={guest.name} onChange={v => g('name', v)} placeholder="Your name" />
                                    <div>
                                        <label className="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Phone</label>
                                        <div className="flex bg-white rounded-lg overflow-hidden focus-within:ring-1 focus-within:ring-gray-200 focus-within:border-gray-500 border border-gray-200 transition-all">
                                            <CountryCodePicker value={guestCountryCode} onChange={setGuestCountryCode} />
                                            <input
                                                value={guest.phone}
                                                onChange={e => g('phone', e.target.value)}
                                                placeholder="10-digit"
                                                className="flex-1 bg-transparent px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-300 focus:outline-none"
                                            />
                                        </div>
                                    </div>
                                    <Field label="Email" value={guest.email} onChange={v => g('email', v)} placeholder="you@email.com" type="email" span />
                                    <Field label="Address Line 1" value={guest.line1} onChange={v => g('line1', v)} placeholder="House, Street" span />
                                    <Field label="Address Line 2" value={guest.line2} onChange={v => g('line2', v)} placeholder="Area, Landmark (optional)" span />
                                    <Field label="Pincode" value={guest.zip} onChange={v => g('zip', v)} span={true} />
                                    <Field label="State" value={guest.state} onChange={v => g('state', v)} readOnly={locked.state} />
                                    <Field label="City" value={guest.city} onChange={v => g('city', v)} readOnly={locked.city} />
                                    <Field label="District" value={guest.district} onChange={v => g('district', v)} readOnly={locked.district} placeholder="District (optional)" />
                                    <Field label="Country" value={guest.country} onChange={v => g('country', v)} readOnly={locked.country} />
                                    <button
                                        type="button"
                                        onClick={() => setMobileAddressModal(false)}
                                        className="w-full bg-black text-white py-3 rounded-xl text-xs font-bold uppercase tracking-wider mt-2"
                                    >
                                        Save Address
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Payment Method Modal */}
            {paymentModal && (
                <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4">
                    <div className="absolute inset-0 bg-black/30 backdrop-blur-[2px]" onClick={() => setPaymentModal(false)} />
                    <div className="relative bg-white w-full max-w-md rounded-2xl shadow-xl z-10 overflow-hidden">
                        <div className="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                            <p className="font-bold text-gray-900 text-sm">Select Payment Method</p>
                            <button onClick={() => setPaymentModal(false)} className="p-1.5 hover:bg-gray-100 rounded-lg transition-colors"><X size={16} /></button>
                        </div>
                        <div className="p-5 space-y-3">
                            {(enabledGateways.length > 0 ? enabledGateways : [{ id: 'razorpay' as const, label: 'Online Payment / UPI / Cards', sub: 'Get extra discounts on prepaid orders' }]).map((gw) => (
                                <label key={gw.id} className={`block border rounded-xl p-4 cursor-pointer transition-all ${paymentMethod === 'prepaid' && selectedGateway === gw.id ? "border-black bg-gray-50" : "border-gray-200 hover:border-gray-300"}`}>
                                    <div className="flex items-center gap-3">
                                        <input
                                            type="radio"
                                            name="payment_method"
                                            value={`prepaid_${gw.id}`}
                                            checked={paymentMethod === 'prepaid' && selectedGateway === gw.id}
                                            onChange={() => { setPaymentMethod('prepaid'); setSelectedGateway(gw.id); setPaymentModal(false); }}
                                            className="w-4 h-4 text-black focus:ring-black"
                                        />
                                        <div className="flex-1">
                                            <p className="text-sm font-bold text-gray-900">{gw.label}</p>
                                            <p className="text-xs text-green-600 font-medium mt-0.5">{gw.sub}</p>
                                        </div>
                                    </div>
                                </label>
                            ))}

                            {settings?.shipping_rules?.cod && settings.shipping_rules.cod.enabled !== '0' && settings.shipping_rules.cod.enabled !== false && (
                                <label className={`block border rounded-xl p-4 transition-all ${!isCodAvailable ? "opacity-50 cursor-not-allowed bg-gray-50 border-gray-100" : (paymentMethod === 'cod' ? "border-black bg-gray-50 cursor-pointer" : "border-gray-200 hover:border-gray-300 cursor-pointer")}`}>
                                    <div className="flex items-center gap-3">
                                        <input type="radio" name="payment_method" value="cod" disabled={!isCodAvailable} checked={paymentMethod === 'cod'} onChange={() => { if(isCodAvailable) { setPaymentMethod('cod'); setPaymentModal(false); } }} className="w-4 h-4 text-black focus:ring-black disabled:opacity-50" />
                                        <div className="flex-1">
                                            <p className="text-sm font-bold text-gray-900">Cash on Delivery (COD)</p>
                                            {!isCodAvailable ? (
                                                <p className="text-xs text-red-500 font-medium mt-0.5">Available for orders above {formatPrice(codMinOrderAmount)}</p>
                                            ) : codUpfrontAmount > 0 ? (
                                                <>
                                                    <p className="text-xs text-orange-500 font-medium mt-0.5">Partial upfront payment of {formatPrice(codUpfrontAmount)} required online to place COD order</p>
                                                    {(!codRule || codRule.upfront_refundable != '1') && (
                                                        <p className="text-[11px] text-red-500 mt-1 italic font-semibold">Note: Upfront shipping charges are non-refundable in the event of order cancellation or return.</p>
                                                    )}
                                                </>
                                            ) : codApplicableCharge > 0 ? (
                                                <p className="text-xs text-red-500 font-medium mt-0.5">Extra {formatPrice(codApplicableCharge)} charge applicable</p>
                                            ) : (
                                                <p className="text-xs text-gray-500 font-medium mt-0.5">Pay at your doorstep</p>
                                            )}
                                        </div>
                                    </div>
                                </label>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
