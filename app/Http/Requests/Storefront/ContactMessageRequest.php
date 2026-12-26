<?php

namespace App\Http\Requests\Storefront;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Enter a valid Pakistani mobile number, e.g. 0300 1234567.');
                }
            }],
            'email' => ['required', 'email:rfc', 'max:150'],
            'topic' => ['required', Rule::in(array_keys(config('storefront.contact_topics')))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'website' => ['nullable', 'max:0'],   // honeypot: real visitors never fill it
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'full name', 'phone' => 'WhatsApp / phone', 'topic' => 'inquiry type'];
    }
}
