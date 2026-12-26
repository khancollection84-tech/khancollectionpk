<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Read-only view of the category hierarchy, built from a collection that is already loaded
 * (so ancestors, descendants, depth and counts never cost an extra query).
 *
 * Depth counts from 1 (a root). With `$reachableOnly` a node whose parent is missing from the set
 * (for example a hidden parent) is left out together with everything below it.
 */
final class CategoryTree
{
    /** Root → season/type → type/fabric → fabric. */
    public const MAX_DEPTH = 4;

    /** @var array<int, Category> */
    private array $byId = [];

    /** @var array<int, list<int>> parent id (0 = root) => child ids in input order */
    private array $kids = [];

    /** @param Collection<int, Category> $categories ordered the way siblings should appear */
    public function __construct(Collection $categories, bool $reachableOnly = true)
    {
        $present = $categories->keyBy('id');

        foreach ($categories as $category) {
            $parent = $category->parent_id;

            if ($reachableOnly && $parent !== null && ! $present->has($parent)) {
                continue;
            }

            $this->kids[(int) $parent][] = $category->id;
        }

        // Keep only what can be reached from a root (guards against stray cycles in bad data too).
        $stack = $this->kids[0] ?? [];
        while ($stack) {
            $id = array_shift($stack);
            if (isset($this->byId[$id])) {
                continue;
            }
            $this->byId[$id] = $present[$id];
            array_push($stack, ...($this->kids[$id] ?? []));
        }
    }

    public function has(Category|int|null $category): bool
    {
        return $category !== null && isset($this->byId[$category instanceof Category ? $category->id : $category]);
    }

    public function find(int $id): ?Category
    {
        return $this->byId[$id] ?? null;
    }

    /** @return Collection<int, Category> */
    public function roots(): Collection
    {
        return $this->pick($this->kids[0] ?? []);
    }

    /** @return Collection<int, Category> direct children */
    public function children(Category|int $category): Collection
    {
        return $this->pick($this->kids[$this->id($category)] ?? []);
    }

    public function parentOf(Category $category): ?Category
    {
        return $category->parent_id !== null ? ($this->byId[$category->parent_id] ?? null) : null;
    }

    /** @return Collection<int, Category> root first, the category itself excluded */
    public function ancestors(Category $category): Collection
    {
        $chain = [];
        $guard = 0;
        $parent = $this->parentOf($category);

        while ($parent !== null && $guard++ < 16) {
            array_unshift($chain, $parent);
            $parent = $this->parentOf($parent);
        }

        return collect($chain);
    }

    /** @return Collection<int, Category> root first, the category itself last */
    public function path(Category $category): Collection
    {
        return $this->ancestors($category)->push($category)->values();
    }

    public function root(Category $category): Category
    {
        return $this->ancestors($category)->first() ?? $category;
    }

    /** 1 for a root. */
    public function depth(Category $category): int
    {
        return $this->ancestors($category)->count() + 1;
    }

    /** Levels in the subtree that starts at this category (a leaf is 1). */
    public function height(Category|int $category): int
    {
        $children = $this->kids[$this->id($category)] ?? [];

        return $children === [] ? 1 : 1 + max(array_map(fn (int $id) => $this->height($id), $children));
    }

    /** @return list<int> */
    public function descendantIds(Category|int $category, bool $includeSelf = true): array
    {
        $root = $this->id($category);
        $ids = $includeSelf ? [$root] : [];
        $stack = $this->kids[$root] ?? [];

        while ($stack) {
            $id = array_shift($stack);
            $ids[] = $id;
            array_push($stack, ...($this->kids[$id] ?? []));
        }

        return $ids;
    }

    public function isLeaf(Category|int $category): bool
    {
        return empty($this->kids[$this->id($category)]);
    }

    /**
     * Depth-first list for indented lists: [[category, depth], ...] with siblings in input order.
     *
     * @return list<array{0: Category, 1: int}>
     */
    public function flatten(): array
    {
        $rows = [];
        $walk = function (array $ids, int $depth) use (&$walk, &$rows): void {
            foreach ($ids as $id) {
                if (! isset($this->byId[$id])) {
                    continue;
                }
                $rows[] = [$this->byId[$id], $depth];
                $walk($this->kids[$id] ?? [], $depth + 1);
            }
        };
        $walk($this->kids[0] ?? [], 1);

        return $rows;
    }

    /** Nested nodes for menus: [['category' => c, 'children' => [...]], ...]. */
    public function nested(?Category $from = null): array
    {
        $build = function (array $ids) use (&$build): array {
            $nodes = [];
            foreach ($ids as $id) {
                if (isset($this->byId[$id])) {
                    $nodes[] = ['category' => $this->byId[$id], 'children' => $build($this->kids[$id] ?? [])];
                }
            }

            return $nodes;
        };

        return $build($from ? ($this->kids[$from->id] ?? []) : ($this->kids[0] ?? []));
    }

    /**
     * Distinct products in each category's subtree (a product in two sub-branches counts once).
     *
     * @param  array<int, list<int>>  $productIdsByCategory  category id => product ids tagged with it directly
     * @return array<int, int> category id => product count
     */
    public function subtreeProductCounts(array $productIdsByCategory): array
    {
        $counts = [];

        foreach (array_keys($this->byId) as $id) {
            $products = [];
            foreach ($this->descendantIds($id) as $descendant) {
                foreach ($productIdsByCategory[$descendant] ?? [] as $productId) {
                    $products[$productId] = true;
                }
            }
            $counts[$id] = count($products);
        }

        return $counts;
    }

    /** @param list<int> $ids @return Collection<int, Category> */
    private function pick(array $ids): Collection
    {
        return collect($ids)->map(fn (int $id) => $this->byId[$id] ?? null)->filter()->values();
    }

    private function id(Category|int $category): int
    {
        return $category instanceof Category ? $category->id : $category;
    }
}
