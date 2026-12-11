import React, { useEffect, useState, useRef } from 'react';
import { Link } from '@inertiajs/react';
import { ProductCard } from '@/components/product/ProductCard';

export default function TopSellers({
    data,
    isFluid,
    settings,
}: {
    data: any;
    isFluid?: boolean;
    settings?: any;
}) {
    const [products, setProducts] = useState<any[]>([]);
    const [loading, setLoading] = useState(true);
    const scrollContainerRef = useRef<HTMLDivElement>(null);

    const limit = Number(data?.limit) || 8;
    const layoutStyle = data?.layout_style || 'carousel';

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
        const fetchTopSellers = async () => {
            try {
                let url = `/api/products?sort=top_sellers&limit=${limit}`;
                if (data?.category) {
                    url += `&category=${encodeURIComponent(data.category)}`;
                }
                const res = await fetch(url, { cache: 'no-store' });
                const json = await res.json();
                if (isMounted) {
                    const list = Array.isArray(json) ? json : json?.data || [];
                    setProducts(list.slice(0, limit));
                    setLoading(false);
                }
            } catch (err) {
                console.error('Failed to fetch top sellers:', err);
                if (isMounted) setLoading(false);
            }
        };

        fetchTopSellers();
        return () => {
            isMounted = false;
        };
    }, [limit, data?.category]);

    if (loading) {
        return (
            <section className={`py-8 px-4 md:px-8 ${isFluid ? 'w-full' : 'max-w-7xl mx-auto'}`}>
                <div className="h-9 w-56 bg-gray-100 animate-pulse rounded-lg mb-8" />
                <div className="grid grid-cols-2 md:grid-cols-4 gap-6">
                    {[1, 2, 3, 4].map((n) => (
                        <div key={n} className="h-80 bg-gray-100 animate-pulse rounded-2xl" />
                    ))}
                </div>
            </section>
        );
    }

    if (products.length === 0) return null;

    return (
        <section className={`py-6 px-4 md:px-8 ${isFluid ? 'w-full' : 'max-w-7xl mx-auto'}`}>
            {/* Section Header */}
            <div className="flex items-end justify-between mb-8 md:mb-10">
                <div className="space-y-1.5">
                    <h2
                        className="text-2xl md:text-4xl font-bold tracking-tight text-gray-900"
                        style={settings?.text_color ? { color: settings.text_color } : undefined}
                    >
                        {data?.title || 'Top Sellers'}
                    </h2>
                    {data?.subtitle && (
                        <p className="text-sm text-gray-500 max-w-xl">{data.subtitle}</p>
                    )}
                </div>

                <Link
                    href="/shop?sort=best_seller"
                    className="text-xs font-bold uppercase tracking-widest text-gray-900 hover:opacity-70 transition-opacity pb-1 border-b border-gray-900"
                >
                    View All
                </Link>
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
                <div className="relative group/top-sellers">
                    <button
                        type="button"
                        onClick={() => scroll('left')}
                        className={`hidden md:flex absolute -left-4 top-[38%] -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white border border-gray-200 shadow-lg items-center justify-center opacity-0 group-hover/top-sellers:opacity-100 transition-all hover:scale-105 text-gray-900 ${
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
                        className={`hidden md:flex absolute -right-4 top-[38%] -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white border border-gray-200 shadow-lg items-center justify-center opacity-0 group-hover/top-sellers:opacity-100 transition-all hover:scale-105 text-gray-900 ${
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
