<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Support\CategoryTree;
use App\Models\Product;
use App\Services\ImageUploadService;
use App\Services\ProductAdminService;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $products = $stock->withSums(Product::query()->with('images'))->withCount('variants')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('sku', 'like', $like)))
            ->orderBy('sort_order')->orderByDesc('id')->paginate(config('admin.per_page'))->withQueryString();
        $products->each(fn (Product $product) => $stock->setTotal($product));

        return view('admin.products.index', compact('products', 'q'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'sort_order' => 0]),
            'categories' => $this->categories(),
            'selected' => [],
            'variants' => collect(),
        ]);
    }

    public function store(ProductRequest $request, ProductAdminService $products, ImageUploadService $images): RedirectResponse
    {
        $product = $products->save(null, $request->payload());

        $images->storeMany($product, (array) $request->file('images', []));

        return redirect()->route('admin.products.edit', $product)->with($this->saved($product, 'Product created.'));
    }

    public function edit(Product $product): View
    {
        $product->load('images', 'variants', 'colors');

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categories(),
            'selected' => $product->categories()->pluck('categories.id')->all(),
            'variants' => $product->variants->keyBy(fn ($v) => $v->stitch_type.'|'.$v->size),
        ]);
    }

    public function update(ProductRequest $request, Product $product, ProductAdminService $products, ImageUploadService $images): RedirectResponse
    {
        $products->save($product, $request->payload());

        $images->storeMany($product, (array) $request->file('images', []));

        return back()->with($this->saved($product, 'Product saved.'));
    }

    public function destroy(Product $product, ProductAdminService $products): RedirectResponse
    {
        $result = $products->deleteOrDeactivate($product);

        return redirect()->route('admin.products.index')->with('status', $result === 'deleted'
            ? 'Product deleted.'
            : 'This product appears in past orders, so it was deactivated instead of deleted.');
    }

    /** Success flash plus a link to the product's storefront page (hidden products open in admin preview). */
    private function saved(Product $product, string $message): array
    {
        return ['status' => $message, 'status_link' => ['url' => route('store.product', $product->slug), 'label' => 'View on Storefront ↗']];
    }

    /**
     * Indented picker rows [[category, depth, path, selectable]]. Only leaves can be ticked (a product belongs to its most
     * specific category); groups, parents and the auto-synced roots (winter, summer, stitched, unstitched) are headings or hidden.
     *
     * @return list<array{0: Category, 1: int, 2: string, 3: bool}>
     */
    private function categories(): array
    {
        $tree = new CategoryTree(Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'slug', 'name', 'type', 'is_active']), false);
        $rows = [];

        foreach ($tree->flatten() as [$c, $depth]) {
            if ($depth === 1 && in_array($c->slug, Category::SYNCED_ROOTS, true)) {
                continue;
            }
            $leaf = $tree->isLeaf($c) && $c->type !== Category::TYPE_GROUP;
            $rows[] = [$c, $depth, $tree->path($c)->pluck('name')->implode(' › '), $leaf];
        }

        return $rows;
    }
}
