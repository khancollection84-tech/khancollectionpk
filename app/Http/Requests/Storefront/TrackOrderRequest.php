<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

/** Public tracking: the order code PLUS the phone or email used at checkout. */
class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_code' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'contact' => ['required', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return ['order_code' => 'order number', 'contact' => 'phone or email'];
    }
}
