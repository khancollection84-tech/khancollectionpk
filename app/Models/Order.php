<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'];

    /**
     * Only customer-supplied delivery details are mass assignable.
     * order_code, user_id, status, payment_method, phone_normalized and all money columns are
     * set explicitly by OrderService (forceFill) and can never come from a request.
     */
    protected $fillable = ['customer_name', 'phone', 'email', 'city', 'area', 'address', 'notes'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'shipping_fee' => 'integer',
            'total' => 'integer',
            'placed_at' => 'datetime',
            'admin_read_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCounted($query)
    {
        // Revenue rule: cancelled orders never count towards sales figures.
        return $query->where('status', '!=', 'cancelled');
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status);
    }
}
