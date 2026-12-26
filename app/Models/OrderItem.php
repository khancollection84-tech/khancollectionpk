<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'title', 'sku', 'image_path',
        'stitch_type', 'size', 'unit_price', 'quantity', 'line_total',
        'product_color_id', 'color_name', 'from_color_stock',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'integer', 'line_total' => 'integer', 'from_color_stock' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The live swatch (for its dot); null once the color is deleted. `color_name` keeps the name either way. */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return str_starts_with($this->image_path, 'images/')
            ? asset($this->image_path)
            : \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path);
    }
}
