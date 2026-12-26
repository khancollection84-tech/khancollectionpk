<?php

namespace App\Http\Requests\Storefront;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /** Sign In and Create Account share one page: each form keeps its own errors. */
    protected $errorBag = 'register';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Enter a valid Pakistani mobile number, e.g. 300 1234567.');
                }
            }],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['phone' => 'mobile number'];
    }
}
