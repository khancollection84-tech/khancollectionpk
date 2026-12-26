<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:'.config('admin.uploads.max_images')],
            'images.*' => ImageRules::file(),
        ];
    }

    public function messages(): array
    {
        return ImageRules::messages((array) $this->file('images', []));
    }

    public function after(): array
    {
        return [fn (Validator $v) => ImageRules::checkRoom($v, $this->route('product'), count((array) $this->file('images', [])))];
    }
}
