import { ProductDetail, Variant } from "@/types";
import { formatPrice, cn } from "@/lib/utils";
import { useState, useMemo, useEffect, useRef, lazy, Suspense } from "react";

import { trackViewContent, trackAddToCart, trackAddToWishlist, hasMetaConsent } from "@/lib/tracking";
import axios from "axios";
import { useCartStore } from "@/store/cart";
import { useWishlistStore } from "@/store/wishlist";
import { useUIStore } from "@/store/ui";
import { useCartDrawerStore } from "@/store/cartDrawer";
import { useUserActivityStore } from "@/store/userActivity";
import { usePage, router, useForm } from '@inertiajs/react';
import { Star, StarHalf, Heart, ShoppingBag, Truck, ShieldCheck, ChevronDown, ChevronUp, X, Ruler, Zap, Camera, Share2, BarChart2, Check, RotateCcw, RefreshCw } from "lucide-react";
const PriceHistoryModal = lazy(() => import("./PriceHistoryModal"));
const ProductImageLightbox = lazy(() => import("./ProductImageLightbox"));

// ── Coupon chip with copy feedback ──────────────────────────────────────────
function CouponChip({ code, parentTextColor, parentSubtextColor }: { code: string; parentTextColor?: string; parentSubtextColor?: string }) {
    const [copied, setCopied] = useState(false);
    const copy = () => {
        navigator.clipboard.writeText(code).catch(() => { });
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };
    return (
        <button
            onClick={copy}
            className="shrink-0 flex items-center gap-1.5 bg-white/15 hover:bg-white/25 border border-white/20 rounded-lg px-2.5 py-1.5 transition-all group"
            title={`Copy ${code}`}
            style={{ borderColor: `${parentTextColor || '#ffffff'}30` }}
        >
            <span style={{ color: parentTextColor || '#ffffff' }} className="font-black text-[11px] tracking-widest font-mono uppercase">{code}</span>
            <span style={{ color: parentSubtextColor || '#c7d2fe' }} className="text-[9px] group-hover:text-white transition-colors">
                {copied ? '✓' : '⎘'}
            </span>
        </button>
    );
}


