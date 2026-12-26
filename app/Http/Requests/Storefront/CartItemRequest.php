<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add-to-bag input: WHICH variant and how many. Never a price. */
class CartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'stitch_type' => ['required', Rule::in(['stitched', 'unstitched'])],
            'size' => ['required', 'string', 'max:20'],
            'product_color_id' => ['nullable', 'integer', 'min:1'],   // required by CartService when the product has colors
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }
}
