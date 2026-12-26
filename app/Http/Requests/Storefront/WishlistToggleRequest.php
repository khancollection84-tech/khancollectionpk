<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WishlistToggleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'stitch_type' => ['nullable', 'required_with:size', Rule::in(['stitched', 'unstitched'])],
            'size' => ['nullable', 'required_with:stitch_type', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'size.required_with' => 'Please select a size before adding to your wishlist.',
            'stitch_type.required_with' => 'Please select a size before adding to your wishlist.',
        ];
    }
}
