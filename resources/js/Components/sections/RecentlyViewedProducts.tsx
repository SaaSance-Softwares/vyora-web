import React, { useEffect, useState, useRef } from 'react';
import { ProductCard } from '@/components/product/ProductCard';
import { useUserActivityStore } from '@/store/userActivity';
import { useCartStore } from '@/store/cart';
import { useAuthStore } from '@/store/auth';
import api from '@/lib/api';

export default function RecentlyViewedProducts({
    data,
    isFluid,
    settings,
}: {
    data: any;
    isFluid?: boolean;
    settings?: any;
}) {
    const [products, setProducts] = useState<any[]>([]);
    const [isFallback, setIsFallback] = useState(false);
    const [isHidden, setIsHidden] = useState(false);
    const [serverCartIds, setServerCartIds] = useState<number[]>([]);
    const [loading, setLoading] = useState(true);
    const scrollContainerRef = useRef<HTMLDivElement>(null);

    const { visitorToken, viewedProductIds, cartProductIds } = useUserActivityStore();
    const cartItems = useCartStore((s) => s.items);
    const user = useAuthStore((s) => s.user);

    const limit = Number(data?.limit) || 8;
    const sourceMode = data?.source_mode || 'both'; // 'both' | 'cart_only' | 'viewed_only'
    const fallbackMode = data?.fallback_mode || 'top_viewed'; // 'top_viewed' | 'hide'
    const layoutStyle = data?.layout_style || 'carousel';

    // Combine active cart store product IDs with tracked cartProductIds
    const activeCartProductIds = Array.from(
        new Set([
            ...cartItems.map((i) => i.productId).filter(Boolean),
            ...cartProductIds,
        ])
    );

    const scroll = (direction: 'left' | 'right') => {
        if (scrollContainerRef.current) {
            const scrollAmount = window.innerWidth < 768 ? window.innerWidth * 0.75 : 320;
            scrollContainerRef.current.scrollBy({
                left: direction === 'left' ? -scrollAmount : scrollAmount,
                behavior: 'smooth',
            });
        }
    };

    useEffect(() => {
        let isMounted = true;
        const fetchRecommendations = async () => {
            try {
                const res = await api.get('/api/user-activity/recommendations', {
                    params: {
                        visitor_token: visitorToken,
                        cart_ids: activeCartProductIds.join(','),
                        viewed_ids: viewedProductIds.join(','),
                        source_mode: sourceMode,
                        fallback_mode: fallbackMode,
                        limit,
                    },
                });

                if (!isMounted) return;

                const payload = res.data;
                const list = Array.isArray(payload) ? payload : payload?.data || [];
                const meta = payload?.meta || {};

                if (meta.hidden) {
                    setIsHidden(true);
                    setProducts([]);
                } else {
                    setIsHidden(false);
                    setIsFallback(Boolean(meta.is_fallback));
                    setServerCartIds(meta.cart_product_ids || []);
                    setProducts(list.slice(0, limit));
                }
                setLoading(false);
            } catch (err) {
                console.error('Failed to fetch recently viewed recommendations:', err);
                if (isMounted) setLoading(false);
            }
        };

        fetchRecommendations();
        return () => {
            isMounted = false;
        };
    }, [
        visitorToken,
        viewedProductIds.join(','),
        activeCartProductIds.join(','),
        user?.id,
        sourceMode,
        fallbackMode,
        limit,
    ]);

    if (loading) {
        return null;
    }

    if (isHidden || products.length === 0) {
        return null;
    }

    const allCartIds = new Set([...activeCartProductIds, ...serverCartIds]);
    const displayTitle = isFallback
        ? data?.fallback_title || data?.title || 'Trending & Most Viewed'
        : data?.title || 'Pick Up Where You Left Off';

    return (
        <section className={`py-6 px-4 md:px-8 ${isFluid ? 'w-full' : 'max-w-7xl mx-auto'}`}>
            {/* Section Header */}
            <div className="flex items-end justify-between mb-8 md:mb-10">
                <div className="space-y-1.5">
                    <h2
                        className="text-2xl md:text-4xl font-bold tracking-tight text-gray-900"
                        style={settings?.text_color ? { color: settings.text_color } : undefined}
                    >
                        {displayTitle}
                    </h2>
                    {data?.subtitle && (
                        <p className="text-sm text-gray-500 max-w-xl">{data.subtitle}</p>
                    )}
                </div>
            </div>

            {layoutStyle === 'grid' ? (
                <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                    {products.map((product) => (
                        <div key={product.id} className="relative">
                            <ProductCard product={product} />
                        </div>
                    ))}
                </div>
            ) : (
                <div className="relative group/recent-activity">
                    <button
                        type="button"
                        onClick={() => scroll('left')}
                        className={`hidden md:flex absolute -left-4 top-[38%] -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white border border-gray-200 shadow-lg items-center justify-center opacity-0 group-hover/recent-activity:opacity-100 transition-all hover:scale-105 text-gray-900 ${
                            products.length <= 4 ? '!hidden' : ''
                        }`}
                        aria-label="Scroll left"
                    >
                        <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.2} d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <div
                        ref={scrollContainerRef}
                        className="flex space-x-4 md:space-x-6 overflow-x-auto pb-4 snap-x snap-mandatory pt-1"
                        style={{ scrollbarWidth: 'none', msOverflowStyle: 'none' }}
                    >
                        {products.map((product) => (
                            <div
                                key={product.id}
                                className="w-[72vw] sm:w-[45vw] md:w-[calc(25%-18px)] shrink-0 snap-start relative"
                            >
                                <ProductCard product={product} />
                            </div>
                        ))}
                    </div>

                    <button
                        type="button"
                        onClick={() => scroll('right')}
                        className={`hidden md:flex absolute -right-4 top-[38%] -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white border border-gray-200 shadow-lg items-center justify-center opacity-0 group-hover/recent-activity:opacity-100 transition-all hover:scale-105 text-gray-900 ${
                            products.length <= 4 ? '!hidden' : ''
                        }`}
                        aria-label="Scroll right"
                    >
                        <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.2} d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            )}
        </section>
    );
}
