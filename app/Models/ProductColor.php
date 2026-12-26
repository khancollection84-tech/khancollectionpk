<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One swatch of a product. `stock_qty` null = the color shares the size's stock; a number = the color has its own. */
class ProductColor extends Model
{
    protected $fillable = ['product_id', 'name', 'hex_code', 'product_image_id', 'stock_qty', 'sort_order'];

    protected function casts(): array
    {
        return ['product_image_id' => 'integer', 'stock_qty' => 'integer', 'sort_order' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    public function getHasOwnStockAttribute(): bool
    {
        return $this->stock_qty !== null;
    }
}
