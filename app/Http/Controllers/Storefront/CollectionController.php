<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CollectionFilterRequest;
use App\Models\Category;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CollectionController extends Controller
{
    /**
     * `/collections` lists everything. `/collections/{slug}`: a live or hidden category renders (hidden = "No products"),
     * an old slug 301s to the current one, and anything else (including a deleted category) is a real 404.
     */
    public function __invoke(CollectionFilterRequest $request, CatalogService $catalog, ?string $slug = null): View|RedirectResponse
    {
        $category = null;

        if ($slug !== null) {
            $category = Category::query()->where('slug', $slug)->first();

            if ($category === null) {
                // A renamed category: send the old address to the current one (301), keeping only whitelisted filters.
                $current = $catalog->resolveSlug($slug);
                abort_if($current === null, 404);

                $page = (int) $request->query('page');
                $query = $request->filters() + ($page >= 1 && $page <= 1000 ? ['page' => $page] : []);

                return redirect()->route('store.collection', ['slug' => $current->slug] + $query, 301);
            }
        }
        $filters = $request->filters();

        return view('storefront.collection', [
            'category' => $category,
            'title' => $category?->title ?? 'All Collections',
            'subtitle' => $category?->subtitle
                ?? "Women's Khaddar 3-Piece & Men's Wash & Wear suits with Cash On Delivery nationwide.",
            'products' => $catalog->products($category, $filters),
            'filters' => $filters,
            'chips' => $request->chips(),
            'clearUrl' => $request->clearUrl(),
            'pills' => $catalog->pillsFor($category),
            'trail' => $catalog->trail($category),
            'activeTab' => $catalog->activeTab($category),
        ]);
    }
}
