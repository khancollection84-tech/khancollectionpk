<?php

namespace App\Rules;

use App\Models\Category;
use App\Models\CategoryRedirect;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A category slug must be a clean lowercase token, not reserved, not used by another category, and not
 * an old slug that already redirects somewhere. The category being edited may take back its own old slug.
 */
class AvailableCategorySlug implements ValidationRule
{
    public function __construct(private ?Category $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = (string) $value;

        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $fail('Use lowercase letters, numbers and single hyphens only (for example: chiffon-formal).');

            return;
        }

        if (in_array($slug, Category::RESERVED_SLUGS, true)) {
            $fail('“'.$slug.'” is reserved by the store. Please choose another URL.');

            return;
        }

        $taken = Category::query()->where('slug', $slug)
            ->when($this->ignore, fn ($q) => $q->whereKeyNot($this->ignore->getKey()))
            ->exists();

        if ($taken) {
            $fail('Another category already uses this URL.');

            return;
        }

        $redirect = CategoryRedirect::query()->where('old_slug', $slug)
            ->when($this->ignore, fn ($q) => $q->where('category_id', '!=', $this->ignore->getKey()))
            ->exists();

        if ($redirect) {
            $fail('This URL is an old address that already redirects to another category. Please choose a different one.');
        }
    }
}
