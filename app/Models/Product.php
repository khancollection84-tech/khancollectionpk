<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $fillable = [
        'sku', 'slug', 'title', 'subtitle', 'description', 'fabric',
        'price', 'compare_at_price', 'badge', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Optional swatches; empty for a product that is not sold by color. */
    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
    }

    public function getIsOnSaleAttribute(): bool
    {
        return $this->compare_at_price !== null && $this->compare_at_price > $this->price;
    }

    /** Active variants (uses the eager-loaded relation; never queries per product). */
    public function getActiveVariantsAttribute(): Collection
    {
        return $this->variants->where('is_active', true)->values();
    }

    /** Unique display sizes in order, e.g. XS S M L XL or "Unstitched". */
    public function getSizesAttribute(): array
    {
        return $this->active_variants->pluck('size')->unique()->values()->all();
    }

    public function getHasStockAttribute(): bool
    {
        return $this->colors->isEmpty()
            ? $this->active_variants->contains(fn (ProductVariant $variant) => $variant->stock > 0)
            : $this->colors->contains(fn (ProductColor $color) => $this->colorHasStock($color));
    }

    /** Can this color be bought in at least one active size? */
    public function colorHasStock(ProductColor $color): bool
    {
        return $this->active_variants->contains(fn (ProductVariant $variant) => $variant->availableIn($color) > 0);
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        return $this->images->get(0)?->url;
    }

    /** Hover image; falls back to the primary when only one photo exists. */
    public function getSecondaryImageUrlAttribute(): ?string
    {
        return ($this->images->get(1) ?? $this->images->get(0))?->url;
    }
}
