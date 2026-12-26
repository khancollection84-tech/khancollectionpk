<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Whitelists the collection page query string. Any value outside the config lists is simply
 * dropped (the page falls back to its default) — raw input never reaches a query or a view.
 */
class CollectionFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sort' => ['nullable', 'string', Rule::in(array_keys(config('storefront.sorts')))],
            'gender' => ['nullable', 'string', Rule::in(array_keys(config('storefront.genders')))],
            'season' => ['nullable', 'string', Rule::in(array_keys(config('storefront.seasons')))],
            'stitch' => ['nullable', 'string', Rule::in(array_keys(config('storefront.stitch_types')))],
            'fabric' => ['nullable', 'string', Rule::in(config('storefront.fabrics'))],
            'price' => ['nullable', 'string', Rule::in(array_keys(config('storefront.price_ranges')))],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /** Invalid values are ignored instead of redirecting a GET page back with errors. */
    protected function failedValidation(Validator $validator): void
    {
        // intentionally empty — see filters()
    }

    /** Only the valid, non-empty filter values. */
    public function filters(): array
    {
        $valid = $this->getValidatorInstance()->valid();

        return collect($valid)
            ->only(['sort', 'gender', 'season', 'stitch', 'fabric', 'price'])
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();
    }

    /** Removable chips for the active (non-sort) filters: [label, url that drops just that filter]. */
    public function chips(): array
    {
        $filters = $this->filters();
        $labels = [
            'gender' => fn ($v) => config('storefront.genders.'.$v),
            'season' => fn ($v) => config('storefront.seasons.'.$v),
            'stitch' => fn ($v) => config('storefront.stitch_types.'.$v),
            'fabric' => fn ($v) => $v,
            'price' => fn ($v) => config('storefront.price_ranges.'.$v.'.label'),
        ];

        $chips = [];
        foreach ($labels as $key => $label) {
            if (isset($filters[$key])) {
                $chips[] = [
                    'label' => $label($filters[$key]),
                    'url' => $this->url().$this->queryString(Arr::except($filters, $key)),
                ];
            }
        }

        return $chips;
    }

    /** URL that clears every filter but keeps the chosen sort order. */
    public function clearUrl(): string
    {
        return $this->url().$this->queryString(Arr::only($this->filters(), 'sort'));
    }

    private function queryString(array $query): string
    {
        return $query === [] ? '' : '?'.http_build_query($query);
    }
}
