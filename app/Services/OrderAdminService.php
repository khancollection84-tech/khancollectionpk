<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Safe order status transitions + stock restore on cancel (transactional, row-locked, double-restore guarded). */
class OrderAdminService
{
    /** Allowed moves. delivered / cancelled are final. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['dispatched', 'cancelled'],
        'dispatched' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function allowedFrom(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function transition(int $orderId, string $to, bool $restoreStock = true): Order
    {
        return DB::transaction(function () use ($orderId, $to, $restoreStock) {
            // Lock the order first: two admins (or two tabs) cancelling at once serialise here.
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            if (! in_array($to, $this->allowedFrom($order->status), true)) {
                throw ValidationException::withMessages([
                    'status' => "An order that is {$order->status} cannot be changed to {$to}.",
                ]);
            }

            $order->status = $to;

            if ($to === 'cancelled') {
                $order->cancelled_at = now();

                if ($restoreStock && $order->stock_restored_at === null) {
                    $this->restoreStock($order);
                    $order->stock_restored_at = now();
                }
            }

            $order->save();

            return $order;
        });
    }

    private function restoreStock(Order $order): void
    {
        $items = $order->items()->whereNotNull('variant_id')->orderBy('variant_id')->get();

        // Lock the variant rows in id order (same order checkout uses) to avoid deadlocks.
        ProductVariant::query()->whereIn('id', $items->pluck('variant_id'))->orderBy('id')->lockForUpdate()->get();
        $colorIds = $items->pluck('product_color_id')->filter()->unique();
        $colors = $colorIds->isEmpty() ? collect() : ProductColor::query()->whereIn('id', $colorIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($items as $item) {
            $color = $colors->get($item->product_color_id);

            if ($color?->has_own_stock) {
                ProductColor::query()->whereKey($color->id)->increment('stock_qty', $item->quantity);
            } elseif ($color || ! $item->from_color_stock) {
                ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
            }
            // Otherwise the units came from a color that has since been deleted: main stock never lost them.
        }
    }
}
