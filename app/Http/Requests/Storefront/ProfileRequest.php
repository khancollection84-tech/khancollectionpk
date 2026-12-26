<?php

namespace App\Http\Requests\Storefront;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    /** The account page has two forms with a phone field: each keeps its own errors. */
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Enter a valid Pakistani mobile number.');
                }
            }],
        ];
    }
}
