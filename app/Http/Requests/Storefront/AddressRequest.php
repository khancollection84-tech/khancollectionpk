<?php

namespace App\Http\Requests\Storefront;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    /** The account page has two forms with a phone field: each keeps its own errors. */
    protected $errorBag = 'address';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Enter a valid Pakistani mobile number.');
                }
            }],
            'city' => ['required', Rule::in(config('storefront.cities'))],
            'area' => ['required', 'string', 'min:2', 'max:150'],
            'address' => ['required', 'string', 'min:5', 'max:300'],
        ];
    }
}
