<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wishlist extends Model
{
    protected $fillable = ['user_id', 'session_token'];

    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }
}
