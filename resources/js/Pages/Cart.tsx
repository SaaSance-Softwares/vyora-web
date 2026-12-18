import { useState, useEffect, useRef } from 'react';
import { useCartStore, CartItem } from '@/store/cart';
import { useWishlistStore, WishlistItem } from '@/store/wishlist';
import { formatPrice } from '@/lib/utils';
import { trackAddToCart } from '@/lib/tracking';
import { Link, Head, usePage } from '@inertiajs/react';
import api from '@/lib/api';
import { MilestoneTimeline, MilestoneCoupon } from '@/Components/checkout/MilestoneTimeline';
import { Trash2, Plus, Minus, ArrowRight, ShoppingBag, Heart, Eye, RefreshCcw, RotateCcw, X } from 'lucide-react';

/* ── Cart Item ────────────────────────────────────────────────────────────── */
function CartRow({ item, update, remove }: {
    item: CartItem;
    update: (id: number, q: number) => void;
    remove: (id: number) => void;
}) {
    return (
        <div className="flex flex-col py-5 border-b border-gray-100 last:border-0">
            <div className="flex gap-4">
                <Link href={`/product/${item.slug}`} className="relative w-20 h-24 bg-gray-50 rounded-xl overflow-hidden shrink-0 border border-gray-100 block">
                    {item.image && <img src={item.image} alt={item.name} className="w-full h-full object-cover" />}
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
                            <p className="text-sm font-bold text-gray-900">{formatPrice(item.price * item.quantity)}</p>
                            {item.mrp && item.mrp > item.price ? (
                                <p className="text-[10px] text-gray-400 line-through mt-0.5">{formatPrice(item.mrp * item.quantity)}</p>
                            ) : null}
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

/* ── Wishlist Item ────────────────────────────────────────────────────────── */
function WishlistRow({ item, remove }: { item: WishlistItem; remove: (id: number) => void; }) {
    const cart = useCartStore();

    const handleBuyNow = () => {
        if (!item.skuId) {
            // Needs size selection
            window.location.href = `/product/${item.slug}`;
            return;
        }
        
        cart.addItem({
            skuId: item.skuId,
            productId: item.productId,
            name: item.name,
            slug: item.slug,
            variant: item.variant || '',
            price: item.price,
            mrp: item.mrp,
            image: item.image || '',
            quantity: 1,
            colorName: item.colorName,
            colorHex: item.colorHex,
            sizeName: item.sizeName,
            size: item.size,
            deliveryDate: item.deliveryDate
        });
        
        trackAddToCart({ id: item.productId, price: item.price, name: item.name }, 1);

        remove(item.productId);
    };

    return (
        <div className="flex gap-4 py-5 border-b border-gray-100 last:border-0">
            <Link href={`/product/${item.slug}`} className="relative w-20 h-24 bg-gray-50 rounded-xl overflow-hidden shrink-0 border border-gray-100 block">
                {item.image && <img src={item.image} alt={item.name} className="w-full h-full object-cover" />}
            </Link>

            <div className="flex-1 min-w-0">
                <div className="flex justify-between items-start gap-2">
                    <Link href={`/product/${item.slug}`}>
                        <h3 className="text-sm font-semibold text-gray-900 hover:text-gray-600 transition-colors leading-snug line-clamp-2">{item.name}</h3>
                    </Link>
                    <button onClick={() => remove(item.productId)} className="text-gray-300 hover:text-red-400 transition-colors shrink-0 mt-0.5">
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
                    <div className="flex flex-col">
                        <p className="text-sm font-bold text-gray-900">{formatPrice(item.price)}</p>
                        {item.mrp && item.mrp > item.price ? (
                            <p className="text-[10px] text-gray-400 line-through mt-0.5">{formatPrice(item.mrp)}</p>
                        ) : null}
                    </div>
                    
                    <div className="flex items-center gap-2">
                        <button onClick={handleBuyNow} className="text-[10px] font-black uppercase tracking-widest text-white bg-black border border-black px-3 py-1.5 rounded-lg hover:bg-gray-800 transition-all">
                            Buy Now
                        </button>
                        <Link href={`/product/${item.slug}`} className="text-gray-500 border border-gray-200 p-1.5 rounded-lg hover:bg-gray-50 hover:text-gray-900 transition-all" title="View Product">
                            <Eye size={14} />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    );
}

/* ── Page ─────────────────────────────────────────────────────────────────── */
export default function CartPage() {
    const { settings: sharedSettings } = usePage<any>().props;
    const storeName = sharedSettings?.store_name || 'Store';
    const cart = useCartStore();
    const subtotal = cart.items.reduce((s, i) => s + Number(i.price) * (i.quantity || 1), 0);
    const wishlist = useWishlistStore();
    const [mounted, setMounted] = useState(false);
    const [settings, setSettings] = useState<any>(null);
    const [magicCoupons, setMagicCoupons] = useState<any[]>([]);
    const [milestoneCoupons, setMilestoneCoupons] = useState<MilestoneCoupon[]>([]);
    const userDismissedRef = useRef<boolean>(false);
    const prevItemsLengthRef = useRef<number>(cart.items.length);

    // Reset user dismissal if user adds more items to the cart
    useEffect(() => {
        if (cart.items.length > prevItemsLengthRef.current) {
            userDismissedRef.current = false;
        }
        prevItemsLengthRef.current = cart.items.length;
    }, [cart.items.length]);

    const handleApplyCoupon = async (code: string) => {
        userDismissedRef.current = false;
        try {
            const sub = cart.items.reduce((s, i) => s + i.price * i.quantity, 0);
            const items = cart.items.map(i => ({ product_id: i.productId, price: i.price, original_price: i.mrp || i.price, quantity: i.quantity }));
            const applyRes = await api.post('/api/coupons/apply', { code, cart: { subtotal: sub, items } });
            if (applyRes.data.success) {
                cart.setAppliedCoupon({ code: applyRes.data.data.coupon.code, discountAmount: applyRes.data.data.discount_amount });
            }
        } catch (e) {}
    };

    useEffect(() => {
        setMounted(true);
        api.get('/api/settings').then(r => setSettings(r.data)).catch(() => { });

        // Milestone and Magic Coupons Logic
        api.get('/api/coupons/public').then(async r => {
            const fetchedMagic = r.data.magic_coupons || [];
            setMagicCoupons(fetchedMagic);
            const milestones: MilestoneCoupon[] = r.data.milestone_coupons || [];
            setMilestoneCoupons(milestones);

            const state = useCartStore.getState();
            if (!state.appliedCoupon && state.items.length > 0) {
                const sub = state.items.reduce((s, i) => s + i.price * i.quantity, 0);
                const items = state.items.map(i => ({ product_id: i.productId, price: i.price, original_price: i.mrp || i.price, quantity: i.quantity }));

                // 1. Try highest eligible milestone first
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
                        } catch (e) {}
                    }
                }

                // 2. Fallback to magic coupons
                if (!applied && fetchedMagic.length > 0) {
                    for (const mc of fetchedMagic) {
                        try {
                            const applyRes = await api.post('/api/coupons/apply', { code: mc.code, cart: { subtotal: sub, items } });
                            if (applyRes.data.success) {
                                state.setAppliedCoupon({ code: applyRes.data.data.coupon.code, discountAmount: applyRes.data.data.discount_amount });
                                break;
                            }
                        } catch (e) {}
                    }
                }
            }
        }).catch(() => { });
    }, []);

    // Reactive Auto-Apply, Auto-Upgrade, Auto-Downgrade & Recalculate for Coupons in Cart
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

        // Case A: An eligible milestone exists
        if (bestMilestone) {
            // Auto-switch to best milestone if:
            // 1. No coupon is applied AND user hasn't explicitly dismissed coupons, OR
            // 2. Currently applied coupon is a milestone coupon (upgrade/downgrade), OR
            // 3. Currently applied coupon is a magic coupon (auto-upgrade to milestone)
            if ((!cart.appliedCoupon && !userDismissedRef.current) || isCurrentAMilestone || isCurrentAMagic) {
                if (currentCode !== bestMilestone.code.toUpperCase()) {
                    // Upgrade or downgrade to best milestone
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
                        } catch (e) {}
                    };
                    autoApply();
                } else {
                    // Already on this milestone, but subtotal or items might have changed -> re-sync discount amount
                    const revalidate = async () => {
                        try {
                            const res = await api.post('/api/coupons/apply', {
                                code: bestMilestone.code,
                                cart: { subtotal: sub, items }
                            });
                            if (res.data.success) {
                                if (res.data.data.discount_amount !== cart.appliedCoupon?.discountAmount) {
                                    cart.setAppliedCoupon({
                                        code: res.data.data.coupon.code,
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
            }
        } else {
            // Case B: No milestones are eligible (subtotal dropped below all milestone tiers)
            // If the currently applied coupon is a milestone coupon, auto-remove it!
            if (isCurrentAMilestone) {
                cart.setAppliedCoupon(null);
            }
        }

        // Case C: A non-milestone manual coupon is applied (e.g. VIP or influencer promo)
        // Keep it and re-calculate discount against current subtotal (skip if upgrading magic coupon to milestone)
        if (cart.appliedCoupon && !isCurrentAMilestone && !(bestMilestone && isCurrentAMagic)) {
            const revalidateManual = async () => {
                try {
                    const res = await api.post('/api/coupons/apply', {
                        code: cart.appliedCoupon!.code,
                        cart: { subtotal: sub, items }
                    });
                    if (res.data.success) {
                        if (res.data.data.discount_amount !== cart.appliedCoupon!.discountAmount) {
                            cart.setAppliedCoupon({
                                code: cart.appliedCoupon!.code,
                                discountAmount: res.data.data.discount_amount
                            });
                        }
                    } else {
                        // Requirements no longer met (e.g. min cart value)
                        cart.setAppliedCoupon(null);
                    }
                } catch (e) {
                    cart.setAppliedCoupon(null);
                }
            };
            revalidateManual();
        }
    }, [mounted, subtotal, milestoneCoupons, magicCoupons, cart.items.length, cart.items.reduce((acc, i) => acc + (i.quantity || 1), 0), cart.appliedCoupon?.code]);

    if (!mounted) return <div className="min-h-[60vh]" />;

    if (cart.items.length === 0 && wishlist.items.length === 0) return (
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
    
    let shippingLabel = 'Calculated at checkout';
    if (settings?.shipping_rules?.prepaid) {
        if (settings.shipping_rules.prepaid.type === 'free') shippingLabel = 'Free';
        else if (settings.shipping_rules.prepaid.type === 'included') shippingLabel = 'Included';
        else if (settings.shipping_rules.prepaid.type === 'flat' && parseFloat(settings.shipping_rules.prepaid.fee) === 0) shippingLabel = 'Free';
    }
    
    let taxAmount = 0;
    const isTaxEnabled = settings?.is_tax_enabled == '1';
    const taxLabel = settings?.tax_label || 'Tax';
    const taxInclusive = settings?.tax_inclusion === 'include';
    
    const taxBreakdown: Record<string, number> = {};
    let trueSubtotal = 0;

    cart.items.forEach(item => {
        const itemTotal = item.price * item.quantity;
        let itemTax = 0;
        let trueItemTotal = itemTotal;

        if (isTaxEnabled) {
            let taxRate = 0;
            if (item.tax_class && settings?.taxes) {
                const t = settings.taxes.find((t: any) => t.id === item.tax_class);
                if (t) taxRate = parseFloat(t.rate);
            }
            if (taxRate > 0) {
                if (taxInclusive) {
                    trueItemTotal = itemTotal / (1 + (taxRate / 100));
                    itemTax = itemTotal - trueItemTotal;
                } else {
                    trueItemTotal = itemTotal;
                    itemTax = itemTotal * (taxRate / 100);
                }
                const rateKey = taxRate.toString();
                taxBreakdown[rateKey] = (taxBreakdown[rateKey] || 0) + itemTax;
                taxAmount += itemTax;
            }
        }
        trueSubtotal += trueItemTotal;
    });

    const total = Math.max(0, (taxInclusive ? subtotal : trueSubtotal + taxAmount) - discount);

    return (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-12 md:py-16">
            <Head title="Cart" />
            <div className="mb-10">
                <h1 className="text-2xl font-bold text-gray-900">Your Cart</h1>
                <p className="text-sm text-gray-400 mt-1">
                    {cart.items.length} {cart.items.length === 1 ? 'item' : 'items'} in your bag
                    {wishlist.items.length > 0 && ` • ${wishlist.items.length} saved for later`}
                </p>
            </div>

            <div className="flex flex-col lg:flex-row gap-10 items-start">
                {/* ── LEFT ─────────────────────────────────────────────────── */}
                <div className="flex-1 space-y-10 min-w-0">
                    {/* Cart Items */}
                    {cart.items.length > 0 && (
                        <section>
                            <div className="bg-white border-y sm:border sm:rounded-2xl px-4 sm:px-5 divide-y divide-gray-50 -mx-4 sm:mx-0">
                                {cart.items.map(item => (
                                    <CartRow key={item.skuId} item={item} update={cart.updateQuantity} remove={cart.removeItem} />
                                ))}
                            </div>
                        </section>
                    )}

                    {/* Wishlist Items */}
                    {wishlist.items.length > 0 && (
                        <section>
                            <h2 className="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-1.5 mt-2">
                                <Heart size={12} /> Saved for Later / Wishlist
                            </h2>
                            <div className="bg-white border-y sm:border sm:rounded-2xl px-4 sm:px-5 divide-y divide-gray-50 -mx-4 sm:mx-0">
                                {wishlist.items.map(item => (
                                    <WishlistRow key={item.productId} item={item} remove={wishlist.removeItem} />
                                ))}
                            </div>
                        </section>
                    )}
                </div>

                {/* ── RIGHT ────────────────────────────────────────────────── */}
                {cart.items.length > 0 && (
                    <div className="w-full lg:w-[340px] shrink-0 space-y-4">
                        {milestoneCoupons.length > 0 && (
                            <MilestoneTimeline
                                subtotal={subtotal}
                                milestones={milestoneCoupons}
                                appliedCoupon={cart.appliedCoupon}
                                onApply={handleApplyCoupon}
                                showContinueShoppingLink={true}
                            />
                        )}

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
                                {cart.appliedCoupon && (
                                    <div className="flex justify-between items-center text-green-600 font-medium">
                                        <div className="flex items-center gap-1.5">
                                            <span>Coupon ({cart.appliedCoupon.code})</span>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    userDismissedRef.current = true;
                                                    cart.setAppliedCoupon(null);
                                                }}
                                                className="text-gray-400 hover:text-red-500 p-0.5 rounded transition-colors"
                                                title="Remove coupon"
                                            >
                                                <X size={13} />
                                            </button>
                                        </div>
                                        <span>−{formatPrice(discount)}</span>
                                    </div>
                                )}
                                <div className="flex justify-between text-gray-500">
                                    <span>Shipping</span>
                                    <span>{shippingLabel}</span>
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
                                <div className="h-px bg-gray-100 my-1" />
                                <div className="flex justify-between font-bold text-gray-900 text-base">
                                    <span>Estimated Total</span>
                                    <span>{formatPrice(total)}</span>
                                </div>
                            </div>

                            <Link href="/checkout" className="mt-5 w-full bg-gray-900 text-white py-3.5 rounded-xl font-semibold text-sm hover:bg-black transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                                Proceed to Checkout
                                <ArrowRight size={16} />
                            </Link>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
