<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'stitch_type', 'size', 'product_color_id', 'color_name', 'color_key', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'product_color_id' => 'integer', 'color_key' => 'integer'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
