<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Rules\AvailableCategorySlug;
use App\Rules\ValidCategoryParent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Edit validation. The type is fixed after creation; the parent can change within the 4-level, no-cycle limits.
 * The four structural slugs (women, men, winter, summer) are locked: a submitted slug or parent for them is ignored, not trusted.
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function category(): Category
    {
        return $this->route('category');
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->category()->isStructural()
            ? $this->category()->slug
            : Str::lower(trim((string) $this->input('slug')));

        $this->merge(['slug' => $slug]);

        // Group roots and the locked pages never move.
        if ($this->category()->isStructural() || $this->category()->type === Category::TYPE_GROUP) {
            $this->merge(['parent_id' => $this->category()->parent_id]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', new AvailableCategorySlug($this->category())],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', new ValidCategoryParent($this->category())],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
