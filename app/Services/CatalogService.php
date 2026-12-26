<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryRedirect;
use App\Models\Product;
use App\Support\CategoryTree;
use App\Support\StorefrontCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-side catalogue queries for the storefront. Controllers stay thin; every list query
 * eager-loads what the card needs (images + variants) so rendering never triggers N+1.
 */
class CatalogService
{
    private ?Collection $categories = null;

    private ?array $navigation = null;

    private ?CategoryTree $tree = null;

    /** All active categories keyed by slug (cached; read once per request). */
    public function categories(): Collection
    {
        return $this->categories ??= Category::hydrate(StorefrontCache::remember(
            StorefrontCache::CATEGORIES,
            fn () => Category::active()->withCount('products')->orderBy('sort_order')->get()->map(fn (Category $c) => $c->getAttributes())->all(),
        ))->keyBy('slug');
    }

    /** Drop the cache and the per-request memos so the next read reflects an admin change immediately. */
    public function forget(): void
    {
        StorefrontCache::forget(StorefrontCache::CATEGORIES);
        $this->categories = null;
        $this->navigation = null;
        $this->tree = null;
    }

    /** The active, reachable category tree (a hidden parent hides everything below it from navigation). */
    public function tree(): CategoryTree
    {
        return $this->tree ??= new CategoryTree($this->categories()->values());
    }

    /** Ancestors + the category itself, root first (breadcrumb trail). A hidden category gets just itself. */
    public function trail(?Category $category): Collection
    {
        if ($category === null) {
            return collect();
        }

        return $this->tree()->has($category) ? $this->tree()->path($this->tree()->find($category->id)) : collect([$category]);
    }

    /**
     * Collection-page pills: the children on a parent page, the siblings on a leaf page,
     * the top-level branches on /collections (and anywhere the category has no place in the tree).
     */
    public function pillsFor(?Category $category): Collection
    {
        $tree = $this->tree();

        if ($category === null || ! $tree->has($category)) {
            return $tree->roots()->filter(fn (Category $c) => in_array($c->type, [Category::TYPE_GROUP, Category::TYPE_SEASON], true))->values();
        }

        $children = $tree->children($category);
        if ($children->isNotEmpty()) {
            return $children;
        }

        $parent = $tree->parentOf($category);

        return $parent ? $tree->children($parent) : $this->pillsFor(null);
    }

    /**
     * Storefront navigation, built once per request from the active categories (ordered by sort_order):
     * header tabs, menu-drawer groups, footer links and the collection-page pills.
     */
    public function navigation(): array
    {
        if ($this->navigation !== null) {
            return $this->navigation;
        }

        $tree = $this->tree();
        $roots = $tree->roots();
        $groups = $roots->where('type', Category::TYPE_GROUP)->values();
        $seasons = $roots->where('type', Category::TYPE_SEASON)->values();

        // Header tabs stay a single short row: All + groups first, then root seasons while there is room.
        $room = max(0, (int) config('storefront.max_header_tabs', 5) - 1);
        $tabs = $groups->concat($seasons)->take($room)->values();

        // Menu drawer: each group as a nested tree, then the remaining root pages (All Winter, All Summer, Unstitched).
        $menu = $groups->map(fn (Category $g) => ['category' => $g, 'children' => $tree->nested($g)])->all();
        $others = $roots->where('type', '!=', Category::TYPE_GROUP)->values();
        if ($others->isNotEmpty()) {
            $menu[] = ['category' => null, 'heading' => 'Seasons & Styles', 'children' => $others->map(fn (Category $c) => ['category' => $c, 'children' => []])->all()];
        }

        // Footer: the header tabs, then the collections (fabrics) and root style pages that actually have products.
        $linked = collect($tree->flatten())->map(fn (array $row) => $row[0])
            ->filter(fn (Category $c) => $c->products_count > 0 && ($c->type === Category::TYPE_COLLECTION || ($c->parent_id === null && $c->type === Category::TYPE_STYLE)));
        $footer = $tabs->concat($linked)->unique('id')->take((int) config('storefront.max_footer_links', 8))->values();

        return $this->navigation = compact('tabs', 'menu', 'footer');
    }

    /** Slugs of the header tabs, for highlighting. */
    private function tabSlugs(): array
    {
        return $this->navigation()['tabs']->pluck('slug')->all();
    }

    /**
     * The category an old or current slug points at (1 hop through category_redirects), or null.
     * Used for 301s and for storefront links that must survive a rename.
     */
    public function resolveSlug(string $slug): ?Category
    {
        return Category::query()->where('slug', $slug)->first()
            ?? CategoryRedirect::query()->with('category')->where('old_slug', $slug)->first()?->category;
    }

