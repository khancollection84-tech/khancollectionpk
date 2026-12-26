<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public const MIN = 2;

    public const MAX = 60;

    public const LIMIT = 10;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string']];
    }

    /** Trimmed and length-capped search text (never used raw in SQL). */
    public function term(): string
    {
        return mb_substr(trim((string) $this->query('q', '')), 0, self::MAX);
    }
}
