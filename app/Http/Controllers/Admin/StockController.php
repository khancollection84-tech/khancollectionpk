<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockUpdateRequest;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), ['low', 'out'], true) ? $request->query('filter') : 'all';
        $q = trim((string) $request->query('q', ''));

        return view('admin.stock.index', [
            'rows' => $this->stock->paginate($filter, $q),
            'threshold' => $this->stock->threshold(),
            'filter' => $filter,
            'q' => $q,
        ]);
    }

    public function update(StockUpdateRequest $request, ProductVariant $variant): RedirectResponse
    {
        $stock = (int) $request->validated('stock');
        $this->stock->setSize($variant, $stock);

        return back()->with('status', "{$variant->sku} stock set to {$stock}.");
    }

    public function updateColor(StockUpdateRequest $request, ProductColor $color): RedirectResponse
    {
        $stock = (int) $request->validated('stock');

        return $this->stock->setColor($color, $stock)
            ? back()->with('status', "{$color->product->title} in {$color->name} stock set to {$stock}.")
            : back()->withErrors(['color_stock' => "{$color->name} now uses the size stock, so nothing was changed. To give it its own number, edit the product."]);
    }
}
