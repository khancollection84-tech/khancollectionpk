<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryRedirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin-side category writes. Every change runs in a transaction and clears the storefront navigation memo. */
class CategoryAdminService
{
    public function __construct(private CatalogService $catalog) {}

    public function create(array $data): Category
    {
        return DB::transaction(function () use ($data) {
            $category = Category::create([
                'parent_id' => $data['type'] === Category::TYPE_GROUP ? null : ($data['parent_id'] ?? null),
                'type' => $data['type'],
                'slug' => $data['slug'],
                'name' => $data['name'],
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'sort_order' => $data['sort_order'] ?? ((int) Category::max('sort_order') + 1),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->catalog->forget();

            return $category;
        });
    }

    public function update(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data) {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $old = $category->slug;
            $new = $category->isStructural() ? $old : $data['slug'];

            if ($new !== $old) {
                // Going back to one of its own old slugs: drop that redirect so it can never loop.
                CategoryRedirect::where('old_slug', $new)->where('category_id', $category->id)->delete();
                // Every redirect row stores the category id, so A -> B -> C always resolves in one hop.
                CategoryRedirect::updateOrCreate(['old_slug' => $old], ['category_id' => $category->id]);
            }

            $parent = $category->isStructural() || $category->type === Category::TYPE_GROUP || ! array_key_exists('parent_id', $data)
                ? $category->parent_id
                : $data['parent_id'];

            $category->update([
                'parent_id' => $parent,
                'slug' => $new,
                'name' => $data['name'],
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'sort_order' => $data['sort_order'],
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $this->catalog->forget();

            return $category;
        });
    }

    /** Products are only detached, never deleted. Returns how many were detached. */
    public function delete(Category $category): int
    {
        return DB::transaction(function () use ($category) {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);

            if ($category->isStructural()) {
                throw ValidationException::withMessages(['category' => "“{$category->name}” is used by storefront filters and cannot be deleted. You can hide it instead."]);
            }

            if (Category::where('parent_id', $category->id)->exists()) {
                throw ValidationException::withMessages(['category' => "“{$category->name}” still has categories inside it. Move or delete those first."]);
            }

            $detached = $category->products()->count();
            $category->products()->detach();
            $category->redirects()->delete();
            $category->delete();

            $this->catalog->forget();

            return $detached;
        });
    }
}
