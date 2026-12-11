import React, { lazy, Suspense } from 'react';
import { usePage, Head } from '@inertiajs/react';
import ProductDetailClient from "../../Components/product/ProductDetailClient";

const ProductCard = lazy(() => import("../../Components/product/ProductCard").then(m => ({ default: m.ProductCard })));
const FaqAccordion = lazy(() => import('@/Components/sections/FaqAccordion').then(m => ({ default: m.FaqAccordion })));

export default function ProductPage({
    product,
    initialColor = null,
    relatedProducts = [],
    relatedTitle = 'You May Also Like',
    coupons = [],
}: {
    product: any;
    initialColor?: string | null;
    relatedProducts?: any[];
    relatedTitle?: string;
    coupons?: any[];
}) {
    const { settings } = usePage<any>().props;
    const policies = settings?.policies || {};

    if (!product) {
        return (
            <div className="flex min-h-screen flex-col items-center justify-center p-24 text-center">
                <h1 className="text-3xl font-bold mb-4">Product Not Found</h1>
            </div>
        );
    }

    const getFaqSchema = () => {
        if (!product.faqs || product.faqs.length === 0) return null;
        return {
            "@context": "https://schema.org",
            "@type": "FAQPage",
            "mainEntity": product.faqs.map((faq: any) => ({
                "@type": "Question",
                "name": faq.question,
                "acceptedAnswer": {
                    "@type": "Answer",
                    "text": faq.answer
                }
            }))
        };
    };

    return (
        <div className="w-full pb-12">
            <Head>
                <title>{product.seo?.title || product.name}</title>
                <meta head-key="description" name="description" content={product.seo?.description || product.short_description?.replace(/<[^>]*>?/gm, '') || product.name} />
                {product.seo?.keywords && <meta head-key="keywords" name="keywords" content={product.seo.keywords} />}
                {product.faqs && product.faqs.length > 0 && (
                    <script type="application/ld+json" head-key="faqld">
                        {JSON.stringify(getFaqSchema())}
                    </script>
                )}
            </Head>
            <ProductDetailClient product={product} policies={policies} coupons={coupons} initialColor={initialColor} />

            {relatedProducts && relatedProducts.length > 0 && (
                <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 border-t border-gray-100">
                    <h2 className="text-lg sm:text-xl font-bold text-gray-900 mb-5">{relatedTitle}</h2>
                    <Suspense fallback={null}>
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-6">
                            {relatedProducts.map((rel: any) => (
                                <ProductCard key={rel.id} product={rel} />
                            ))}
                        </div>
                    </Suspense>
                </section>
            )}

            <Suspense fallback={null}>
                <FaqAccordion faqs={product.faqs} />
            </Suspense>
        </div>
    );
}
