<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductListResource;
use App\Models\Product;
use App\Models\SearchQuery;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->input('q', '');
        $requestedProvider = $request->input('provider', 'auto'); // 'auto', 'regular', 'algolia'

        $isAlgoliaEnabled = \App\Models\ThemeSetting::where('group', 'integration.algolia')->where('key', 'enabled')->value('value') === '1';

        $useAlgolia = false;
        if ($requestedProvider === 'algolia') {
            $useAlgolia = $isAlgoliaEnabled;
        } elseif ($requestedProvider === 'regular' || $requestedProvider === 'database') {
            $useAlgolia = false;
        } else {
            // Auto: use Algolia if configured, else database
            $useAlgolia = $isAlgoliaEnabled && config('scout.driver') === 'algolia';
        }

        $activeProvider = 'database';

        if ($useAlgolia) {
            try {
                $products = Product::search($query)
                    ->query(function ($builder) {
                        $builder->with(['images', 'skus.color'])->where('is_active', true);
                    })
                    ->paginate(16);
                $activeProvider = 'algolia';
            } catch (\Exception $e) {
                $useAlgolia = false;
            }
        }

        if (!$useAlgolia) {
            $queryBuilder = Product::where('is_active', true)
                ->where(function ($q) use ($query) {
                    if (!empty($query)) {
                        $q->where('name', 'like', "%{$query}%")
                            ->orWhere('short_description', 'like', "%{$query}%")
                            ->orWhere('brand_name', 'like', "%{$query}%")
                            ->orWhere('tags', 'like', "%{$query}%")
                            ->orWhere('seo_title', 'like', "%{$query}%")
                            ->orWhere('seo_description', 'like', "%{$query}%")
                            ->orWhere('seo_keywords', 'like', "%{$query}%")
                            ->orWhere('use_case', 'like', "%{$query}%")
                            ->orWhereHas('categories', function ($cq) use ($query) {
                                $cq->where('name', 'like', "%{$query}%");
                            })
                            ->orWhereHas('collections', function ($cq) use ($query) {
                                $cq->where('name', 'like', "%{$query}%");
                            })
                            ->orWhereHas('skus', function ($sq) use ($query) {
                                $sq->where('code', 'like', "%{$query}%");
                            });
                    }
                });

            $products = $queryBuilder->with(['images', 'skus.color'])->paginate(16);
            $activeProvider = 'database';
        }

        // Record the search if there's a valid query string (skip bots & AI crawlers)
        $ua = strtolower((string) $request->userAgent());
        $isBot = empty($ua) || preg_match('/bot|crawl|spider|slurp|gptbot|claudebot|ccbot|anthropic|perplexity|bytespider|scrapy|curl|wget|python-requests|headlesschrome/', $ua);

        if (! $isBot && ! empty(trim($query))) {
            $normalized = $this->normalizeQuery($query);
            if (empty($normalized)) {
                $normalized = strtolower(trim($query));
            }

            $existing = SearchQuery::where('normalized_query', $normalized)->first();

            if ($existing) {
                $existing->increment('count');
                $existing->update([
                    'results_count' => $products->total(),
                    'updated_at' => now(),
                ]);
            } else {
                SearchQuery::create([
                    'query' => strip_tags(trim($query)),
                    'normalized_query' => $normalized,
                    'results_count' => $products->total(),
                    'count' => 1,
                ]);
            }
        }

        return ProductListResource::collection($products)->additional([
            'search_meta' => [
                'provider' => $activeProvider,
                'algolia_configured' => $isAlgoliaEnabled,
                'total_results' => $products->total(),
                'query' => $query,
            ],
        ]);
    }

    private function normalizeQuery($phrase)
    {
        $phrase = preg_replace("/[^a-zA-Z0-9\s]/", '', strtolower($phrase));
        $stopwords = ['which', 'is', 'a', 'an', 'the', 'in', 'on', 'of', 'and', 'or', 'for', 'to', 'with'];
        $words = explode(' ', $phrase);
        $words = array_diff($words, $stopwords);

        $normalized = [];
        foreach ($words as $word) {
            $word = trim($word);
            if (strlen($word) > 3) {
                $word = preg_replace('/(ed|ing|s|es)$/', '', $word);
            }
            if (! empty($word)) {
                $normalized[] = $word;
            }
        }
        sort($normalized);

        return implode(' ', $normalized);
    }

    public function suggestions(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (! empty($q)) {
            $suggestions = SearchQuery::where('query', 'like', "{$q}%")
                ->orWhere('normalized_query', 'like', "{$q}%")
                ->orderBy('count', 'desc')
                ->take(6)
                ->pluck('query')
                ->unique()
                ->values();
        } else {
            $suggestions = SearchQuery::orderBy('count', 'desc')
                ->take(6)
                ->pluck('query')
                ->unique()
                ->values();
        }

        return response()->json($suggestions);
    }
}
