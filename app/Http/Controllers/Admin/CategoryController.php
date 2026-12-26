<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Models\Category;
use App\Services\CategoryAdminService;
use App\Support\CategoryTree;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function __construct(private CategoryAdminService $service) {}

    public function index(): View
    {
        $all = Category::query()->withCount(['products', 'children'])->orderBy('sort_order')->orderBy('id')->get();
        $tree = new CategoryTree($all, false);
        $counts = $tree->subtreeProductCounts(
            DB::table('category_product')->get(['category_id', 'product_id'])->groupBy('category_id')->map(fn ($rows) => $rows->pluck('product_id')->all())->all()
        );

        return view('admin.categories.index', ['rows' => $tree->flatten(), 'tree' => $tree, 'counts' => $counts]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['type' => Category::TYPE_COLLECTION, 'is_active' => true]),
            'parents' => $this->parentOptions(),
            'nextOrder' => (int) Category::max('sort_order') + 1,
        ]);
    }

    public function store(CategoryStoreRequest $request): RedirectResponse
    {
        $category = $this->service->create($request->validated());

        return redirect()->route('admin.categories.index')->with('status', "“{$category->name}” created.");
    }

    public function edit(Category $category): View
    {
        $category->loadCount(['products', 'children'])->load('redirects');

        return view('admin.categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($category),
            'nextOrder' => $category->sort_order,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $old = $category->slug;
        $category = $this->service->update($category, $request->validated());
        $note = $category->slug !== $old ? " Old address /collections/{$old} now redirects here." : '';

        return redirect()->route('admin.categories.edit', $category)->with('status', "“{$category->name}” saved.".$note);
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;

        try {
            $detached = $this->service->delete($category);
        } catch (ValidationException $e) {
            return redirect()->route('admin.categories.index')->withErrors($e->errors());
        }

        return redirect()->route('admin.categories.index')
            ->with('status', "“{$name}” deleted. {$detached} ".str('product')->plural($detached)." detached; no products were removed.");
    }

    /**
     * Indented parent choices: [[category, depth, path label, allowed]]. A parent is allowed while the tree stays within
     * the depth limit; when editing, the category itself and everything under it are never offered (no cycles).
     *
     * @return list<array{0: Category, 1: int, 2: string, 3: bool}>
     */
    private function parentOptions(?Category $moving = null): array
    {
        $tree = new CategoryTree(Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'slug', 'name', 'type', 'is_active']), false);
        $blocked = $moving ? $tree->descendantIds($moving) : [];
        $below = $moving ? $tree->height($moving->id) : 1;
        $options = [];

        foreach ($tree->flatten() as [$c, $depth]) {
            if (in_array($c->id, $blocked, true)) {
                continue;
            }
            $options[] = [$c, $depth, $tree->path($c)->pluck('name')->implode(' › '), $depth + $below <= CategoryTree::MAX_DEPTH];
        }

        return $options;
    }
}
