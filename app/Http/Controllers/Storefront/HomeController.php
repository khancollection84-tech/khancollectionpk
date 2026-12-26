<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(CatalogService $catalog): View
    {
        return view('storefront.home', [
            'newArrivals' => $catalog->newArrivals(8),
            'live' => $catalog->liveCategories(['women-khaddar', 'wash-and-wear', 'winter', 'summer', 'unstitched']),
        ]);
    }
}
