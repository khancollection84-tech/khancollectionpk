<?php

namespace App\Rules;

use App\Models\Category;
use App\Support\CategoryTree;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A parent must exist and keep the tree within CategoryTree::MAX_DEPTH levels. When an existing category is
 * being moved it can never go under itself or one of its own descendants (no cycles), and its whole subtree counts.
 */
class ValidCategoryParent implements ValidationRule
{
    public function __construct(private ?Category $moving = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $tree = new CategoryTree(Category::query()->orderBy('sort_order')->get(['id', 'parent_id', 'slug', 'name', 'type']));
        $parent = $tree->find((int) $value);

        if ($parent === null) {
            $fail('Choose an existing category as the parent.');

            return;
        }

        if ($parent->type === Category::TYPE_COLLECTION && $parent->id !== $this->moving?->parent_id && $parent->products()->exists()) {
            $fail('“'.$parent->name.'” already holds products. Move them first, or pick another parent.');

            return;
        }

        if ($this->moving !== null && in_array($parent->id, $tree->descendantIds($this->moving), true)) {
            $fail('A category cannot be moved inside itself or one of its own sub-categories.');

            return;
        }

        $below = $this->moving !== null ? $tree->height($this->moving->id) : 1;

        if ($tree->depth($parent) + $below > CategoryTree::MAX_DEPTH) {
            $fail('Categories can go at most '.CategoryTree::MAX_DEPTH.' levels deep (for example Women › Winter › Unstitched › Khaddar).');
        }
    }
}
