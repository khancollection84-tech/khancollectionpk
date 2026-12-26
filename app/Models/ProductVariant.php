<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    public const STITCHED = 'stitched';
    public const UNSTITCHED = 'unstitched';

    protected $fillable = [
        'product_id', 'stitch_type', 'size', 'sku', 'stock', 'price_delta', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'price_delta' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Units of this size a shopper can buy: a color with its own stock counts for itself, otherwise the size's stock does. */
    public function availableIn(?ProductColor $color): int
    {
        return $color?->stock_qty ?? $this->stock;
    }

    /** Lines with the same pool draw on the same units (two sizes of one color, or two colors sharing a size's stock). */
    public function stockPool(?ProductColor $color): string
    {
        return $color?->has_own_stock ? 'color:'.$color->id : 'variant:'.$this->id;
    }
}
