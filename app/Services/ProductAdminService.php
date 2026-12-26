<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Support\CategoryTree;
use App\Models\ProductVariant;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates / updates a product with its category links, Stitched/Unstitched variants and colors in ONE transaction. */
class ProductAdminService
{
    public function __construct(private ImageUploadService $images, private CatalogService $catalog) {}

    public function save(?Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $attributes = Arr::only($data, ['sku', 'title', 'subtitle', 'description', 'fabric', 'price', 'compare_at_price', 'badge', 'sort_order']);
            $attributes['is_active'] = (bool) ($data['is_active'] ?? false);

            if ($product === null) {
                $product = new Product($attributes);
                $product->slug = $this->uniqueSlug($data['title']);   // slug is fixed at creation so storefront URLs never break
                $product->save();
            } else {
                $product->update($attributes);
            }

            $product->categories()->sync($data['categories'] ?? []);
            $this->syncVariants($product, $data['variants'] ?? []);
            $this->syncColors($product, $data);
            $this->syncDerivedRoots($product);
            $this->catalog->forget();   // the footer lists only collections that have products

            return $product;
        });
    }

    /**
     * Keeps the root pages in step with the product so admins only pick the leaf category:
     * winter / summer from the season branch it sits in, stitched / unstitched from its active variants.
     */
    private function syncDerivedRoots(Product $product): void
    {
        $tree = new CategoryTree(Category::query()->get(['id', 'parent_id', 'slug', 'name', 'type']), false);
        $tagged = $product->categories()->pluck('categories.id');
        $wanted = [];

        foreach ($tagged as $id) {
            $category = $tree->find($id);
            foreach ($category ? $tree->path($category) : [] as $step) {
                if ($step->type === Category::TYPE_SEASON && ($season = Category::seasonRootSlug($step->slug))) {
                    $wanted[$season] = true;
                }
            }
        }
        foreach ($product->variants()->where('is_active', true)->pluck('stitch_type')->unique() as $stitch) {
            $wanted[$stitch] = true;
        }

        $roots = Category::query()->whereIn('slug', Category::SYNCED_ROOTS)->pluck('id', 'slug');
        $keep = $tagged->diff($roots->values())->merge($roots->only(array_keys($wanted))->values());

        $product->categories()->sync($keep->unique()->values()->all());
    }

    /**
     * Variants are never deleted (order history + carts reference them): "disabled" just sets is_active = false.
     *
     * @param  array<string, array<string, array{enabled?:mixed, sku?:?string, stock?:mixed, price_delta?:mixed}>>  $variants  [stitch_type => [size => row]]
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $order = 0;

        foreach (['stitched' => config('admin.sizes'), 'unstitched' => ['Unstitched']] as $stitch => $sizes) {
            foreach ($sizes as $size) {
                $row = $variants[$stitch][$size] ?? null;
                $order++;

                if ($row === null) {
                    continue;
                }

                $enabled = (bool) ($row['enabled'] ?? false);
                $existing = $product->variants()->where(['stitch_type' => $stitch, 'size' => $size])->first();

                if (! $enabled && ! $existing) {
                    continue;
                }

                $payload = [
                    'sku' => ($row['sku'] ?? null) ?: strtoupper($product->sku.'-'.($stitch === 'stitched' ? $size : 'UNS')),
                    'stock' => max(0, (int) ($row['stock'] ?? 0)),
                    'price_delta' => max(0, (int) ($row['price_delta'] ?? 0)),
                    'is_active' => $enabled,
                    'sort_order' => $order,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    ProductVariant::query()->create($payload + ['product_id' => $product->id, 'stitch_type' => $stitch, 'size' => $size]);
                }
            }
        }
    }

    /**
     * Saves the color rows in the order they were submitted; a saved color missing from the form was removed there.
     * Bags and past orders only lose the link to a removed color, never its name. Photos are not touched.
     */
    private function syncColors(Product $product, array $data): void
    {
        if (! ($data['has_color_form'] ?? false)) {
            return;   // the section was not part of this request: leave saved colors alone
        }

        $saved = $product->colors()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $kept = [];

        foreach (array_values($data['colors'] ?? []) as $position => $row) {
            $values = [
                'name' => $row['name'],
                'hex_code' => strtoupper($row['hex_code']),
                'stock_qty' => isset($row['stock_qty']) ? (int) $row['stock_qty'] : null,
                'product_image_id' => $row['product_image_id'] ?? null,
                'sort_order' => $position,
            ];

            // Only this product's own colors can be updated; any other id simply becomes a new color here.
            $color = $saved->pull((int) ($row['id'] ?? 0));
            $color ? $color->update($values) : $color = $product->colors()->create($values);
            $kept[] = $color->id;
        }

        $product->colors()->whereNotIn('id', $kept)->delete();
    }

    /** Products referenced by orders are only deactivated (history stays intact); others are removed with their uploads. */
    public function deleteOrDeactivate(Product $product): string
    {
        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);

            return 'deactivated';
        }

        DB::transaction(function () use ($product) {
            $this->images->deleteAllFor($product->load('images'));
            $product->delete();
            $this->catalog->forget();
        });

        return 'deleted';
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'product';
        $slug = $base;
        $i = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
