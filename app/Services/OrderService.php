<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the server-side bag into a COD order.
 * Prices, shipping and totals are recomputed here from the database inside a transaction that
 * row-locks every involved variant and color (lockForUpdate) so stock cannot go negative or oversell.
 */
class OrderService
{
    /** Unambiguous uppercase alphanumerics: no 0/O or 1/I. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private CartService $cart) {}

    /**
     * @param  array{customer_name:string, phone:string, email?:?string, city:string, area:string, address:string, notes?:?string}  $customer
     */
    public function place(array $customer, ?User $user): Order
    {
        return DB::transaction(function () use ($customer, $user) {
            $cart = $this->cart->cart();
            $items = $cart ? $cart->items()->with(['product.images', 'product.colors'])->orderBy('id')->get() : collect();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your bag is empty.']);
            }

            $variants = $this->lockVariants($items);
            $colors = $this->lockColors($items);
            $free = [];   // units left per stock pool, shared by the lines that draw on it
            $problems = [];
            $lines = [];

            foreach ($items as $item) {
                $variant = $variants[$item->product_id.'|'.$item->stitch_type.'|'.$item->size] ?? null;
                $color = $colors[$item->product_color_id] ?? null;
                $colorName = $color?->name ?? $item->color_name;
                $title = ($item->product?->title ?? 'A piece in your bag').' ('.$item->size.($colorName ? ', '.$colorName : '').')';
                // A color that was deleted, or a product that got its colors after this line was added.
                $colorGone = $item->color_key ? ! $color : (bool) $item->product?->colors->isNotEmpty();

                if (! $item->product || ! $item->product->is_active || ! $variant || ! $variant->is_active || $colorGone) {
                    $problems[] = $title.' is no longer available.';

                    continue;
                }

                $pool = $variant->stockPool($color);
                $stock = $free[$pool] ??= $variant->availableIn($color);

                if ($stock < 1) {
                    $problems[] = $title.' just sold out.';
                } elseif ($stock < $item->quantity) {
                    $problems[] = 'Only '.$stock.' left of '.$title.'.';
                } else {
                    $free[$pool] -= $item->quantity;
                    $unit = $item->product->price + $variant->price_delta;
                    $lines[] = [$item, $variant, $unit, $color];
                }
            }

            if ($problems) {
                throw ValidationException::withMessages(['cart' => implode(' ', $problems).' Please update your bag.']);
            }

            $subtotal = array_sum(array_map(fn ($line) => $line[2] * $line[0]->quantity, $lines));
            $shipping = StoreSetting::stored()->shippingFor($subtotal);

            $order = new Order(collect($customer)->only((new Order)->getFillable())->all());
            $order->forceFill([
                'order_code' => $this->uniqueCode(),
                'user_id' => $user?->id,
                'status' => 'pending',
                'payment_method' => 'cod',
                'phone_normalized' => Phone::normalize($customer['phone']),
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping,
                'total' => $subtotal + $shipping,
                'placed_at' => now(),
            ])->save();

            foreach ($lines as [$item, $variant, $unit, $color]) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $variant->id,
                    'title' => $item->product->title,
                    'sku' => $variant->sku,
                    'image_path' => ($item->product->images->firstWhere('id', $color?->product_image_id) ?? $item->product->images->sortBy('sort_order')->first())?->path,
                    'stitch_type' => $variant->stitch_type,
                    'size' => $variant->size,
                    'product_color_id' => $color?->id,
                    'color_name' => $color?->name,
                    'from_color_stock' => (bool) $color?->has_own_stock,
                    'unit_price' => $unit,
                    'quantity' => $item->quantity,
                    'line_total' => $unit * $item->quantity,
                ]);

                // Row is locked; the guard keeps stock from ever going below zero even so.
                $affected = $color?->has_own_stock
                    ? ProductColor::query()->whereKey($color->id)->where('stock_qty', '>=', $item->quantity)->decrement('stock_qty', $item->quantity)
                    : ProductVariant::query()->whereKey($variant->id)->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity);

                if ($affected !== 1) {
                    throw ValidationException::withMessages(['cart' => 'Stock changed while placing your order. Please review your bag.']);
                }
            }

            $this->cart->clear($cart);

            return $order;
        });
    }

    /** Variants for every cart line, locked FOR UPDATE in a stable (id) order to avoid deadlocks. */
    private function lockVariants($items): array
    {
        $query = ProductVariant::query();

        foreach ($items as $item) {
            $query->orWhere(fn ($q) => $q->where(['product_id' => $item->product_id, 'stitch_type' => $item->stitch_type, 'size' => $item->size]));
        }

        return $query->orderBy('id')->lockForUpdate()->get()
            ->keyBy(fn (ProductVariant $v) => $v->product_id.'|'.$v->stitch_type.'|'.$v->size)
            ->all();
    }

    /** The chosen colors, locked after the variants and in id order (OrderAdminService locks the same way). */
    private function lockColors($items): array
    {
        $ids = $items->pluck('product_color_id')->filter()->unique();

        return $ids->isEmpty() ? [] : ProductColor::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }

    private function uniqueCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'KC-';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }

            if (! Order::query()->where('order_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Could not allocate an order code.');
    }
}
