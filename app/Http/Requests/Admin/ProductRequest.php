<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // access is enforced by the `auth` + `admin` middleware on the route group
    }

    public function rules(): array
    {
        $product = $this->route('product');

        $variantSku = fn (string $stitch, string $size) => [
            'nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_]+$/',
            // A size SKU must not reuse a product SKU.
            fn (string $attribute, mixed $value, \Closure $fail) => filled($value) && DB::table('products')->where('sku', $value)->exists()
                ? $fail('SKU "'.$value.'" is already used by a product.') : null,
            Rule::unique('product_variants', 'sku')->where(fn ($q) => $q->whereNot(fn ($w) => $w
                ->where('product_id', $product?->id)->where('stitch_type', $stitch)->where('size', $size))),
        ];

        $rules = [
            'sku' => [
                'required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]+$/', Rule::unique('products', 'sku')->ignore($product?->id),
                // A product SKU must not reuse any size SKU belonging to another product.
                fn (string $attribute, mixed $value, \Closure $fail) => DB::table('product_variants')
                    ->where('sku', $value)->when($product?->id, fn ($q, $id) => $q->where('product_id', '!=', $id))->exists()
                    ? $fail('This SKU is already used by a size of another product.') : null,
            ],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'fabric' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:10000000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
            'categories' => ['nullable', 'array', 'max:20'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')->where(fn ($q) => $q->where('type', '!=', Category::TYPE_GROUP)->whereNotIn('slug', Category::SYNCED_ROOTS))],
            'images' => ['nullable', 'array', 'max:'.config('admin.uploads.max_images')],
            'images.*' => ImageRules::file(),
            'has_color_form' => ['nullable', 'boolean'],
            'colors' => ['nullable', 'array', 'max:'.config('admin.max_colors')],
            'colors.*' => ['array'],
            'colors.*.id' => ['nullable', 'integer'],
            'colors.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'colors.*.hex_code' => ['required', 'string', 'regex:/^#[0-9A-F]{6}\z/i'],
            'colors.*.stock_qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'colors.*.product_image_id' => ['nullable', 'integer', Rule::exists('product_images', 'id')->where('product_id', $product?->id ?? 0)],
        ];

        foreach (['stitched' => config('admin.sizes'), 'unstitched' => ['Unstitched']] as $stitch => $sizes) {
            foreach ($sizes as $size) {
                $k = "variants.{$stitch}.{$size}";
                $rules["{$k}.enabled"] = ['nullable', 'boolean'];
                $rules["{$k}.sku"] = $variantSku($stitch, $size);
                $rules["{$k}.stock"] = ['nullable', 'integer', 'min:0', 'max:100000'];
                $rules["{$k}.price_delta"] = ['nullable', 'integer', 'min:0', 'max:1000000'];
            }
        }

        return $rules;
    }

    /** Only the whitelisted, validated shape reaches the service (no stray keys, no mass assignment). */
    public function payload(): array
    {
        return collect($this->validated())->except('images')->all();
    }

    /** Same SKU typed twice inside one form (product vs size, or two sizes). */
    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $v) {
            $seen = [strtolower((string) $this->input('sku')) => 'the product'];

            foreach ($this->variantLabels() as $key => $label) {
                $sku = strtolower(trim((string) $this->input("variants.{$key}.sku")));

                if ($sku === '' || $v->errors()->has("variants.{$key}.sku")) {
                    continue;
                }

                if (isset($seen[$sku])) {
                    $v->errors()->add("variants.{$key}.sku", "SKU for {$label} duplicates the SKU of {$seen[$sku]}.");
                } else {
                    $seen[$sku] = $label;
                }
            }

            ImageRules::checkRoom($v, $this->route('product'), count((array) $this->file('images', [])));
        }];
    }

    /** "stitched.M" => "Stitched M", "unstitched.Unstitched" => "Unstitched". */
    private function variantLabels(): array
    {
        $labels = [];

        foreach (['stitched' => config('admin.sizes'), 'unstitched' => ['Unstitched']] as $stitch => $sizes) {
            foreach ($sizes as $size) {
                $labels["{$stitch}.{$size}"] = $stitch === 'unstitched' ? 'Unstitched' : 'Stitched '.$size;
            }
        }

        return $labels;
    }

    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->variantLabels() as $key => $label) {
            $attributes["variants.{$key}.sku"] = "SKU for {$label}";
            $attributes["variants.{$key}.stock"] = "Stock for {$label}";
            $attributes["variants.{$key}.price_delta"] = "Price add-on for {$label}";
        }

        return $attributes;
    }

    public function messages(): array
    {
        $messages = ImageRules::messages((array) $this->file('images', [])) + ['sku.unique' => 'This SKU is already used by another product.'];

        foreach ($this->variantLabels() as $key => $label) {
            $messages["variants.{$key}.sku.unique"] = "SKU for {$label} is already taken.";
            $messages["variants.{$key}.sku.regex"] = "SKU for {$label} may only contain letters, numbers, dashes and underscores.";
        }

        return $messages + [
            'colors.max' => 'A product can have at most '.config('admin.max_colors').' colors.',
            'colors.*.name.required' => 'Enter a name for this color.',
            'colors.*.name.max' => 'Keep the color name under 60 characters.',
            'colors.*.name.distinct' => 'Two colors have this name. Give each color its own name.',
            'colors.*.hex_code.required' => 'Pick a color or enter its code, e.g. #5C1B2A.',
            'colors.*.hex_code.regex' => 'Enter a 6-digit color code like #5C1B2A.',
            'colors.*.stock_qty.integer' => 'Stock must be a whole number, or blank to use the main stock.',
            'colors.*.stock_qty.min' => 'Stock cannot be below 0. Leave it blank to use the main stock.',
            'colors.*.stock_qty.max' => 'Stock can be 100,000 at most.',
            'colors.*.product_image_id.*' => 'This photo is not one of the product\'s saved photos. Choose another one.',
        ];
    }
}