export default function ProductDetailClient({ product, policies = {}, coupons = [], initialColor = null }: { product: ProductDetail; policies?: Record<string, string>; coupons?: any[]; initialColor?: string | null }) {
    const { openAuthModal, openQuickView } = useUIStore();
    const { auth, settings } = usePage<any>().props;
    
    // Mega Deal Settings
    const megaDealBgFrom = settings?.mega_deal_bg_from || '#2c2c2c';
    const megaDealBgTo = settings?.mega_deal_bg_to || '#2c2c2c';
    const megaDealTextColor = settings?.mega_deal_text_color || '#ffffff';
    const megaDealSubtextColor = settings?.mega_deal_subtext_color || '#9ca3af';
    const megaDealIcon = settings?.mega_deal_icon || '⚡';
    const megaDealBadge = settings?.mega_deal_badge || 'Get at';
    const megaDealSubtext = settings?.mega_deal_subtext || 'With Pre-Applied Coupon';
    
    const wishlist = useWishlistStore();
    const wishlisted = wishlist.isInWishlist(product.id);
    const [isPriceHistoryOpen, setIsPriceHistoryOpen] = useState(false);
    const [activeMobileSlide, setActiveMobileSlide] = useState(0);
    const [zoomIndex, setZoomIndex] = useState<number | null>(null);

    // 1. Sanitize image URLs → always resolve to a local /storage/... path served by Next.js public/
    //    Gallery images come back as bare relative paths (e.g. "storage/products/...")
    //    Master images come back as full URLs (e.g. "http://127.0.0.1:8000/storage/...")
    //    Either way, we strip the backend origin and normalise to an absolute path starting with "/"
    const backendUrl = process.env.NEXT_PUBLIC_BACKEND_URL || 'http://127.0.0.1:8000';
    const sanitizeUrl = (url: string | null | undefined): string | null => {
        if (!url) return null;
        // Strip known backend origins first (handles full URLs)
        let path = url
            .replace(backendUrl, '')
            .replace('http://localhost:8000', '')
            .replace('http://127.0.0.1:8000', '');
            
        // If it's still an absolute URL (e.g. backendUrl mismatch), return it directly to avoid prefixing with "/"
        if (path.startsWith('http://') || path.startsWith('https://')) {
            return path;
        }
            
        // Ensure leading slash (bare relative paths like "storage/..." are missing it)
        if (!path.startsWith('/')) path = `/${path}`;
        return path;
    };

    const cleanMasterImage = sanitizeUrl(product.image);
    const cleanMasterVideo = sanitizeUrl(product.video);

    // De-duplicate images based on URL in case Master was also uploaded to gallery
    const uniqueImages = useMemo(() => {
        const map = new Map();
        if (cleanMasterVideo) {
            map.set(cleanMasterVideo, { id: 'master_video', url: cleanMasterVideo, color_id: null });
        }
        if (cleanMasterImage) {
            map.set(cleanMasterImage, { id: 'master_image', url: cleanMasterImage, color_id: null });
        }
        product.images?.forEach(img => {
            const sanitized = sanitizeUrl(img.url);
            if (sanitized && !map.has(sanitized)) {
                map.set(sanitized, { ...img, url: sanitized });
            }
        });
        return Array.from(map.values());
    }, [product.image, product.video, product.images]);

    // 2. Parse Variants & Attributes
    const colors = useMemo(() => {
        const all = new Map();
        product.variants.forEach(v => {
            const c = v.attributes.find(a => a.name === 'Color');
            // Store entire attribute JSON string via Map mapping
            if (c && !all.has(c.value)) all.set(c.value, c);
        });
        return Array.from(all.values());
    }, [product.variants]);

    const sizes = useMemo(() => {
        const all = new Set<string>();
        const codeMap = new Map<string, string>();
        product.variants.forEach(v => {
            const s = v.attributes.find(a => a.name === 'Size');
            if (s) {
                all.add(s.value);
                codeMap.set(s.value, s.code || s.value);
            }
        });

        const availableInChart = (product.size_chart?.measurements as any)?.rows?.map((r: any) => r.size_code.toUpperCase()) || null;

        // Simplistic order mapping: XS, S, M, L, XL, XXL
        const order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', '4XL', '5XL'];
        return Array.from(all)
            .filter(size => {
                const code = codeMap.get(size) || size;
                // If no size chart, show all sizes. If size chart exists, only show sizes in that chart.
                return !availableInChart || availableInChart.includes(code.toUpperCase());
            })
            .sort((a, b) => {
                const codeA = codeMap.get(a) || a;
                const codeB = codeMap.get(b) || b;
                let iA = order.indexOf(codeA.toUpperCase());
                let iB = order.indexOf(codeB.toUpperCase());
                return (iA !== -1 ? iA : 99) - (iB !== -1 ? iB : 99);
            });
    }, [product.variants, product.size_chart]);

    // Handle selecting a size first (if no color is picked, find one that has this size)
    const handleSizeSelect = (size: string) => {
        if (!selectedColor) {
            // Find first color that has this size in stock
            const firstGoodColor = product.variants.find(v =>
                v.attributes.find(a => a.name === 'Size')?.value === size &&
                v.stock > 0
            )?.attributes.find(a => a.name === 'Color')?.value;

            if (firstGoodColor) {
                setSelectedColor(firstGoodColor);
            }
        }
        setSelectedSize(size);
        setSelectionError(null);
    };

    const availableColors = useMemo(() => {
        return colors
            .filter((c: any) =>
                product.variants.some(
                    v => v.stock > 0 && v.attributes.find(a => a.name === 'Color')?.value === c.value
                )
            )
            .map((c: any) => c.value as string);
    }, [colors, product.variants]);

    const formattedAvailableColors = useMemo(() => {
        if (availableColors.length === 0) return '';
        if (availableColors.length === 1) return availableColors[0];
        if (availableColors.length === 2) return `${availableColors[0]} and ${availableColors[1]}`;
        return `${availableColors.slice(0, -1).join(', ')} and ${availableColors[availableColors.length - 1]}`;
    }, [availableColors]);

    const colorNameById = useMemo(() => {
        const map = new Map<string, string>();
        colors.forEach((c: any) => {
            if (c.id != null) {
                map.set(c.id.toString(), c.value);
            }
        });
        return map;
    }, [colors]);

    const getImageAlt = (img: any, idx: number): string => {
        const mappedColor = img?.color_id != null ? colorNameById.get(img.color_id.toString()) : undefined;
        const viewLabel = idx === 0 ? 'Front View' : `View ${idx + 1}`;
        if (mappedColor) {
            return `${product.name} in ${mappedColor} – ${viewLabel}`;
        }
        return `${product.name} – ${viewLabel}`;
    };

    const resolveInitialColor = (): string | null => {
        if (initialColor && colors.some((c: any) => c.value === initialColor)) {
            return initialColor;
        }
        if (typeof window !== 'undefined') {
            const param = new URLSearchParams(window.location.search).get('color');
            if (param) {
                const slugify = (val: string) => val.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                const needle = slugify(param);
                const matched = colors.find((c: any) =>
                    slugify(c.value) === needle || c.value.trim().toLowerCase() === param.trim().toLowerCase()
                );
                if (matched) return matched.value;
            }
        }
        return null;
    };

    const [selectedColor, setSelectedColor] = useState<string | null>(resolveInitialColor);
    const [selectedSize, setSelectedSize] = useState<string | null>(null);
    const [selectionError, setSelectionError] = useState<string | null>(null);
    const colorScrollRef = useRef<HTMLDivElement | null>(null);
    const [hasMoreColors, setHasMoreColors] = useState(false);

    useEffect(() => {
        const checkOverflow = () => {
            const el = colorScrollRef.current;
            setHasMoreColors(!!el && el.scrollWidth > el.clientWidth + 4);
        };
        checkOverflow();
        window.addEventListener('resize', checkOverflow);
        return () => window.removeEventListener('resize', checkOverflow);
    }, [colors.length]);

    const handleColorSelect = (colorValue: string) => {
        const nextColor = selectedColor === colorValue ? null : colorValue;
        setSelectedColor(nextColor);
        setSelectionError(null);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            if (nextColor) {
                const slug = nextColor.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                url.searchParams.set('color', slug);
            } else {
                url.searchParams.delete('color');
            }
            window.history.replaceState({}, '', url.toString());
        }
    };
    const [pincode, setPincode] = useState(auth?.user?.default_pincode || '');
    const [pincodeResult, setPincodeResult] = useState<{available: boolean, message: string} | null>(null);
    const [isCheckingPincode, setIsCheckingPincode] = useState(false);
    const [actionsInView, setActionsInView] = useState(true);

    useEffect(() => {
        const target = document.getElementById('actions-container');
        if (!target) return;
        const observer = new IntersectionObserver(
            ([entry]) => {
                setActionsInView(entry.isIntersecting);
            },
            { root: null, threshold: 0 }
        );
        observer.observe(target);
        return () => observer.disconnect();
    }, []);

    const checkPincode = async (code: string) => {
        if (!code || code.trim().length < 3) return;
        setIsCheckingPincode(true);
        try {
            const res = await axios.post('/api/check-delivery', { pincode: code.trim() });
            setPincodeResult(res.data);
        } catch (e: any) {
            const msg = e.response?.data?.message || 'Could not verify PIN code.';
            setPincodeResult({ available: false, message: msg });
        } finally {
            setIsCheckingPincode(false);
        }
    };

    useEffect(() => {
        if (auth?.user?.default_pincode) {
            checkPincode(auth.user.default_pincode);
        }
    }, [auth?.user?.default_pincode]);

    // Dynamic Filter Engine: Renders all images on load, tightly filters by matching Attribute Value ID on Color Select
    const displayedImages = useMemo(() => {
        if (!selectedColor) return uniqueImages;
        const colorObj = colors.find(c => c.value === selectedColor);
        if (!colorObj || !colorObj.id) return uniqueImages;

        const filtered = uniqueImages.filter(img => img.color_id && img.color_id.toString() === colorObj.id.toString());
        // Fallback to all images strictly if no gallery images were uploaded mapping to this color
        return filtered.length > 0 ? filtered : uniqueImages;
    }, [uniqueImages, selectedColor, colors]);

    // Accordion & drawer states (all closed by default)
    const [openAccordion, setOpenAccordion] = useState<string | null>(null);
    const [showSizeChart, setShowSizeChart] = useState(false);
    const [sizeChartTab, setSizeChartTab] = useState<'chart' | 'measure'>('chart');
    const [showReviewModal, setShowReviewModal] = useState(false);
    const [selectedReviewImage, setSelectedReviewImage] = useState<string | null>(null);

    // For the size chart drawer: get the active color image
    const activeColorImage = useMemo(() => {
        if (!selectedColor) return displayedImages[0] || null;
        const colorObj = colors.find(c => c.value === selectedColor);
        if (!colorObj) return displayedImages[0] || null;
        return uniqueImages.find(img => img.color_id && img.color_id.toString() === colorObj.id?.toString()) || displayedImages[0] || null;
    }, [selectedColor, colors, uniqueImages, displayedImages]);

    const sizeChartRows = useMemo(() => {
        const rows = (product.size_chart?.measurements as any)?.rows || [];
        const order = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', '4XL', '5XL'];

        return [...rows].sort((a: any, b: any) => {
            let iA = order.indexOf(a.size_code.toUpperCase());
            let iB = order.indexOf(b.size_code.toUpperCase());
            return (iA !== -1 ? iA : 99) - (iB !== -1 ? iB : 99);
        });
    }, [product.size_chart]);

    const sizeChartHeaders = useMemo(() => {
        return (product.size_chart?.measurements as any)?.headers || [];
    }, [product.size_chart]);

    const currentVariant = useMemo(() => {
        if (colors.length > 0 && !selectedColor) return null;
        if (sizes.length > 0 && !selectedSize) return null;
        if (product.variants.length === 0) return null;
        return product.variants.find(v => {
            const colorMatch = colors.length === 0 || v.attributes.find(a => a.name === 'Color')?.value === selectedColor;
            const sizeMatch = sizes.length === 0 || v.attributes.find(a => a.name === 'Size')?.value === selectedSize;
            return colorMatch && sizeMatch;
        }) || null;
    }, [selectedColor, selectedSize, product.variants, colors.length, sizes.length]);

    // Track ViewContent on mount, variant change, or when user accepts consent banner
    useEffect(() => {
        const variantCode = currentVariant?.code || product.variants?.[0]?.code;
        let sentWithConsent = false;

        const fireViewContent = () => {
            if (sentWithConsent) return;
            if (hasMetaConsent()) {
                sentWithConsent = true;
            }
            trackViewContent(product, variantCode);
        };

        fireViewContent();
        window.addEventListener('cookie_consent_updated', fireViewContent);

        if (product?.id) {
            useUserActivityStore.getState().trackView(product.id, currentVariant?.id, {
                name: product.name,
                slug: product.slug,
                price: product.price,
            });
        }

        return () => {
            window.removeEventListener('cookie_consent_updated', fireViewContent);
        };
    }, [product.id, currentVariant?.code]);

    const cart = useCartStore();

    const handleShare = async () => {
        const shareData = {
            title: product.name,
            text: `Check out ${product.name} on ${settings?.store_name || 'VYORA'}!`,
            url: window.location.href,
        };

        if (navigator.share) {
            try {
                await navigator.share(shareData);
            } catch (err) {
                console.error('Error sharing:', err);
            }
        } else {
            try {
                await navigator.clipboard.writeText(window.location.href);
                alert('Product link copied to clipboard!');
            } catch (err) {
                console.error('Failed to copy link:', err);
            }
        }
    };

    const showSelectionWarning = () => {
        const needColor = colors.length > 0 && !selectedColor;
        const needSize = sizes.length > 0 && !selectedSize;
        if (needColor && needSize) {
            setSelectionError('Please select a color and size');
        } else if (needColor) {
            setSelectionError('Please select a color');
        } else if (needSize) {
            setSelectionError('Please select a size');
        } else {
            setSelectionError('Selected variant is currently unavailable');
        }
        (document.getElementById('pdp-variant-selector') || document.getElementById('actions-container'))
            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const resolveCartVariant = () => {
        if (currentVariant) return currentVariant;
        if (product.variants.length === 0) {
            return {
                id: product.id,
                code: (product as any).sku || undefined,
                price: product.price,
                mrp: product.mrp,
                stock: (product as any).stock ?? 1,
            };
        }
        return null;
    };

    function addToCart() {
        const activeVariant = resolveCartVariant();
        if (!activeVariant) return showSelectionWarning();
        const colorObj = colors.find(c => c.value === selectedColor);
        const colorImg = colorObj ? product.images?.find((img: any) => img.color_id?.toString() === colorObj.id?.toString()) : null;
        const variantLabel = [selectedColor, selectedSize].filter(Boolean).join(' - ');
        
        cart.addItem({
            skuId: activeVariant.id,
            skuCode: activeVariant.code || undefined,
            productId: product.id,
            name: product.name,
            slug: product.slug,
            variant: variantLabel,
            price: activeVariant.price,
            mrp: Math.max(Number(activeVariant.mrp) || 0, Number(product.mrp) || 0, Number(activeVariant.price)),
            image: colorImg?.url || cleanMasterImage || '',
            quantity: 1,
            tax_class: product.tax_class,
            colorName: selectedColor || undefined,
            colorHex: colorObj?.meta || undefined,
            sizeName: selectedSize || undefined,
            size: selectedSize || undefined,
            deliveryDate: product.delivery_timeline?.formatted_date || undefined,
            exchangeDays: product.is_exchangeable ? product.exchange_days : null,
            returnDays: product.is_returnable ? product.return_days : null,
        });
        trackAddToCart(product, 1, activeVariant.code);
        if (settings?.cart_drawer_enabled !== '0') {
            useCartDrawerStore.getState().openCartDrawer();
        }
    }

    function handleWishlistToggle() {
        if (!auth?.user) {
            openAuthModal('login');
            return;
        }
        if (wishlisted) {
            wishlist.removeItem(product.id);
        } else {
            const colorObj = colors.find(c => c.value === selectedColor);
            let variantLabel = '';
            if (selectedColor && selectedSize) variantLabel = `${selectedColor} - ${selectedSize}`;
            else if (selectedColor) variantLabel = selectedColor;
            else if (selectedSize) variantLabel = selectedSize;

            wishlist.addItem({
                productId: product.id,
                skuId: currentVariant?.id,
                variant: variantLabel,
                colorName: selectedColor || undefined,
                colorHex: colorObj?.hex_code || undefined,
                sizeName: selectedSize || undefined,
                size: selectedSize || undefined,
                name: product.name,
                slug: product.slug,
                price: currentVariant ? currentVariant.price : product.price,
                mrp: currentVariant ? currentVariant.mrp : product.mrp,
                discount_percentage: product.discount_percentage,
                image: colorObj?.image || cleanMasterImage || '',
                brand: product.brand,
                category: product.category?.name || '',
                deliveryDate: product.delivery_timeline?.formatted_date || undefined,
            });
            trackAddToWishlist(product);
        }
    }

    function buyNow() {
        const activeVariant = resolveCartVariant();
        if (!activeVariant) return showSelectionWarning();
        const colorObj = colors.find(c => c.value === selectedColor);
        const colorImg = colorObj ? product.images?.find((img: any) => img.color_id?.toString() === colorObj.id?.toString()) : null;
        const variantLabel = [selectedColor, selectedSize].filter(Boolean).join(' - ');

        cart.addItem({
            skuId: activeVariant.id,
            skuCode: activeVariant.code || undefined,
            productId: product.id,
            name: product.name,
            slug: product.slug,
            variant: variantLabel,
            price: activeVariant.price,
            mrp: Math.max(Number(activeVariant.mrp) || 0, Number(product.mrp) || 0, Number(activeVariant.price)),
            image: colorImg?.url || cleanMasterImage || '',
            quantity: 1,
            tax_class: product.tax_class,
            colorName: selectedColor || undefined,
            colorHex: colorObj?.meta || undefined,
            sizeName: selectedSize || undefined,
            size: selectedSize || undefined,
            deliveryDate: product.delivery_timeline?.formatted_date || undefined,
            exchangeDays: product.is_exchangeable ? product.exchange_days : null,
            returnDays: product.is_returnable ? product.return_days : null,
        });
        trackAddToCart(product, 1, activeVariant.code);
        router.visit('/checkout');
    }

    const activeCouponPrice = currentVariant ? currentVariant.coupon_price : product.coupon_price;
    const floatingBuyPrice = activeCouponPrice ?? (currentVariant ? currentVariant.price : product.price);
    const [couponHint, setCouponHint] = useState(false);

    const handleCouponBadgeClick = () => {
        if (currentVariant) {
            buyNow();
            return;
        }
        setCouponHint(true);
        document.getElementById('pdp-variant-selector')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => setCouponHint(false), 3500);
    };

    return (
        <>
            {/* Floating Mobile Action Bar */}
            <div 
                className={cn(
                    "fixed left-0 right-0 z-40 bg-white/90 backdrop-blur-md border-t border-gray-200 p-3 sm:hidden transition-transform duration-300 ease-in-out",
                    settings?.mobile_nav_position === 'top'
                        ? "bottom-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
                        : "bottom-[calc(3.5rem+env(safe-area-inset-bottom))]",
                    actionsInView ? "translate-y-full opacity-0 pointer-events-none" : "translate-y-0 opacity-100"
                )}
            >
                <div className="flex gap-2">
                    <button
                        onClick={buyNow}
                        className="flex-1 bg-black text-white py-3 px-4 rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-gray-900 transition-colors shadow-lg shadow-black/20 active:scale-95 flex items-center justify-center gap-1.5"
                    >
                        <span>Buy Now @</span>
                        <span className="text-sm font-black tracking-normal">
                            {formatPrice(floatingBuyPrice)}
                        </span>
                    </button>
                    <button
                        onClick={addToCart}
                        disabled={currentVariant && currentVariant.stock <= 0}
                        aria-label={currentVariant && currentVariant.stock <= 0 ? "Out of Stock" : "Add to Cart"}
                        title={currentVariant && currentVariant.stock <= 0 ? "Out of Stock" : "Add to Cart"}
                        className="w-12 shrink-0 flex items-center justify-center bg-white border-2 border-black text-black py-3 rounded-xl hover:bg-gray-50 transition-colors active:scale-95 disabled:opacity-50"
                    >
                        <ShoppingBag className="w-5 h-5" />
                    </button>
                </div>
            </div>

            <div className="w-full px-0 sm:px-6 lg:px-8 xl:px-12 grid grid-cols-1 md:grid-cols-12 gap-y-4 md:gap-y-10 md:gap-x-8 lg:gap-x-12">
                {/* LEFT COLUMN: Media Gallery */}
                <div className="md:col-span-7">
                    {/* Desktop Masonry Grid (Hidden on Mobile) */}
                    <div className="hidden md:grid grid-cols-2 gap-1 sm:gap-2">
                        {displayedImages.map((img, idx) => (
                            <div key={img.id || idx} className={cn(
                                "relative bg-gray-50 overflow-hidden",
                                idx === 0 && !selectedColor ? "col-span-2 md:h-[calc(100vh-4rem)]" : "col-span-1 aspect-[3/4]"
                            )}>
                                {img.url.match(/\.(mp4|webm|mov|qt)$/i) ? (
                                    <video
                                        src={img.url}
                                        className={cn(idx === 0 && !selectedColor ? "object-contain" : "object-cover", "object-center w-full h-full absolute inset-0")}
                                        autoPlay
                                        loop
                                        muted
                                        playsInline
                                    />
                                ) : (
                                    <img
                                        src={img.url}
                                        alt={getImageAlt(img, idx)}
                                        width={800}
                                        height={1067}
                                        loading={idx === 0 ? "eager" : "lazy"}
                                        decoding={idx === 0 ? "sync" : "async"}
                                        {...(idx === 0 ? { fetchPriority: "high" } : {})}
                                        onClick={() => setZoomIndex(idx)}
                                        className={cn(idx === 0 && !selectedColor ? "object-contain bg-gray-100/50" : "object-cover", "object-center w-full h-full absolute inset-0 cursor-zoom-in")}
                                    />
                                )}
                            </div>
                        ))}
                    </div>

                    {/* Mobile Slider (Native CSS Scroll Snap — zero Swiper JS upfront) */}
                    <div className="md:hidden block relative">
                        <div
                            onScroll={(e) => {
                                const el = e.currentTarget;
                                if (el.clientWidth > 0) {
                                    setActiveMobileSlide(Math.round(el.scrollLeft / el.clientWidth));
                                }
                            }}
                            className="flex overflow-x-auto snap-x snap-mandatory scroll-smooth w-full aspect-[4/5] sm:rounded-xl shadow-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                        >
                            {displayedImages.map((img, idx) => (
                                <div key={img.id || idx} className="relative w-full h-full shrink-0 snap-center bg-gray-50">
                                    {img.url.match(/\.(mp4|webm|mov|qt)$/i) ? (
                                        <video src={img.url} className="w-full h-full object-contain bg-gray-100/50 object-center absolute inset-0" autoPlay loop muted playsInline />
                                    ) : (
                                        <img
                                            src={img.url}
                                            alt={getImageAlt(img, idx)}
                                            width={800}
                                            height={1000}
                                            loading={idx === 0 ? "eager" : "lazy"}
                                            decoding={idx === 0 ? "sync" : "async"}
                                            {...(idx === 0 ? { fetchPriority: "high" } : {})}
                                            onClick={() => setZoomIndex(idx)}
                                            className="w-full h-full absolute inset-0 object-contain bg-gray-100/50 object-center cursor-zoom-in"
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                        {displayedImages.length > 1 && (
                            <div className="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 pointer-events-none">
                                {displayedImages.map((_, idx) => (
                                    <span
                                        key={idx}
                                        className={cn(
                                            "h-1.5 rounded-full transition-all",
                                            activeMobileSlide === idx ? "w-4 bg-black" : "w-1.5 bg-black/30"
                                        )}
                                    />
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                {/* RIGHT COLUMN: Product Details (Sticky scrolling on Desktop) */}
                <div className="md:col-span-5 relative px-4 md:px-0 lg:px-4 xl:pr-16 pt-0 md:pt-12">
                    <div className="md:sticky md:top-24 flex flex-col gap-y-6 md:gap-y-8 pb-12">
                        {/* 1-3. Metadata Header */}
                        <div className="order-1 md:order-1 -mt-1 md:-mt-2">
                            <div className="flex justify-between items-start gap-4">
                                <div>
                                    {product.brand && (
                                        <h2 className="text-xs font-bold tracking-widest text-gray-500 uppercase mb-2">{product.brand}</h2>
                                    )}
                                    <h1 className="text-lg font-normal sm:text-3xl sm:font-medium font-heading text-gray-900 mb-3 leading-tight">{product.name}</h1>
                                </div>
                                <button onClick={handleShare} className="p-2 sm:p-2.5 mt-1 sm:mt-0 shrink-0 border border-gray-200 rounded-full hover:bg-gray-50 hover:border-gray-300 transition-colors" title="Share this product">
                                    <Share2 className="w-4 h-4 sm:w-5 sm:h-5 text-gray-700" />
                                </button>
                            </div>
                            {(product as any).reviews_summary && (product as any).reviews_summary.total_reviews > 0 && (
                                <div className="flex items-center gap-2">
                                    <div className="flex gap-0.5">
                                        {[1, 2, 3, 4, 5].map(i => {
                                            const rating = (product as any).reviews_summary?.average_rating || 0;
                                            return (
                                                <div key={i} className="relative w-4 h-4">
                                                    <Star className="w-4 h-4 text-gray-300 absolute inset-0" />
                                                    {rating >= i ? (
                                                        <Star className="w-4 h-4 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                    ) : rating >= i - 0.5 ? (
                                                        <StarHalf className="w-4 h-4 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                    ) : null}
                                                </div>
                                            );
                                        })}
                                    </div>
                                    <span 
                                        className="text-sm font-medium text-gray-500 underline cursor-pointer hover:text-gray-900 decoration-1 underline-offset-4"
                                        onClick={() => document.getElementById('reviews-section')?.scrollIntoView({ behavior: 'smooth' })}
                                    >
                                        {(product as any).reviews_summary.total_reviews} {((product as any).reviews_summary.total_reviews === 1) ? 'Review' : 'Reviews'}
                                    </span>
                                </div>
                            )}
                        </div>

                        {/* 6. Fit & Fabric */}
                        {(product.fit || product.fabric) && (
                            <div className="order-7 md:order-2 flex flex-wrap gap-2 -mt-2 md:-mt-5">
                                {product.fit && (
                                    <div className="inline-flex items-center rounded-md bg-gray-50 px-2.5 py-1 text-[11px] font-bold text-gray-700 ring-1 ring-inset ring-gray-200 uppercase tracking-widest">
                                        Fit: {product.fit}
                                    </div>
                                )}
                                {product.fabric && (
                                    <div className="inline-flex items-center rounded-md bg-gray-50 px-2.5 py-1 text-[11px] font-bold text-gray-700 ring-1 ring-inset ring-gray-200 uppercase tracking-widest">
                                        Fabric: {product.fabric}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* 8. Short Description */}
                        {product.short_description && (
                            <div className="order-9 md:order-9 text-sm text-gray-600 leading-relaxed" dangerouslySetInnerHTML={{ __html: product.short_description }} />
                        )}

                        {/* 4-5. Pricing Grid */}
                        <div className="order-2 md:order-3 pt-2 md:pt-0 border-t border-gray-200 md:border-none">
                            <div className="flex items-end gap-3">
                                <span className="text-2xl sm:text-3xl font-heading font-extrabold text-gray-900 leading-none">
                                    {formatPrice(currentVariant ? currentVariant.price : product.price)}
                                </span>
                                {((currentVariant?.mrp || product.mrp) > (currentVariant?.price || product.price)) && (
                                    <div className="flex items-center gap-3 pb-0.5">
                                        <span className="text-base sm:text-lg font-medium text-gray-400 line-through leading-none">
                                            {formatPrice(currentVariant ? currentVariant.mrp : product.mrp)}
                                        </span>
                                        <span className="text-xs font-black bg-red-50 text-red-600 px-2 py-1 rounded-md tracking-wide">
                                            {product.discount_percentage}% OFF
                                        </span>
                                    </div>
                                )}
                                <button 
                                    type="button"
                                    onClick={() => setIsPriceHistoryOpen(true)}
                                    title="View Price History"
                                    aria-label="View Price History"
                                    className="min-w-[44px] min-h-[44px] -my-2 flex items-center justify-center text-zinc-400 hover:text-black transition-colors cursor-pointer"
                                >
                                    <BarChart2 className="w-5 h-5" />
                                </button>
                            </div>
                            {(() => {
                                const prepaidRule = settings?.shipping_rules?.prepaid;
                                const isShippingIncluded = prepaidRule
                                    ? (prepaidRule.type === 'included' ||
                                       prepaidRule.type === 'free' ||
                                       (prepaidRule.type === 'flat' && parseFloat(prepaidRule.fee) === 0))
                                    : false;
                                const hasAutoDiscount = Boolean(activeCouponPrice || coupons.length > 0);
                                const lineText = hasAutoDiscount
                                    ? (isShippingIncluded
                                        ? 'Shipping included · Extra discount auto-applied at checkout'
                                        : 'Extra discount auto-applied at checkout')
                                    : (isShippingIncluded
                                        ? 'Inclusive of all taxes and shipping'
                                        : 'Inclusive of all taxes');

                                return (
                                    <p className="text-xs text-gray-600 mt-2.5 sm:mt-3 font-semibold">
                                        {lineText}
                                    </p>
                                );
                            })()}
                            {product.delivery_timeline && (
                                <p className="text-xs text-gray-600 mt-1.5 flex items-center gap-1.5 font-medium">
                                    <Truck className="w-3.5 h-3.5 text-gray-700 shrink-0" />
                                    <span>
                                        Delivered by <strong className="text-gray-900">{product.delivery_timeline.formatted_date}</strong>
                                    </span>
                                </p>
                            )}
                            
                            <div className="hidden sm:flex flex-wrap items-center gap-3 mt-3">
                                {/* Inline Coupon Badge for Product Detail */}
                                {activeCouponPrice && (
                                    <div className="space-y-1.5">
                                        <button
                                            type="button"
                                            onClick={handleCouponBadgeClick}
                                            className="inline-flex items-center gap-1.5 text-[11px] text-gray-600 font-medium bg-green-50/70 hover:bg-green-100/70 px-2.5 py-1.5 rounded-md border border-green-200/70 transition-colors cursor-pointer text-left"
                                        >
                                            <Check size={12} className="text-green-700 shrink-0" strokeWidth={3} />
                                            <span>
                                                Best Price <span className="text-green-700 font-bold">{formatPrice(activeCouponPrice)}</span><span className="hidden sm:inline"> · Auto-applied at checkout</span>
                                            </span>
                                        </button>
                                        {couponHint && (
                                            <p className="text-[11px] font-semibold text-green-700">
                                                ✓ No code needed — select your color & size below and tap Buy Now.
                                            </p>
                                        )}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* MEGA DEAL CARD */}
                        {coupons.length > 0 && (
                            <div 
                                className="order-5 md:order-4 rounded-2xl p-4 flex flex-col gap-4 shadow-xl border border-gray-700/50"
                                style={{ background: `linear-gradient(to right, ${megaDealBgFrom}, ${megaDealBgTo})` }}
                            >
                                {[...coupons].sort((a, b) => {
                                    const sellingPrice = currentVariant?.price ?? product.price;
                                    const getDiscount = (c: any) => {
                                        if (c.type === 'percentage') {
                                            const savings = (sellingPrice * parseFloat(c.discount_amount)) / 100;
                                            return c.max_discount_amount ? Math.min(savings, parseFloat(c.max_discount_amount)) : savings;
                                        }
                                        if (c.type === 'fixed') return Math.min(parseFloat(c.discount_amount), sellingPrice);
                                        return 0;
                                    };
                                    return getDiscount(b) - getDiscount(a);
                                }).map((coupon: any) => {
                                    const sellingPrice = currentVariant?.price ?? product.price;
                                    let discountedPrice: number | null = null;
                                    let savingsValue = 0;
                                    let savingsLabel = '';

                                    if (coupon.type === 'percentage' && coupon.discount_amount) {
                                        savingsValue = (sellingPrice * parseFloat(coupon.discount_amount)) / 100;
                                        if (coupon.max_discount_amount && savingsValue > parseFloat(coupon.max_discount_amount)) {
                                            savingsValue = parseFloat(coupon.max_discount_amount);
                                        }
                                        discountedPrice = sellingPrice - savingsValue;
                                        savingsLabel = `${coupon.discount_amount}% off (${formatPrice(savingsValue)} saved)`;
                                    } else if (coupon.type === 'fixed' && coupon.discount_amount) {
                                        savingsValue = Math.min(parseFloat(coupon.discount_amount), sellingPrice);
                                        discountedPrice = sellingPrice - savingsValue;
                                        savingsLabel = `Flat ${formatPrice(savingsValue)} off`;
                                    } else if (coupon.type === 'free_shipping') {
                                        savingsLabel = 'Free Shipping';
                                        discountedPrice = sellingPrice;
                                    } else if (coupon.type === 'bogo' && coupon.bogo_buy_qty && coupon.bogo_get_qty) {
                                        savingsLabel = `Buy ${coupon.bogo_buy_qty} Get ${coupon.bogo_get_qty} Free`;
                                        discountedPrice = sellingPrice;
                                    }

                                    return (
                                        <div key={coupon.id} className="flex flex-col gap-2.5 group">
                                            <div className="flex items-center justify-center gap-2.5 min-w-0">
                                                <span className="text-xl leading-none shrink-0 flex items-center justify-center" style={{ color: megaDealTextColor }}>
                                                    {megaDealIcon.startsWith('http') ? (
                                                        <img src={megaDealIcon} alt="deal" className="h-6 w-auto object-contain" />
                                                    ) : (
                                                        megaDealIcon
                                                    )}
                                                </span>
                                                <div className="flex flex-wrap items-center justify-center gap-x-1.5 gap-y-0.5 min-w-0 relative group-hover:scale-105 transition-transform duration-300">
                                                    <span 
                                                        className="text-lg font-bold"
                                                        style={{ color: megaDealTextColor }}
                                                    >
                                                        {megaDealBadge}
                                                    </span>
                                                    {discountedPrice !== null && (
                                                        <span 
                                                            className="text-[22px] font-black tracking-tight relative pb-1"
                                                            style={{ color: megaDealTextColor }}
                                                        >
                                                            <span className="relative z-10">{formatPrice(discountedPrice)}</span>
                                                            <svg className="absolute bottom-0 left-0 w-full h-1.5 text-yellow-400" preserveAspectRatio="none" viewBox="0 0 100 100"><path d="M0,80 Q50,90 100,70" stroke="currentColor" strokeWidth="15" fill="none" strokeLinecap="round"/></svg>
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                            <div className="flex items-center justify-center w-full text-center">
                                                <span className="text-xs font-medium tracking-wide uppercase" style={{ color: megaDealTextColor, opacity: 0.85 }}>
                                                    {savingsValue > 0 ? `Extra ${formatPrice(savingsValue)} Off · ${megaDealSubtext}` : megaDealSubtext}
                                                </span>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <div id="pdp-variant-selector" className="order-3 md:order-5 flex flex-col gap-y-5 pt-2 md:pt-0 border-t border-gray-200 md:border-none">
                        {/* 6. Color Selection Swatches */}
                        {colors.length > 0 && (
                            <div>
                                <div className="flex justify-between items-center mb-3 gap-2">
                                    <h3 className="text-sm font-semibold text-gray-900">Color Variant: <span className="text-gray-500 font-normal">{selectedColor}</span></h3>
                                    {hasMoreColors && (
                                        <span className="text-xs font-medium text-gray-500 shrink-0">More colors →</span>
                                    )}
                                </div>
                                <div
                                    ref={colorScrollRef}
                                    className="flex flex-nowrap gap-2.5 overflow-x-auto pb-1 pr-6 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                                >
                                    {colors.map((color: any) => {
                                        // Map color id dynamically back to first matching image uploaded against it via native mapping!
                                        const colorSpecificImg = uniqueImages.find(img => img.color_id && img.color_id.toString() === color.id?.toString());
                                        const matchingImg = colorSpecificImg || uniqueImages[0];
                                        const swatchAlt = colorSpecificImg
                                            ? `${product.name} in ${color.value} – Swatch`
                                            : product.name;
                                        return (
                                            <button
                                                key={color.value}
                                                type="button"
                                                aria-label={`Select ${product.name} in ${color.value}`}
                                                aria-pressed={selectedColor === color.value}
                                                onClick={() => handleColorSelect(color.value)}
                                                className={cn(
                                                    "relative shrink-0 w-[4.25rem] sm:w-[4.5rem] h-[5.25rem] sm:h-[5.5rem] rounded-xl overflow-hidden transition-all group outline-none focus:ring-2 focus:ring-offset-2 focus:ring-black cursor-pointer",
                                                    selectedColor === color.value ? "ring-2 ring-offset-2 ring-black shadow-lg scale-[1.03]" : "border-2 border-transparent hover:border-gray-300 opacity-85 hover:opacity-100"
                                                )}
                                            >
                                                {matchingImg?.url ? (
                                                    matchingImg.url.match(/\.(mp4|webm|mov|qt)$/i) ? (
                                                        <video src={matchingImg.url} className="w-full h-full object-cover absolute inset-0" autoPlay loop muted playsInline />
                                                    ) : (
                                                        <img src={matchingImg.url} alt={swatchAlt} className="w-full h-full absolute inset-0 object-cover" />
                                                    )
                                                ) : (
                                                    <div className="w-full h-full bg-gray-200 flex items-center justify-center text-[10px] font-bold text-gray-500 uppercase">
                                                        {color.value}
                                                    </div>
                                                )}
                                                {/* Hover Tooltip Overlay mapped over visually */}
                                                <span className={cn(
                                                    "absolute inset-x-0 bottom-0 bg-black/60 pt-6 pb-1 flex items-center justify-center text-[9px] text-white font-bold tracking-wider transition-all duration-300 uppercase z-10 text-center leading-none",
                                                    selectedColor === color.value ? "opacity-100 translate-y-0" : "opacity-0 translate-y-full group-hover:opacity-100 group-hover:translate-y-0"
                                                )}>
                                                    {color.value}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                                {formattedAvailableColors && (
                                    <p className="mt-3 text-xs text-gray-600">
                                        <span className="font-semibold text-gray-800">Available Colours:</span>{' '}
                                        {formattedAvailableColors}.
                                    </p>
                                )}
                            </div>
                        )}

                        {/* 7-8. Size Selection */}
                        {sizes.length > 0 && (
                            <div className="pt-2">
                                <div className="flex justify-between items-center mb-3">
                                    <h3 className="text-sm font-semibold text-gray-900">Select Size</h3>
                                    {product.size_chart && (
                                        <button onClick={() => setShowSizeChart(true)} className="min-h-[44px] py-2 px-1 text-xs font-bold text-gray-500 underline uppercase tracking-wider hover:text-black transition-colors underline-offset-4 flex items-center gap-1 cursor-pointer"><Ruler className="w-3 h-3" /> Size Chart</button>
                                    )}
                                </div>
                                <div className="flex flex-wrap gap-2.5">
                                    {sizes.map(size => {
                                        const isAvailable = product.variants.some(v =>
                                            (selectedColor ? v.attributes.find(a => a.name === 'Color')?.value === selectedColor : true) &&
                                            v.attributes.find(a => a.name === 'Size')?.value === size &&
                                            v.stock > 0
                                        );
                                        return (
                                            <button
                                                key={size}
                                                onClick={() => handleSizeSelect(size)}
                                                disabled={!isAvailable}
                                                className={cn(
                                                    "w-[calc(25%-7.5px)] sm:w-16 py-3.5 flex items-center justify-center bg-white border rounded-xl text-sm font-bold transition-all focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-black",
                                                    selectedSize === size
                                                        ? "border-black bg-black text-white shadow-md transform scale-[1.02] cursor-pointer"
                                                        : isAvailable
                                                            ? "border-gray-200 text-gray-900 hover:border-black hover:bg-gray-50 cursor-pointer"
                                                            : "border-gray-100 text-gray-300 cursor-not-allowed bg-gray-50 relative overflow-hidden"
                                                )}
                                            >
                                                {size}
                                                {!isAvailable && (
                                                    <span className="absolute w-full border-t border-gray-300 -rotate-[35deg]" style={{ top: '50%', left: '0' }} />
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        </div> {/* End Options Wrapper */}

                        {/* 9. Commerce Actions */}
                        <div className="order-4 md:order-6 space-y-3 -mt-1 md:-mt-4" id="actions-container">
                            {selectionError && (
                                <div role="alert" className="px-3.5 py-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-semibold">
                                    {selectionError}
                                </div>
                            )}
                            <div className="flex flex-col sm:flex-row gap-3">
                                <button
                                    onClick={buyNow}
                                    className="flex-1 bg-black text-white py-4 px-2 rounded-xl font-bold uppercase tracking-widest text-sm hover:bg-gray-900 transition-colors shadow-xl shadow-black/20 active:scale-[0.98] outline-none focus:ring-2 focus:ring-offset-2 focus:ring-black"
                                >
                                    Buy It Now
                                </button>
                                <div className="flex gap-3 flex-1">
                                    <button
                                        onClick={addToCart}
                                        disabled={currentVariant && currentVariant.stock <= 0}
                                        className="flex-1 bg-white border-2 border-black text-black py-4 px-2 rounded-xl font-bold uppercase tracking-widest text-sm hover:bg-gray-50 transition-colors disabled:opacity-50 disabled:border-gray-300 disabled:text-gray-400 disabled:cursor-not-allowed active:scale-[0.98] outline-none"
                                    >
                                        {currentVariant && currentVariant.stock <= 0 ? "Out of Stock" : "Add to Cart"}
                                    </button>
                                    <button 
                                        onClick={handleWishlistToggle} 
                                        aria-label={wishlisted ? "Remove from Wishlist" : "Add to Wishlist"}
                                        className={`w-14 sm:w-16 shrink-0 flex items-center justify-center border-2 rounded-xl transition-all active:scale-95 outline-none ${wishlisted ? 'border-red-200 bg-red-50 text-red-500' : 'border-gray-200 text-gray-500 hover:text-red-500 hover:border-red-200 hover:bg-red-50'}`}
                                    >
                                        <Heart className={`w-5 h-5 sm:w-6 sm:h-6 ${wishlisted ? 'fill-red-500' : ''}`} />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Trust Badges (Delivery, Exchange, Return) */}
                        {(product.delivery_timeline || product.is_exchangeable || product.is_returnable) && (
                            <div className="order-5 md:order-7 grid grid-flow-col auto-cols-fr gap-2 pt-1">
                                {product.delivery_timeline && (
                                    <div className="flex flex-col items-center text-center bg-gray-50 border border-gray-100 rounded-xl px-2 py-3 gap-1.5">
                                        <Truck className="w-6 h-6 sm:w-7 sm:h-7 text-gray-900 shrink-0" strokeWidth={1.75} />
                                        <span className="text-[11px] sm:text-xs font-semibold text-gray-800 leading-tight">
                                            Delivered by {product.delivery_timeline.formatted_date}
                                        </span>
                                    </div>
                                )}
                                {product.is_exchangeable && (
                                    <div className="flex flex-col items-center text-center bg-gray-50 border border-gray-100 rounded-xl px-2 py-3 gap-1.5">
                                        <RefreshCw className="w-6 h-6 sm:w-7 sm:h-7 text-gray-900 shrink-0" strokeWidth={1.75} />
                                        <span className="text-[11px] sm:text-xs font-semibold text-gray-800 leading-tight">
                                            {product.exchange_days} Days Easy Exchange
                                        </span>
                                    </div>
                                )}
                                {product.is_returnable && (
                                    <div className="flex flex-col items-center text-center bg-gray-50 border border-gray-100 rounded-xl px-2 py-3 gap-1.5">
                                        <RotateCcw className="w-6 h-6 sm:w-7 sm:h-7 text-gray-900 shrink-0" strokeWidth={1.75} />
                                        <span className="text-[11px] sm:text-xs font-semibold text-gray-800 leading-tight">
                                            {product.return_days} Days Easy Return
                                        </span>
                                    </div>
                                )}
                            </div>
                        )}

                        {/* 10. Delivery Pincode */}
                        <div className="order-8 md:order-8 bg-gray-50 p-5 rounded-xl border border-gray-100 space-y-3 mt-4 md:mt-8">
                            <div className="flex items-center gap-2 text-sm font-bold text-gray-900 uppercase tracking-widest">
                                <Truck className="w-4 h-4" />
                                <span>Check Delivery Pincode</span>
                            </div>
                            <div className="flex shadow-sm rounded-lg overflow-hidden">
                                <input
                                    type="text"
                                    placeholder="Enter PIN Code"
                                    value={pincode}
                                    onChange={(e) => setPincode(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && checkPincode(pincode)}
                                    className="flex-1 bg-white border border-gray-200 border-r-0 px-4 py-3 text-sm focus:outline-none focus:bg-gray-50 transition-colors font-medium text-gray-900"
                                />
                                <button 
                                    onClick={() => checkPincode(pincode)}
                                    disabled={isCheckingPincode || !pincode}
                                    className="bg-black text-white px-6 font-bold text-xs tracking-widest hover:bg-gray-800 transition-colors active:scale-95 origin-right disabled:opacity-70"
                                >
                                    {isCheckingPincode ? 'CHECKING...' : 'CHECK'}
                                </button>
                            </div>
                            {pincodeResult ? (
                                <div className="space-y-1">
                                    <p className={`text-[12px] font-bold ${pincodeResult.available ? 'text-green-600' : 'text-red-600'}`}>
                                        {pincodeResult.message}
                                    </p>
                                    {pincodeResult.available && product.delivery_timeline && (
                                        <p className="text-[11.5px] text-gray-700 font-medium">
                                            Expected Delivery: <span className="font-bold text-black">{product.delivery_timeline.formatted_date}</span>
                                        </p>
                                    )}
                                </div>
                            ) : (
                                <p className="text-[11px] text-gray-500 font-medium">Please enter PIN code to check delivery time & availability.</p>
                            )}
                        </div>

                        {/* 11-14. Accordions */}
                        <div className="order-10 md:order-10 border-t border-gray-200 mt-0 md:mt-4 divide-y divide-gray-100">
                            {/* Description */}
                            <div className="py-2">
                                <button onClick={() => setOpenAccordion(openAccordion === 'description' ? null : 'description')} className="flex w-full items-center justify-between py-4 font-bold text-gray-900 group outline-none cursor-pointer">
                                    <span className="uppercase tracking-widest text-sm">Product Description</span>
                                    {openAccordion === 'description' ? <ChevronUp className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" /> : <ChevronDown className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" />}
                                </button>
                                <div className={cn("overflow-hidden transition-all duration-300 ease-in-out", openAccordion === 'description' ? "max-h-[2000px] opacity-100 pb-4" : "max-h-0 opacity-0")}>
                                    <div className="text-sm text-gray-500 leading-relaxed bg-white">
                                        {product.long_description
                                            ? <div className="prose prose-sm max-w-none text-gray-600" dangerouslySetInnerHTML={{ __html: product.long_description }} />
                                            : <p>Premium quality guarantees unmatched durability and comfort. Built identically to exact specifications required for luxury wear. This product maps perfectly to modern street aesthetics.</p>
                                        }
                                    </div>
                                </div>
                            </div>

                            {/* Shipping & Returns — live from Policy Settings */}
                            <div className="py-2">
                                <button onClick={() => setOpenAccordion(openAccordion === 'shipping' ? null : 'shipping')} className="flex w-full items-center justify-between py-4 font-bold text-gray-900 group outline-none cursor-pointer">
                                    <span className="uppercase tracking-widest text-sm">Shipping & Returns</span>
                                    {openAccordion === 'shipping' ? <ChevronUp className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" /> : <ChevronDown className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" />}
                                </button>
                                <div className={cn("overflow-hidden transition-all duration-300 ease-in-out", openAccordion === 'shipping' ? "max-h-[1200px] opacity-100 pb-4" : "max-h-0 opacity-0")}>
                                    <div className="text-sm text-gray-600 space-y-4 leading-relaxed">
                                        {/* Shipping charges */}
                                        <div className="bg-gray-50/60 p-4 rounded-xl border border-gray-100 space-y-3">
                                            {product.delivery_timeline && (
                                                <div className="flex gap-3 pb-3 border-b border-gray-200/60">
                                                    <Truck className="w-5 h-5 mt-0.5 text-black shrink-0" />
                                                    <div>
                                                        <p className="text-black font-medium">Delivered by: <span className="font-bold">{product.delivery_timeline.formatted_date}</span></p>
                                                        {product.delivery_timeline.show_to_user && (
                                                            <p className="text-[11px] text-gray-500 mt-0.5 leading-tight">{product.delivery_timeline.show_to_user}</p>
                                                        )}
                                                    </div>
                                                </div>
                                            )}

                                            <div className="space-y-2">
                                                {(policies.cod_charges || policies.prepaid_charges) ? (
                                                    <>
                                                        {policies.cod_charges && <div className="flex items-center gap-3"><Truck className="w-4 h-4 text-black shrink-0" /><span><strong>COD:</strong> {policies.cod_charges}</span></div>}
                                                        {policies.prepaid_charges && <div className="flex items-center gap-3"><ShoppingBag className="w-4 h-4 text-black shrink-0" /><span><strong>Prepaid:</strong> {policies.prepaid_charges}</span></div>}
                                                    </>
                                                ) : (
                                                    <>
                                                        <div className="flex gap-3"><Truck className="w-5 h-5 text-black shrink-0" /><p>Free shipping on all prepaid orders across the nation.</p></div>
                                                        <div className="flex gap-3"><ShoppingBag className="w-5 h-5 text-black shrink-0" /><p>Dispatch within 24–48 business hours.</p></div>
                                                        <div className="flex gap-3"><ShieldCheck className="w-5 h-5 text-black shrink-0" /><p>Hassle-free returns & exchanges supported.</p></div>
                                                    </>
                                                )}
                                            </div>
                                        </div>
                                        {/* Returns */}
                                        {policies.return_policy && (
                                            <div>
                                                <div className="flex items-center gap-2 mb-2">
                                                    <h3 className="text-base font-bold uppercase tracking-widest text-black">Returns</h3>
                                                    {product.is_returnable ? (
                                                        <span className="text-[10px] font-bold bg-green-100 text-green-800 px-2 py-0.5 rounded-full uppercase tracking-wider shadow-sm">Returnable</span>
                                                    ) : (
                                                        <span className="text-[10px] font-bold bg-red-100 text-red-800 px-2 py-0.5 rounded-full uppercase tracking-wider shadow-sm">Non-Returnable (Exchange Only)</span>
                                                    )}
                                                </div>
                                                <div dangerouslySetInnerHTML={{ __html: policies.return_policy }} />
                                            </div>
                                        )}
                                        {/* Exchanges */}
                                        {policies.exchange_policy && (
                                            <div>
                                                <h3 className="text-base font-bold uppercase tracking-widest text-black mb-2">Exchanges</h3>
                                                <div dangerouslySetInnerHTML={{ __html: policies.exchange_policy }} />
                                            </div>
                                        )}
                                        {/* Refund Method */}
                                        {policies.refund_method && (
                                            <div className="pt-2 border-t border-gray-100 mt-2">
                                                <h3 className="text-base font-bold uppercase tracking-widest text-black mb-1">Refund Method</h3>
                                                <div className="text-sm text-gray-600" dangerouslySetInnerHTML={{ __html: policies.refund_method }} />
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>

                            {/* Extra policy sections — from JSON array set in Admin → Policy Settings */}
                            {(() => {
                                try {
                                    const sections: { heading: string; content: string }[] =
                                        JSON.parse(policies.extra_sections || '[]');
                                    return sections.map((sec, i) =>
                                        sec.heading ? (
                                            <div key={i} className="py-2">
                                                <button
                                                    onClick={() => setOpenAccordion(openAccordion === `extra-${i}` ? null : `extra-${i}`)}
                                                    className="flex w-full items-center justify-between py-4 font-bold text-gray-900 group outline-none cursor-pointer"
                                                >
                                                    <span className="uppercase tracking-widest text-sm">{sec.heading}</span>
                                                    {openAccordion === `extra-${i}`
                                                        ? <ChevronUp className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" />
                                                        : <ChevronDown className="w-5 h-5 text-gray-400 group-hover:text-black transition-colors" />}
                                                </button>
                                                <div className={cn("overflow-hidden transition-all duration-300 ease-in-out", openAccordion === `extra-${i}` ? "max-h-[1200px] opacity-100 pb-4" : "max-h-0 opacity-0")}>
                                                    <div className="text-sm text-gray-600 leading-relaxed">
                                                        {sec.heading.toUpperCase() === 'DELIVERY TIMELINE' && product.delivery_timeline ? (
                                                            <div className="flex gap-3">
                                                                <Truck className="w-5 h-5 mt-0.5 text-black shrink-0" />
                                                                <div>
                                                                    <p className="text-black font-medium">Delivered by: <span className="font-bold">{product.delivery_timeline.formatted_date}</span></p>
                                                                    {product.delivery_timeline.show_to_user && (
                                                                        <p className="text-[11px] text-gray-500 mt-0.5 leading-tight">{product.delivery_timeline.show_to_user}</p>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        ) : (
                                                            <div dangerouslySetInnerHTML={{ __html: sec.content }} />
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        ) : null
                                    );
                                } catch { return null; }
                            })()}
                        </div>

                        {/* 17. Security Footer */}
                        <div className="order-11 md:order-11 flex flex-wrap items-center justify-between pt-8 pb-12 border-t border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-widest gap-4">
                            <div className="flex items-center gap-1.5 p-2 bg-gray-50 rounded text-black"><ShieldCheck className="w-4 h-4" /> 100% Original</div>
                            <span>SKU: {currentVariant ? currentVariant.code : 'SELECT'}</span>
                            {product.category && <span>Cat: {product.category}</span>}
                        </div>

                    </div>
                </div>
            </div>

            {/* ─── REVIEWS SECTION ────────────────────────────────── */}
            <div id="reviews-section" className="max-w-4xl mx-auto px-4 py-16 border-t border-gray-100">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-12">
                    <div>
                        <h2 className="text-2xl font-bold font-heading mb-2">Customer Reviews</h2>
                        {(product as any).reviews_summary && (product as any).reviews_summary.total_reviews > 0 ? (
                            <div className="flex items-center gap-3">
                                <div className="flex gap-1">
                                    {[1, 2, 3, 4, 5].map(i => {
                                        const rating = (product as any).reviews_summary?.average_rating || 0;
                                        return (
                                            <div key={i} className="relative w-5 h-5">
                                                <Star className="w-5 h-5 text-gray-200 absolute inset-0" />
                                                {rating >= i ? (
                                                    <Star className="w-5 h-5 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                ) : rating >= i - 0.5 ? (
                                                    <StarHalf className="w-5 h-5 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                ) : null}
                                            </div>
                                        );
                                    })}
                                </div>
                                <span className="font-bold text-gray-900 text-lg">{(product as any).reviews_summary.average_rating} out of 5</span>
                                <span className="text-gray-500 text-sm">({(product as any).reviews_summary.total_reviews} reviews)</span>
                            </div>
                        ) : (
                            <p className="text-gray-500">No reviews yet.</p>
                        )}
                    </div>
                    {auth?.user && (
                        <button 
                            onClick={() => setShowReviewModal(true)}
                            className="bg-black text-white px-6 py-3 rounded-xl font-bold uppercase tracking-widest text-sm hover:bg-gray-800 transition-colors"
                        >
                            Write a Review
                        </button>
                    )}
                </div>

                <div className="space-y-8">
                    {((product as any).reviews || []).map((review: any) => (
                        <div key={review.id} className="border-b border-gray-100 pb-8">
                            <div className="flex items-center justify-between mb-2">
                                <div className="flex items-center gap-3">
                                    <div className="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center font-bold text-gray-500">
                                        {review.user.name.charAt(0).toUpperCase()}
                                    </div>
                                    <div>
                                        <p className="font-bold text-gray-900 text-sm">{review.user.name}</p>
                                        <p className="text-xs text-gray-400">{review.created_at}</p>
                                    </div>
                                </div>
                                <div className="flex gap-0.5">
                                    {[1, 2, 3, 4, 5].map(i => {
                                        const rating = review.rating || 0;
                                        return (
                                            <div key={i} className="relative w-4 h-4">
                                                <Star className="w-4 h-4 text-gray-200 absolute inset-0" />
                                                {rating >= i ? (
                                                    <Star className="w-4 h-4 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                ) : rating >= i - 0.5 ? (
                                                    <StarHalf className="w-4 h-4 fill-yellow-400 text-yellow-400 absolute inset-0 pointer-events-none" />
                                                ) : null}
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                            {review.comment && (
                                <p className="text-gray-700 text-sm leading-relaxed mt-4">{review.comment}</p>
                            )}
                            {review.images && review.images.length > 0 && (
                                <div className="flex flex-wrap gap-2 mt-4">
                                    {review.images.map((img: any) => {
                                        const isHeic = img.url.toLowerCase().endsWith('.heic') || img.url.toLowerCase().endsWith('.heif');
                                        return (
                                            <button 
                                                type="button" 
                                                onClick={() => setSelectedReviewImage(img.url)} 
                                                key={img.id}
                                                className="w-20 h-20 rounded-lg overflow-hidden border border-gray-200 hover:opacity-80 transition-opacity relative group"
                                            >
                                                {isHeic ? (
                                                    <div className="w-full h-full bg-gray-100 flex flex-col items-center justify-center text-gray-400">
                                                        <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                        <span className="text-[10px] font-bold mt-0.5">HEIC</span>
                                                    </div>
                                                ) : (
                                                    <img 
                                                        src={img.url} 
                                                        className="w-full h-full object-cover" 
                                                        onError={(e) => {
                                                            e.currentTarget.onerror = null;
                                                            e.currentTarget.parentElement!.innerHTML = '<div class="w-full h-full bg-gray-100 flex flex-col items-center justify-center text-gray-400"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg><span class="text-[10px] font-bold mt-0.5">IMG</span></div>';
                                                        }} 
                                                    />
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                            {review.admin_reply && (
                                <div className="mt-4 bg-gray-50 p-4 rounded-xl border-l-4 border-black">
                                    <p className="text-xs font-bold uppercase tracking-widest text-gray-900 mb-1">Store Reply</p>
                                    <p className="text-sm text-gray-700">{review.admin_reply}</p>
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            </div>

            {/* ─── SIZE CHART OFF-CANVAS DRAWER ─────────────────────────── */}
            {/* Backdrop */}
            <div
                onClick={() => setShowSizeChart(false)}
                className={cn(
                    "fixed inset-0 bg-black/40 z-40 transition-opacity duration-300",
                    showSizeChart ? "opacity-100 pointer-events-auto" : "opacity-0 pointer-events-none"
                )}
            />
            {/* Panel */}
            <div className={cn(
                "fixed top-0 right-0 h-full w-full max-w-md bg-white z-50 shadow-2xl flex flex-col transition-transform duration-300 ease-in-out",
                showSizeChart ? "translate-x-0" : "translate-x-full"
            )}>
                {/* Close */}
                <button
                    onClick={() => setShowSizeChart(false)}
                    className="absolute top-4 left-4 p-2 rounded-full hover:bg-gray-100 transition-colors z-10"
                >
                    <X className="w-5 h-5 text-gray-600" />
                </button>

                {/* Product Summary Header */}
                <div className="flex items-center gap-4 px-6 pt-14 pb-5 border-b border-gray-100">
                    {activeColorImage && (
                        <div className="relative w-20 h-24 rounded-xl overflow-hidden shrink-0 bg-gray-50">
                            {activeColorImage.url.match(/\.(mp4|webm|mov|qt)$/i) ? (
                                <video src={activeColorImage.url} className="w-full h-full object-cover absolute inset-0" autoPlay loop muted playsInline />
                            ) : (
                                <img src={activeColorImage.url} alt={getImageAlt(activeColorImage, 0)} className="w-full h-full absolute inset-0 object-cover" />
                            )}
                        </div>
                    )}
                    <div className="min-w-0">
                        {product.brand && <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">{product.brand}</p>}
                        <p className="text-sm font-semibold text-gray-900 leading-snug line-clamp-2">{product.name}</p>
                        <div className="flex items-center gap-2 mt-2">
                            <span className="text-base font-extrabold text-gray-900">{formatPrice(product.price)}</span>
                            {product.mrp > product.price && (
                                <>
                                    <span className="text-sm text-gray-400 line-through">{formatPrice(product.mrp)}</span>
                                    <span className="text-xs font-bold text-green-600">{product.discount_percentage}% OFF</span>
                                </>
                            )}
                        </div>
                    </div>
                </div>

                {/* Tabs */}
                <div className="flex border-b border-gray-200 shrink-0">
                    <button
                        onClick={() => setSizeChartTab('chart')}
                        className={cn(
                            "flex-1 py-3.5 text-sm font-bold tracking-wide transition-colors",
                            sizeChartTab === 'chart' ? "border-b-2 border-black text-black" : "text-gray-400 hover:text-gray-700"
                        )}
                    >Size Chart</button>
                    <button
                        onClick={() => setSizeChartTab('measure')}
                        className={cn(
                            "flex-1 py-3.5 text-sm font-bold tracking-wide transition-colors",
                            sizeChartTab === 'measure' ? "border-b-2 border-black text-black" : "text-gray-400 hover:text-gray-700"
                        )}
                    >How to Measure</button>
                </div>

                {/* Scrollable Content */}
                <div className="flex-1 overflow-y-auto">
                    {sizeChartTab === 'chart' ? (
                        <div className="p-4">
                            <p className="text-right text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Measurements table (Inches)</p>
                            <div className="overflow-x-auto rounded-xl border border-gray-100">
                                <table className="w-full text-sm text-center">
                                    <thead>
                                        <tr className="bg-gray-50 text-gray-500 text-xs font-bold uppercase tracking-wider">
                                            <th className="py-3 px-3 text-left">Size</th>
                                            {sizeChartHeaders.map((header: string) => (
                                                <th key={header} className="py-3 px-3">{header}</th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-50">
                                        {sizeChartRows.length > 0 ? sizeChartRows.map((row: any) => {
                                            const isSelected = selectedSize?.toUpperCase() === row.size_code?.toUpperCase();
                                            const isAvailable = sizes.some(s => s.toUpperCase() === row.size_code?.toUpperCase());
                                            return (
                                                <tr
                                                    key={row.size_code}
                                                    onClick={() => isAvailable && handleSizeSelect(sizes.find(s => s.toUpperCase() === row.size_code.toUpperCase()) || row.size_code)}
                                                    className={cn(
                                                        "transition-colors text-xs sm:text-sm",
                                                        isSelected
                                                            ? "bg-black text-white cursor-pointer hover:bg-gray-900"
                                                            : isAvailable
                                                                ? "cursor-pointer hover:bg-gray-50"
                                                                : "opacity-30 cursor-not-allowed"
                                                    )}
                                                >
                                                    <td className="py-3.5 px-3 font-bold text-left whitespace-nowrap">
                                                        <span className={cn("flex items-center gap-2")}>
                                                            <span className={cn(
                                                                "w-4 h-4 rounded-full border-2 inline-block shrink-0",
                                                                isSelected ? "border-white bg-white" : "border-gray-300"
                                                            )} />
                                                            {row.size_name || row.size_code}
                                                        </span>
                                                    </td>
                                                    {sizeChartHeaders.map((header: string) => (
                                                        <td key={header} className="py-3.5 px-3">
                                                            {row.measurements[header] || '-'}
                                                        </td>
                                                    ))}
                                                </tr>
                                            );
                                        }) : (
                                            <tr>
                                                <td colSpan={sizeChartHeaders.length + 1} className="py-8 text-center text-gray-400 italic">No measurement data available.</td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <p className="text-center text-xs text-gray-400 mt-3">* Measurements table in Inches</p>

                            {/* Color Selection inside drawer */}
                            <div className="mt-10 border-t border-gray-100 pt-6">
                                <p className="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-4">Select Color</p>
                                <div className="flex flex-wrap gap-4">
                                    {colors.map((color: any) => (
                                        <div key={color.value} className="relative group">
                                            <button
                                                type="button"
                                                aria-label={`Select ${product.name} in ${color.value}`}
                                                aria-pressed={selectedColor === color.value}
                                                onClick={() => handleColorSelect(color.value)}
                                                className={cn(
                                                    "w-10 h-10 rounded-full border-2 transition-all p-0.5",
                                                    selectedColor === color.value ? "border-black scale-110 shadow-md" : "border-transparent hover:border-gray-200"
                                                )}
                                            >
                                                <div
                                                    className="w-full h-full rounded-full shadow-inner border border-gray-100"
                                                    style={{ backgroundColor: color.meta || '#ccc' }}
                                                />
                                            </button>
                                            <div className={cn(
                                                "absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2 py-1 bg-black text-white text-[10px] font-black uppercase tracking-widest rounded transition-opacity pointer-events-none whitespace-nowrap z-20",
                                                selectedColor === color.value ? "opacity-100" : "opacity-0 group-hover:opacity-100"
                                            )}>
                                                {color.value}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    ) : (
                        <div className="p-6 space-y-6 text-sm text-gray-600 leading-relaxed">
                            <div>
                                <h4 className="font-bold text-gray-900 mb-2">How to measure yourself</h4>
                                <p>Use a soft measuring tape and take measurements over light clothing for the most accurate fit.</p>
                            </div>
                            <div className="space-y-4">
                                {[
                                    { label: 'Bust', desc: 'Measure around the fullest part of your chest, keeping the tape horizontal.' },
                                    { label: 'Waist', desc: 'Measure around your natural waistline, the narrowest part of your torso.' },
                                    { label: 'Hips', desc: 'Measure around the fullest part of your hips, about 8 inches below your waist.' },
                                    { label: 'Length', desc: 'Measure from the highest point of your shoulder down to where you want the garment to end.' },
                                    { label: 'Shoulder', desc: 'Measure from the edge of one shoulder to the edge of the other, across the back.' },
                                ].map(item => (
                                    <div key={item.label} className="flex gap-3">
                                        <span className="font-bold text-gray-900 w-16 shrink-0">{item.label}</span>
                                        <span>{item.desc}</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                {/* Sticky Footer Actions */}
                <div className="shrink-0 p-4 border-t border-gray-100 grid grid-cols-2 gap-3">
                    <button
                        onClick={() => { addToCart(); setShowSizeChart(false); }}
                        className="flex items-center justify-center gap-2 bg-black text-white py-4 rounded-xl font-bold uppercase tracking-widest text-sm hover:bg-gray-900 transition-colors active:scale-[0.98]"
                    >
                        <ShoppingBag className="w-4 h-4" />
                        Add to Bag
                    </button>
                    <button className="flex items-center justify-center gap-2 bg-white border-2 border-gray-200 text-gray-800 py-4 rounded-xl font-bold uppercase tracking-widest text-sm hover:border-gray-400 transition-colors active:scale-[0.98]">
                        <Heart className="w-4 h-4" />
                        Wishlist
                    </button>
                </div>
            </div>
            {/* ──────────────────────────────────────────────────────────── */}
            {zoomIndex !== null && (
                <Suspense fallback={null}>
                    <ProductImageLightbox
                        images={displayedImages}
                        initialIndex={zoomIndex}
                        onClose={() => setZoomIndex(null)}
                        getImageAlt={getImageAlt}
                    />
                </Suspense>
            )}

            {isPriceHistoryOpen && (
                <Suspense fallback={null}>
                    <PriceHistoryModal
                        isOpen={isPriceHistoryOpen}
                        onClose={() => setIsPriceHistoryOpen(false)}
                        skuId={currentVariant?.id || product.variants?.[0]?.id}
                        skuName={product.name}
                    />
                </Suspense>
            )}
            
            <ReviewFormModal
                isOpen={showReviewModal}
                onClose={() => setShowReviewModal(false)}
                product={product}
            />

            {/* Review Image Lightbox Modal */}
            {selectedReviewImage && (
                <div className="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-4 backdrop-blur-sm" onClick={() => setSelectedReviewImage(null)}>
                    <button 
                        className="absolute top-4 right-4 md:top-8 md:right-8 text-white/70 hover:text-white p-2 rounded-full bg-white/10 hover:bg-white/20 transition-colors"
                        onClick={(e) => { e.stopPropagation(); setSelectedReviewImage(null); }}
                    >
                        <X className="w-8 h-8" />
                    </button>
                    <div 
                        className="relative max-w-5xl w-full max-h-[90vh] flex items-center justify-center"
                        onClick={(e) => e.stopPropagation()}
                    >
                        {selectedReviewImage.toLowerCase().endsWith('.heic') || selectedReviewImage.toLowerCase().endsWith('.heif') ? (
                            <div className="w-full max-w-md aspect-square bg-white rounded-2xl flex flex-col items-center justify-center text-gray-400 p-8 shadow-2xl">
                                <svg className="w-24 h-24 mb-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <h3 className="text-2xl font-black text-gray-900 mb-2">HEIC Image</h3>
                                <p className="text-center text-gray-500 mb-6">Your browser cannot preview Apple HEIC images natively.</p>
                                <a href={selectedReviewImage} target="_blank" className="px-6 py-3 bg-black text-white font-bold rounded-xl hover:bg-gray-800 transition-colors">
                                    Download to View
                                </a>
                            </div>
                        ) : (
                            <img 
                                src={selectedReviewImage} 
                                className="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl" 
                                alt="Review photo"
                                onError={(e) => {
                                    e.currentTarget.onerror = null;
                                    e.currentTarget.parentElement!.innerHTML = '<div class="w-full max-w-md aspect-square bg-white rounded-2xl flex flex-col items-center justify-center text-gray-400 p-8 shadow-2xl"><h3 class="text-xl font-bold text-gray-900">Image not available</h3></div>';
                                }}
                            />
                        )}
                    </div>
                </div>
            )}
        </>
    );
}

function ReviewFormModal({ isOpen, onClose, product }: { isOpen: boolean, onClose: () => void, product: any }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        rating: 5,
        comment: '',
        images: [] as File[],
    });

    const [previewUrls, setPreviewUrls] = useState<string[]>([]);
    const { flash } = usePage<any>().props;

    useEffect(() => {
        if (!isOpen) {
            reset();
            setPreviewUrls([]);
        }
    }, [isOpen]);

    useEffect(() => {
        if (isOpen && flash?.success) {
            onClose();
        }
    }, [flash, isOpen]);

    const handleImageChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        if (e.target.files) {
            const files = Array.from(e.target.files);
            setData('images', [...data.images, ...files]);
            
            const newPreviews = files.map(file => URL.createObjectURL(file));
            setPreviewUrls([...previewUrls, ...newPreviews]);
        }
    };

    const removeImage = (index: number) => {
        const newImages = [...data.images];
        newImages.splice(index, 1);
        setData('images', newImages);

        const newPreviews = [...previewUrls];
        URL.revokeObjectURL(newPreviews[index]);
        newPreviews.splice(index, 1);
        setPreviewUrls(newPreviews);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/products/${product.id}/reviews`, {
            preserveScroll: true,
            onSuccess: () => {
                // Flash success will trigger close
            }
        });
    };

    if (!isOpen) return null;

    return (
        <div className="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div className="absolute inset-0 bg-black/60 backdrop-blur-sm" onClick={onClose} />
            <div className="bg-white rounded-2xl w-full max-w-lg relative z-10 overflow-hidden flex flex-col max-h-[90vh]">
                <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 className="text-xl font-bold text-gray-900 font-heading">Write a Review</h2>
                    <button onClick={onClose} className="p-2 hover:bg-gray-100 rounded-full transition-colors"><X className="w-5 h-5" /></button>
                </div>
                
                <div className="p-6 overflow-y-auto">
                    {flash?.error && (
                        <div className="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-sm font-medium border border-red-100">
                            {flash.error}
                        </div>
                    )}
                    
                    <form onSubmit={submit} className="space-y-6">
                        <div>
                            <label className="block text-sm font-bold text-gray-900 uppercase tracking-widest mb-3">Rating</label>
                            <div className="flex gap-2">
                                {[1, 2, 3, 4, 5].map(num => (
                                    <button
                                        type="button"
                                        key={num}
                                        onClick={() => setData('rating', num)}
                                        className="focus:outline-none transition-transform hover:scale-110"
                                    >
                                        <Star className={`w-8 h-8 ${data.rating >= num ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300'}`} />
                                    </button>
                                ))}
                            </div>
                            {errors.rating && <p className="text-red-500 text-xs mt-1">{errors.rating}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-gray-900 uppercase tracking-widest mb-2">Review (Optional)</label>
                            <textarea
                                value={data.comment}
                                onChange={e => setData('comment', e.target.value)}
                                rows={4}
                                className="w-full border border-gray-300 rounded-xl focus:ring-black focus:border-black text-sm p-4 bg-gray-50"
                                placeholder="What did you like or dislike?"
                            />
                            {errors.comment && <p className="text-red-500 text-xs mt-1">{errors.comment}</p>}
                        </div>

                        <div>
                            <label className="block text-sm font-bold text-gray-900 uppercase tracking-widest mb-2">Add Photos (Optional)</label>
                            
                            <div className="flex flex-wrap gap-3">
                                {previewUrls.map((url, i) => (
                                    <div key={i} className="relative w-20 h-20 group">
                                        <img src={url} className="w-full h-full object-cover rounded-xl border border-gray-200" />
                                        <button 
                                            type="button" 
                                            onClick={() => removeImage(i)}
                                            className="absolute -top-2 -right-2 bg-red-500 text-white rounded-full p-1 transition-opacity"
                                        >
                                            <X className="w-3 h-3" />
                                        </button>
                                    </div>
                                ))}
                                
                                {previewUrls.length < 5 && (
                                    <label className="w-20 h-20 border-2 border-dashed border-gray-300 rounded-xl flex flex-col items-center justify-center cursor-pointer hover:bg-gray-50 hover:border-black transition-colors text-gray-500 hover:text-black">
                                        <Camera className="w-6 h-6 mb-1" />
                                        <span className="text-[10px] font-bold">UPLOAD</span>
                                        <input 
                                            type="file" 
                                            multiple 
                                            accept="image/*" 
                                            className="hidden" 
                                            onChange={handleImageChange}
                                        />
                                    </label>
                                )}
                            </div>
                            {errors['images'] && <p className="text-red-500 text-xs mt-1">{errors['images']}</p>}
                        </div>

                        <div className="pt-4 border-t border-gray-100">
                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full bg-black text-white font-bold uppercase tracking-widest text-sm py-4 rounded-xl hover:bg-gray-900 transition-colors disabled:opacity-50"
                            >
                                {processing ? 'Submitting...' : 'Submit Review'}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    );
}