    /**
     * Current ACTIVE category for each requested slug (following redirects), keyed by the requested slug.
     * Missing or hidden categories are simply absent, so callers can skip dead links.
     */
    public function liveCategories(array $slugs): array
    {
        $found = [];
        foreach ($slugs as $slug) {
            $category = $this->categories()->get($slug) ?? $this->resolveSlug($slug);
            if ($category && $category->is_active) {
                $found[$slug] = $category;
            }
        }

        return $found;
    }

    /** Active product or a 404, with everything the detail page needs. Hidden products only for the admin preview. */
    public function productOrFail(string $slug, bool $includeHidden = false): Product
    {
        return Product::query()
            ->when(! $includeHidden, fn (Builder $q) => $q->active())
            ->with(['images', 'variants', 'colors', 'categories'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /** Main header tab to highlight: the branch's root (women / men / winter / summer), otherwise "all". */
    public function activeTab(?Category $category): string
    {
        if ($category === null) {
            return 'all';
        }

        $tabs = $this->tabSlugs();

        foreach ($this->trail($category) as $step) {
            if (in_array($step->slug, $tabs, true)) {
                return $step->slug;
            }
        }

        return 'all';
    }

    /**
     * Filtered, sorted, paginated product list. $category null = every active product.
     * $filters must come from CollectionFilterRequest::filters() (already whitelisted).
     */
    public function products(?Category $category, array $filters): LengthAwarePaginator
    {
        $query = $this->listQuery();

        if ($category !== null) {
            $this->inCategories($query, $this->categoryIds($category));

            if (! $category->is_active) {
                $query->whereRaw('0 = 1');   // hidden category → empty state, never products
            }
        }
        if (isset($filters['gender'])) {
            $this->inCategories($query, $this->categoryIdsBySlug($filters['gender']));
        }
        if (isset($filters['season'])) {
            $this->inCategories($query, $this->categoryIdsBySlug($filters['season']));
        }
        if (isset($filters['stitch'])) {
            $query->whereHas('variants', fn (Builder $q) => $q->where('stitch_type', $filters['stitch'])->where('is_active', true));
        }
        if (isset($filters['fabric'])) {
            $query->where('fabric', $filters['fabric']);
        }
        if (isset($filters['price'])) {
            $range = config('storefront.price_ranges.'.$filters['price']);
            if ($range['min'] !== null) {
                $query->where('price', '>=', $range['min']);
            }
            if ($range['max'] !== null) {
                $query->where('price', '<=', $range['max']);
            }
        }

        match ($filters['sort'] ?? 'featured') {
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'price-asc' => $query->orderBy('price')->orderBy('id'),
            'price-desc' => $query->orderByDesc('price')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        return $query->paginate(config('storefront.per_page'))->withQueryString();
    }

    /** Newest active products for the home page (categories included for the tab filter). */
    public function newArrivals(int $limit = 8): Collection
    {
        return $this->listQuery()
            ->with('categories:id,slug')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** "You may also like": same-category products first, topped up with other active products. */
    public function related(Product $product, int $limit = 4): Collection
    {
        $related = $this->listQuery()
            ->whereKeyNot($product->id)
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $product->categories->pluck('id')))
            ->orderBy('sort_order')->orderBy('id')
            ->limit($limit)
            ->get();

        if ($related->count() < $limit) {
            $filler = $this->listQuery()
                ->whereKeyNot($product->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->orderBy('sort_order')->orderBy('id')
                ->limit($limit - $related->count())
                ->get();
            $related = $related->concat($filler);
        }

        return $related;
    }

    /** Category used for the breadcrumb: the deepest one the product sits in that is live in the tree. */
    public function breadcrumbCategory(Product $product): ?Category
    {
        $tree = $this->tree();

        return $product->categories
            ->filter(fn (Category $c) => $tree->has($c))
            ->sortByDesc(fn (Category $c) => $tree->depth($c))
            ->first();
    }

    /** Everything a product card shows; the long description stays in the database. */
    private function listQuery(): Builder
    {
        return Product::active()
            ->select(['id', 'sku', 'slug', 'title', 'subtitle', 'fabric', 'price', 'compare_at_price', 'badge', 'sort_order', 'is_active', 'created_at'])
            ->with(['images', 'variants', 'colors']);
    }

    private function inCategories(Builder $query, array $ids): void
    {
        $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids));
    }

    /** The category plus every descendant, however deep (women => women, winter, unstitched, khaddar ...). */
    private function categoryIds(Category $category): array
    {
        return $this->tree()->has($category) ? $this->tree()->descendantIds($category) : [$category->id];
    }

    private function categoryIdsBySlug(string $slug): array
    {
        $category = $this->categories()->get($slug);

        return $category ? $this->categoryIds($category) : [0];
    }
}
