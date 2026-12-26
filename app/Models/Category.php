<?php

namespace App\Models;

use App\Services\CatalogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    public const TYPE_GROUP = 'group';
    public const TYPE_COLLECTION = 'collection';
    public const TYPE_SEASON = 'season';
    public const TYPE_STYLE = 'style';

    /** Slugs the storefront filters, header tabs and tile highlighting depend on — never editable or deletable. */
    public const LOCKED_SLUGS = ['women', 'men', 'winter', 'summer'];

    /**
     * Root categories that products never get tagged with by hand: they are filled in automatically on save
     * (winter / summer from the season branch, stitched / unstitched from the product's variants).
     */
    public const SYNCED_ROOTS = ['winter', 'summer', 'stitched', 'unstitched'];

    /** Never usable as a category slug (virtual collection and system paths). */
    public const RESERVED_SLUGS = ['all', 'admin', 'cart', 'checkout', 'account', 'login', 'logout', 'register', 'order', 'orders', 'wishlist', 'search', 'contact', 'track-order', 'storage', 'build', 'images', 'api', 'new', 'create'];

    protected $fillable = [
        'parent_id', 'type', 'slug', 'name', 'title', 'subtitle', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Any write, from the panel or elsewhere, refreshes the cached storefront navigation. */
    protected static function booted(): void
    {
        static::saved(fn () => app(CatalogService::class)->forget());
        static::deleted(fn () => app(CatalogService::class)->forget());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function redirects(): HasMany
    {
        return $this->hasMany(CategoryRedirect::class);
    }

    public function isStructural(): bool
    {
        return in_array($this->slug, self::LOCKED_SLUGS, true);
    }

    /** 'winter' / 'summer' for a season node such as women-winter or men-summer, otherwise null. */
    public static function seasonRootSlug(string $slug): ?string
    {
        foreach (['winter', 'summer'] as $season) {
            if ($slug === $season || str_ends_with($slug, '-'.$season)) {
                return $season;
            }
        }

        return null;
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
