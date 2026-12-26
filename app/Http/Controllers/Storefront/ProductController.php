<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** 404 for unknown or inactive products; a signed-in admin can preview an inactive one. */
    public function __invoke(Request $request, CatalogService $catalog, string $slug): View
    {
        $product = $catalog->productOrFail($slug, includeHidden: (bool) $request->user()?->is_admin);
        $category = $catalog->breadcrumbCategory($product);

        return view('storefront.product', [
            'product' => $product,
            'category' => $category,
            'trail' => $catalog->trail($category),
            'related' => $catalog->related($product, 4),
            'activeTab' => $catalog->activeTab($category),
        ]);
    }
}
