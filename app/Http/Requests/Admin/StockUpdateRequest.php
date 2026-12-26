<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StockUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Every row of the stock list has its own form, so its error must show on that row only. */
    protected function prepareForValidation(): void
    {
        $color = $this->route('color');
        $this->errorBag = $color ? 'stock-color-'.$color->id : 'stock-'.$this->route('variant')->id;
    }

    public function rules(): array
    {
        return ['stock' => ['required', 'integer', 'min:0', 'max:100000']];
    }
}
