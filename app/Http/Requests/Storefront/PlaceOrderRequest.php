<?php

namespace App\Http\Requests\Storefront;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** COD checkout details. Deliberately has NO price, total, shipping or payment fields. */
class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Enter a valid Pakistani mobile number, e.g. 0300 1234567.');
                }
            }],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'city' => ['required', Rule::in(config('storefront.cities'))],
            'area' => ['required', 'string', 'min:2', 'max:150'],
            'address' => ['required', 'string', 'min:5', 'max:300'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['customer_name' => 'full name', 'phone' => 'mobile number', 'area' => 'area / sector / town', 'address' => 'street address'];
    }

    /** Only the whitelisted, validated delivery fields. */
    public function customer(): array
    {
        return $this->safe()->only(['customer_name', 'phone', 'email', 'city', 'area', 'address', 'notes']);
    }
}
