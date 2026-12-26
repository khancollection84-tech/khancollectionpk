<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Rules\AvailableCategorySlug;
use App\Rules\ValidCategoryParent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Blank slug → generated from the name. */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));
        $parent = $this->filled('parent_id') ? Category::query()->find((int) $this->input('parent_id'), ['id', 'slug']) : null;
        $generated = Str::slug(($parent ? $parent->slug.' ' : '').$this->input('name'));   // karandi under women-winter-unstitched stays unique

        $this->merge(['slug' => $slug !== '' ? Str::lower($slug) : Str::limit($generated, 80, '')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', new AvailableCategorySlug],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in([Category::TYPE_GROUP, Category::TYPE_COLLECTION, Category::TYPE_SEASON, Category::TYPE_STYLE])],
            'parent_id' => ['nullable', 'integer', 'prohibited_if:type,'.Category::TYPE_GROUP, new ValidCategoryParent],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.prohibited_if' => 'A group cannot have a parent.',
        ];
    }
}
