<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SearchRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

/** Live search overlay backend: active products only, JSON, parameterized + wildcard-escaped. */
class SearchController extends Controller
{
    public function __invoke(SearchRequest $request): JsonResponse
    {
        $term = $request->term();

        if (mb_strlen($term) < SearchRequest::MIN) {
            return response()->json(['results' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $results = Product::query()->active()
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('sku', 'like', $like))
            ->with('images')
            ->orderBy('sort_order')->orderBy('id')
            ->limit(SearchRequest::LIMIT)
            ->get()
            ->map(fn (Product $p) => [
                'title' => $p->title,
                'url' => route('store.product', $p->slug),
                'image' => $p->primary_image_url,
                'price' => number_format($p->price),
                'currency' => config('storefront.shipping.currency'),
            ]);

        return response()->json(['results' => $results]);
    }
}
