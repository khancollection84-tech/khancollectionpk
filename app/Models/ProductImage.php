<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'alt', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Uploaded (random-named) files live under products/ on the public disk; seeded demo art is a static `images/...` asset. */
    public function getIsUploadedAttribute(): bool
    {
        return str_starts_with($this->path, config('admin.uploads.directory').'/');
    }

    /** `images/...` paths are static assets in public/; everything else lives on the `public` disk. */
    public function getUrlAttribute(): string
    {
        return str_starts_with($this->path, 'images/')
            ? asset($this->path)
            : Storage::disk('public')->url($this->path);
    }
}
