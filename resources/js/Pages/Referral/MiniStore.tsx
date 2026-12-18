import React, { useMemo, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { ArrowRight, ExternalLink, ShoppingBag, Sparkles } from 'lucide-react';
import { formatPrice } from '@/lib/utils';

interface MiniStoreProps {
    store: {
        referral_code: string;
        tracking_url: string;
        title: string;
        bio: string;
        avatar_url: string | null;
        banner_url: string | null;
        creator_name: string;
    };
    categories: {
        id: number;
        name: string;
        slug: string;
        image_url?: string | null;
    }[];
    products: {
        id: number;
        name: string;
        slug: string;
        brand?: string | null;
        price: number;
        price_formatted: string;
        mrp?: number;
        coupon_price?: number | null;
        discount_percentage?: number;
        image: string | null;
        hover_image?: string | null;
        category?: string;
        category_ids?: number[];
        categories?: string[];
        colors?: { name: string; hex: string }[];
        sizes?: string[];
    }[];
}

function MiniStore({ store, categories, products }: MiniStoreProps) {
    const { settings } = usePage().props as any;
    const buynowBg = settings?.pc_buynow_bg_color || '#000000';
    const buynowText = settings?.pc_buynow_text_color || '#ffffff';
    const [selectedCategory, setSelectedCategory] = useState<number | 'all'>('all');

    const filteredProducts = useMemo(() => {
        if (selectedCategory === 'all') return products;
        return products.filter((p) => {
            if (p.category_ids && p.category_ids.length > 0) {
                return p.category_ids.includes(selectedCategory);
            }
            const catObj = categories.find((c) => c.id === selectedCategory);
            if (!catObj) return false;
            return (p.category || '').toLowerCase() === catObj.name.toLowerCase();
        });
    }, [products, categories, selectedCategory]);

    return (
        <div className="min-h-screen bg-gray-50 text-gray-900">
            <Head title={store.title} />

            <div className="max-w-2xl mx-auto pb-16">
                {/* Banner + Profile Header */}
                <div className="bg-white sm:rounded-b-3xl border-b sm:border-x border-gray-200 shadow-sm overflow-hidden">
                    <div className="relative h-40 sm:h-52 bg-gradient-to-br from-indigo-100 via-purple-50 to-emerald-50">
                        {store.banner_url && (
                            <img
                                src={store.banner_url}
                                alt={`${store.title} banner`}
                                className="w-full h-full object-cover"
                            />
                        )}
                    </div>

                    <div className="px-6 pb-6 text-center -mt-12 relative z-10">
                        <div className="w-24 h-24 rounded-full border-4 border-white bg-gray-900 text-white mx-auto overflow-hidden shadow-md flex items-center justify-center text-2xl font-black">
                            {store.avatar_url ? (
                                <img
                                    src={store.avatar_url}
                                    alt={store.title}
                                    className="w-full h-full object-cover"
                                />
                            ) : (
                                (store.creator_name || 'V')[0].toUpperCase()
                            )}
                        </div>

                        <div className="mt-3 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-bold font-mono uppercase">
                            <Sparkles className="w-3 h-3 text-indigo-600" /> @{store.referral_code}
                        </div>

                        <h1 className="text-2xl font-black tracking-tight text-gray-900 mt-2">
                            {store.title}
                        </h1>

                        {store.bio && (
                            <p className="text-sm text-gray-600 mt-1.5 max-w-md mx-auto">
                                {store.bio}
                            </p>
                        )}
                    </div>
                </div>

                {/* Categories */}
                {categories.length > 0 && (
                    <div className="px-4 mt-6">
                        <div className="flex items-center justify-between mb-2.5">
                            <h2 className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                Curated Categories
                            </h2>
                        </div>
                        <div className="flex items-center gap-2 overflow-x-auto pb-2">
                            <button
                                type="button"
                                onClick={() => setSelectedCategory('all')}
                                className={`px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap transition border ${
                                    selectedCategory === 'all'
                                        ? 'bg-gray-900 text-white border-gray-900'
                                        : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100'
                                }`}
                            >
                                All Picks ({products.length})
                            </button>
                            {categories.map((cat) => (
                                <button
                                    key={cat.id}
                                    type="button"
                                    onClick={() => setSelectedCategory(cat.id)}
                                    className={`px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap transition border ${
                                        selectedCategory === cat.id
                                            ? 'bg-gray-900 text-white border-gray-900'
                                            : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-100'
                                    }`}
                                >
                                    {cat.name}
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {/* Featured Products */}
                <div className="px-4 mt-6">
                    <h2 className="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">
                        Featured Products
                    </h2>

                    {filteredProducts.length === 0 ? (
                        <div className="bg-white border border-gray-200 rounded-2xl p-8 text-center">
                            <ShoppingBag className="w-8 h-8 text-gray-300 mx-auto mb-2" />
                            <p className="text-sm text-gray-500">No products selected in this category yet.</p>
                        </div>
                    ) : (
                        <div className="grid grid-cols-2 gap-3.5">
                            {filteredProducts.map((product) => (
                                <a
                                    key={product.id}
                                    href={`/r/${store.referral_code}?to=${encodeURIComponent('/product/' + product.slug)}`}
                                    className="group bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition flex flex-col"
                                >
                                    <div className="aspect-[4/5] bg-gray-100 overflow-hidden relative">
                                        {product.image ? (
                                            <img
                                                src={product.image}
                                                alt={product.name}
                                                className={`w-full h-full object-cover transition-all duration-300 ${product.hover_image ? 'group-hover:opacity-0' : 'group-hover:scale-105'}`}
                                            />
                                        ) : (
                                            <div className="w-full h-full flex items-center justify-center text-gray-300">
                                                <ShoppingBag className="w-8 h-8" />
                                            </div>
                                        )}
                                        {product.hover_image && (
                                            <img
                                                src={product.hover_image}
                                                alt={`${product.name} alternate`}
                                                className="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                                            />
                                        )}
                                        {product.discount_percentage && product.discount_percentage > 0 ? (
                                            <span className="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-emerald-600 text-white text-[10px] font-bold">
                                                {product.discount_percentage}% OFF
                                            </span>
                                        ) : null}
                                    </div>
                                    <div className="p-3.5 flex-1 flex flex-col justify-between gap-2">
                                        <div className="space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-[10px] font-bold uppercase tracking-wider text-gray-400 truncate">
                                                    {product.brand || product.category || 'Vyora'}
                                                </span>
                                                {product.colors && product.colors.length > 0 && (
                                                    <div className="flex items-center -space-x-1 shrink-0" title={product.colors.map((c) => c.name).join(', ')}>
                                                        {product.colors.slice(0, 5).map((color, idx) => (
                                                            <span
                                                                key={idx}
                                                                style={{ backgroundColor: color.hex }}
                                                                title={color.name}
                                                                className="w-3.5 h-3.5 rounded-full border border-white ring-1 ring-gray-200 inline-block"
                                                            />
                                                        ))}
                                                        {product.colors.length > 5 && (
                                                            <span className="pl-1.5 text-[10px] font-bold text-gray-400">
                                                                +{product.colors.length - 5}
                                                            </span>
                                                        )}
                                                    </div>
                                                )}
                                            </div>

                                            <p className="text-xs sm:text-sm font-bold text-gray-900 line-clamp-2 leading-snug">
                                                {product.name}
                                            </p>

                                            {product.sizes && product.sizes.length > 0 && (
                                                <div className="flex flex-wrap items-center gap-1 pt-0.5">
                                                    {product.sizes.slice(0, 5).map((size, idx) => (
                                                        <span
                                                            key={idx}
                                                            className="px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 text-[10px] font-semibold uppercase"
                                                        >
                                                            {size}
                                                        </span>
                                                    ))}
                                                    {product.sizes.length > 5 && (
                                                        <span className="text-[10px] font-semibold text-gray-400">
                                                            +{product.sizes.length - 5}
                                                        </span>
                                                    )}
                                                </div>
                                            )}
                                        </div>

                                        <div className="pt-2 border-t border-gray-100 space-y-2.5">
                                            <div className="flex items-baseline gap-1.5">
                                                <span className="text-sm sm:text-base font-black text-gray-900">
                                                    {product.price_formatted}
                                                </span>
                                                {product.mrp && product.mrp > product.price ? (
                                                    <span className="text-[11px] text-gray-400 line-through">
                                                        {formatPrice(product.mrp)}
                                                    </span>
                                                ) : null}
                                            </div>
                                            <div
                                                style={{ backgroundColor: buynowBg, color: buynowText }}
                                                className="w-full py-2.5 px-3 rounded-xl text-xs font-extrabold uppercase tracking-wider flex items-center justify-center gap-1.5 shadow-sm group-hover:opacity-90 transition-opacity text-center"
                                            >
                                                <span>
                                                    {product.coupon_price && product.coupon_price < product.price
                                                        ? `Buy Now @ ${formatPrice(product.coupon_price)}`
                                                        : 'Buy Now'}
                                                </span>
                                                <ArrowRight className="w-3.5 h-3.5 shrink-0" />
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            ))}
                        </div>
                    )}
                </div>

                {/* Visit Main Website CTA */}
                <div className="px-4 mt-8">
                    <a
                        href={store.tracking_url}
                        className="w-full flex items-center justify-center gap-2 px-6 py-4 bg-gray-900 text-white rounded-2xl text-sm font-bold uppercase tracking-wider hover:bg-black transition shadow-md"
                    >
                        <span>Visit Main Store</span>
                        <ExternalLink className="w-4 h-4" />
                    </a>
                </div>
            </div>
        </div>
    );
}

MiniStore.layout = (page: React.ReactNode) => page;

export default MiniStore;
