<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:80'],
            'whatsapp_number' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 \-]{6,28}$/'],
            'support_email' => ['nullable', 'email:rfc', 'max:120'],
            'free_shipping_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
            'flat_shipping_fee' => ['required', 'integer', 'min:0', 'max:100000'],

            // Deferred (not wired): optional; tokens stay untouched when submitted blank.
            'meta_pixel_id' => ['nullable', 'string', 'max:60'],
            'meta_capi_access_token' => ['nullable', 'string', 'max:1000'],
            'meta_test_event_code' => ['nullable', 'string', 'max:60'],
            'tiktok_pixel_id' => ['nullable', 'string', 'max:60'],
            'tiktok_events_api_token' => ['nullable', 'string', 'max:1000'],
            'tiktok_test_event_code' => ['nullable', 'string', 'max:60'],
            'clear_meta_token' => ['nullable', 'boolean'],
            'clear_tiktok_token' => ['nullable', 'boolean'],
        ];
    }
}
