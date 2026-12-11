<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductSeoService
{
    /**
     * Return unique colour names for which at least one SKU has stock > 0.
     */
    public function getAvailableColors(Product $product): array
    {
        return $product->skus
            ->filter(fn ($sku) => (int) $sku->stock > 0 && $sku->color !== null)
            ->map(fn ($sku) => trim((string) $sku->color->name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Format a list of colour names into natural English prose:
     * e.g. "Black, White, Grey and Light Pink".
     */
    public function formatColorList(array $colors): string
    {
        $colors = array_values(array_filter($colors));
        $count = count($colors);

        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $colors[0];
        }
        if ($count === 2) {
            return $colors[0] . ' and ' . $colors[1];
        }

        $last = array_pop($colors);

        return implode(', ', $colors) . ' and ' . $last;
    }

    /**
     * Resolve an optional ?color= query parameter (slug or name) to an actual
     * colour name present on the product's SKUs.
     */
    public function resolveSelectedColor(Product $product, ?string $colorParam): ?string
    {
        if ($colorParam === null || trim($colorParam) === '') {
            return null;
        }

        $needle = Str::slug(trim($colorParam));
        $rawNeedle = mb_strtolower(trim($colorParam));

        foreach ($product->skus as $sku) {
            if (! $sku->color) {
                continue;
            }
            $name = trim((string) $sku->color->name);
            if ($name !== '' && (Str::slug($name) === $needle || mb_strtolower($name) === $rawNeedle)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Build Schema.org JSON-LD: ProductGroup with hasVariant for multi-variant
     * products, or Product for single/non-variant products.
     */
    public function buildStructuredData(
        Product $product,
        array $productData,
        string $canonicalUrl,
        string $fallbackImage
    ): array {
        $productName = $productData['name'] ?? $product->name;
        $brandName = $productData['brand'] ?? ($product->brand_name ?: 'Dope Style');
        $description = ! empty($product->seo_description)
            ? $product->seo_description
            : (! empty($productData['short_description'])
                ? strip_tags($productData['short_description'])
                : $productName);

        $primaryImage = ! empty($productData['images'][0]['url'])
            ? $productData['images'][0]['url']
            : (! empty($productData['image']) ? $productData['image'] : $fallbackImage);

        $skus = $product->skus;
        $hasColors = $skus->contains(fn ($sku) => $sku->color !== null);
        $hasSizes = $skus->contains(fn ($sku) => $sku->size !== null);
        $isVariantGroup = $skus->count() > 1 || ($skus->count() === 1 && ($hasColors || $hasSizes));

        if (! $isVariantGroup) {
            $firstSku = $skus->first();
            $schema = [
                '@context' => 'https://schema.org/',
                '@type' => 'Product',
                'name' => $productName,
                'image' => $primaryImage,
                'description' => $description,
                'brand' => [
                    '@type' => 'Brand',
                    'name' => $brandName,
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $canonicalUrl,
                    'priceCurrency' => 'INR',
                    'price' => $firstSku ? (float) $firstSku->price : ($productData['price'] ?? 0),
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability' => ($firstSku && (int) $firstSku->stock > 0)
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ],
            ];

            if ($firstSku && ! empty($firstSku->code)) {
                $schema['sku'] = $firstSku->code;
            }

            return $this->appendReviewsToSchema($schema, $productData);
        }

        $variesBy = [];
        if ($hasColors) {
            $variesBy[] = 'https://schema.org/color';
        }
        if ($hasSizes) {
            $variesBy[] = 'https://schema.org/size';
        }

        $variants = $skus->map(function ($sku) use ($product, $productName, $primaryImage, $canonicalUrl) {
            $colorName = $sku->color?->name;
            $sizeName = $sku->size?->name;

            $variantNameParts = [$productName];
            if ($colorName) {
                $variantNameParts[] = $colorName;
            }
            if ($sizeName) {
                $variantNameParts[] = $sizeName;
            }

            $variantImage = $this->resolveVariantImage($product, $sku->color_id, $primaryImage);

            $variant = [
                '@type' => 'Product',
                'name' => implode(' - ', $variantNameParts),
                'image' => $variantImage,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $canonicalUrl,
                    'priceCurrency' => 'INR',
                    'price' => (float) $sku->price,
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability' => ((int) $sku->stock > 0)
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ],
            ];

            if (! empty($sku->code)) {
                $variant['sku'] = $sku->code;
            }
            if ($colorName) {
                $variant['color'] = $colorName;
            }
            if ($sizeName) {
                $variant['size'] = $sizeName;
            }

            return $variant;
        })->values()->all();

        $schema = [
            '@context' => 'https://schema.org/',
            '@type' => 'ProductGroup',
            'name' => $productName,
            'productGroupID' => (string) $product->id,
            'url' => $canonicalUrl,
            'image' => $primaryImage,
            'description' => $description,
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName,
            ],
            'hasVariant' => $variants,
        ];

        if (! empty($variesBy)) {
            $schema['variesBy'] = $variesBy;
        }

        return $this->appendReviewsToSchema($schema, $productData);
    }

    private function resolveVariantImage(Product $product, $colorId, string $fallbackImage): string
    {
        if ($colorId) {
            $colorImage = $product->images->first(
                fn ($img) => $img->color_id == $colorId
                    && ($img->media_type ?? 'image') !== 'video'
                    && ! empty($img->url)
            );
            if ($colorImage) {
                return $colorImage->url;
            }
        }

        return $fallbackImage;
    }

    private function appendReviewsToSchema(array $schema, array $productData): array
    {
        if (! empty($productData['reviews_summary']) && ($productData['reviews_summary']['total_reviews'] ?? 0) > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $productData['reviews_summary']['average_rating'],
                'reviewCount' => $productData['reviews_summary']['total_reviews'],
            ];

            if (! empty($productData['reviews'])) {
                $schema['review'] = collect($productData['reviews'])->map(function ($r) {
                    return [
                        '@type' => 'Review',
                        'reviewRating' => [
                            '@type' => 'Rating',
                            'ratingValue' => $r['rating'],
                            'bestRating' => '5',
                        ],
                        'author' => [
                            '@type' => 'Person',
                            'name' => $r['user']['name'] ?? 'Customer',
                        ],
                        'reviewBody' => $r['comment'] ?? '',
                    ];
                })->values()->all();
            }
        }

        return $schema;
    }
}
