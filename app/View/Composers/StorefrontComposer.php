<?php

namespace App\View\Composers;

use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\CatalogService;
use App\Services\WishlistService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Shares store settings and header badge counts with the layout, partials and storefront pages. */
class StorefrontComposer
{
    public function __construct(private CartService $cart, private WishlistService $wishlist, private CatalogService $catalog) {}

    public function compose(View $view): void
    {
        $isAdmin = (bool) Auth::user()?->is_admin;   // admins preview the storefront without a bag or wishlist

        $view->with([
            'store' => StoreSetting::current(),
            'isAdmin' => $isAdmin,
            'cartCount' => $isAdmin ? 0 : $this->cart->count(),
            'wishlistCount' => $isAdmin ? 0 : $this->wishlist->count(),
            'nav' => $this->catalog->navigation(),
        ]);
    }
}
