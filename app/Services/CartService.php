<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Server-side cart keyed by product_id + stitch_type + size (+ color, for a product sold by color).
 * Prices and stock ALWAYS come from the database — the browser only says "which variant, how many".
 */
class CartService
{
    public const MAX_PER_LINE = 10;

    private ?array $countMemo = null;

    public function __construct(private GuestToken $guest) {}

    /** Active cart for the current visitor (customer cart if signed in, otherwise the guest-token cart). */
    public function cart(bool $create = false): ?Cart
    {
        $user = Auth::user();

        if ($user) {
            return $create
                ? Cart::query()->firstOrCreate(['user_id' => $user->id])
                : Cart::query()->where('user_id', $user->id)->first();
        }

        if ($create) {
            return Cart::query()->firstOrCreate(['session_token' => $this->guest->get()]);
        }

        $token = $this->guest->peek();

        return $token ? Cart::query()->where('session_token', $token)->first() : null;
    }

    /** Header badge count (sum of quantities), memoised per visitor: every storefront partial asks for it. */
    public function count(): int
    {
        $visitor = Auth::id() !== null ? 'user:'.Auth::id() : 'guest:'.$this->guest->peek();

        return $this->countMemo[$visitor] ??= (int) (($cart = $this->cart())
            ? CartItem::query()->where('cart_id', $cart->id)->sum('quantity')
            : 0);
    }

    public function add(int $productId, string $stitchType, string $size, int $quantity = 1, ?int $colorId = null): void
    {
        $variant = $this->findVariant($productId, $stitchType, $size);

        if (! $variant) {
            throw ValidationException::withMessages(['cart' => 'This option is no longer available.']);
        }

        $color = $this->chosenColor($productId, $colorId);

        if ($variant->availableIn($color) < 1) {
            throw ValidationException::withMessages(['cart' => $color?->has_own_stock ? 'Sorry, this color is out of stock.' : 'Sorry, this size is sold out.']);
        }

        DB::transaction(function () use ($variant, $color, $quantity) {
            $cart = $this->cart(true);
            $line = $this->lineKey($cart, $variant, $color);
            $item = CartItem::query()->where($line)->lockForUpdate()->first();
            $wanted = ($item?->quantity ?? 0) + $quantity;

            $this->assertRoom($cart, $variant, $color, $wanted, $item);

            if ($item) {
                $item->update(['quantity' => $wanted]);
            } else {
                CartItem::query()->create($line + ['product_color_id' => $color?->id, 'color_name' => $color?->name, 'quantity' => $wanted]);
            }
        });

        $this->countMemo = null;
    }

    public function setQuantity(int $itemId, int $quantity): void
    {
        $item = $this->ownedItem($itemId);

        if ($quantity < 1) {
            $item->delete();
            $this->countMemo = null;

            return;
        }

        $variant = $this->findVariant($item->product_id, $item->stitch_type, $item->size);
        $color = $item->color_key ? ProductColor::query()->find($item->product_color_id) : null;

        if (! $variant || ($item->color_key && ! $color) || $variant->availableIn($color) < 1) {
            throw ValidationException::withMessages(['cart' => 'This piece is no longer available. Please remove it from your bag.']);
        }

        $this->assertRoom($item->cart, $variant, $color, $quantity, $item);

        $item->update(['quantity' => $quantity]);
        $this->countMemo = null;
    }

    public function remove(int $itemId): void
    {
        $this->ownedItem($itemId)->delete();
        $this->countMemo = null;
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $this->countMemo = null;
    }

    /**
     * Priced view of the bag, derived entirely from the database.
     *
     * @return array{lines: Collection, count: int, subtotal: int, shipping: int, total: int, has_unavailable: bool, free_remaining: int, threshold: int}
     */
    public function summary(): array
    {
        $store = StoreSetting::current();
        $cart = $this->cart();
        $lines = collect();

        if ($cart) {
            $items = $cart->items()->with(['product.images', 'product.colors'])->orderBy('id')->get();
            $variants = $this->variantsFor($items);
            $free = [];   // units left per stock pool, shared by the lines that draw on it

            $lines = $items->map(function (CartItem $item) use ($variants, &$free) {
                $product = $item->product;
                $variant = $variants[$this->key($item->product_id, $item->stitch_type, $item->size)] ?? null;
                $color = $product?->colors->firstWhere('id', $item->product_color_id);
                $needsColor = $product && ! $item->color_key && $product->colors->isNotEmpty();
                $pool = $variant?->stockPool($color);
                $stock = $variant ? ($free[$pool] ??= $variant->availableIn($color)) : 0;

                $available = $product && $product->is_active && $variant && $variant->is_active && $stock > 0
                    && ! $needsColor && (! $item->color_key || $color);
                $quantity = $available ? min($item->quantity, $stock, self::MAX_PER_LINE) : $item->quantity;
                $unit = $available ? $product->price + $variant->price_delta : 0;

                if ($available) {
                    $free[$pool] -= $quantity;
                }

                return (object) [
                    'id' => $item->id,
                    'product' => $product,
                    'title' => $product?->title ?? 'Unavailable piece',
                    'url' => $product ? route('store.product', $product->slug) : null,
                    'image' => $product?->images->firstWhere('id', $color?->product_image_id)?->url ?? $product?->primary_image_url,
                    'stitch_type' => $item->stitch_type,
                    'size' => $item->size,
                    'color_name' => $color?->name ?? $item->color_name,
                    'needs_color' => $needsColor,
                    'quantity' => $quantity,
                    'stored_quantity' => $item->quantity,
                    'pool' => $pool,
                    'unit_price' => $unit,
                    'line_total' => $unit * $quantity,
                    'available' => $available,
                ];
            });

            // Room to grow is only known once every line has taken its share.
            $lines->each(fn ($line) => $line->max = $line->available ? min($line->quantity + $free[$line->pool], self::MAX_PER_LINE) : 0);
        }

        $subtotal = (int) $lines->where('available', true)->sum('line_total');
        $shipping = $store->shippingFor($subtotal);

        return [
            'lines' => $lines,
            'count' => (int) $lines->sum('stored_quantity'),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'has_unavailable' => $lines->contains(fn ($line) => ! $line->available),
            'free_remaining' => max(0, $store->free_shipping_threshold - $subtotal),
            'threshold' => $store->free_shipping_threshold,
        ];
    }

    /** On login: fold the guest bag into the customer's bag (same key adds up, capped to stock), then drop the guest rows. */
    public function mergeGuestInto(User $user, ?string $guestToken): void
    {
        if (! $guestToken) {
            return;
        }

        $guestCart = Cart::query()->where('session_token', $guestToken)->first();

        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user) {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items as $guestItem) {
                $variant = $this->findVariant($guestItem->product_id, $guestItem->stitch_type, $guestItem->size);
                $color = $guestItem->color_key ? ProductColor::query()->find($guestItem->product_color_id) : null;

                if (! $variant || ($guestItem->color_key && ! $color)) {
                    continue;
                }

                $line = $this->lineKey($userCart, $variant, $color);
                $existing = CartItem::query()->where($line)->first();
                $limit = min($variant->availableIn($color) - $this->heldByOtherLines($userCart, $variant, $color, $existing), self::MAX_PER_LINE);
                $quantity = min($limit, ($existing?->quantity ?? 0) + $guestItem->quantity);

                if ($quantity < 1) {
                    continue;
                }

                if ($existing) {
                    $existing->update(['quantity' => $quantity]);
                } else {
                    CartItem::query()->create($line + ['product_color_id' => $color?->id, 'color_name' => $color?->name, 'quantity' => $quantity]);
                }
            }

            $guestCart->delete();
        });

        $this->countMemo = null;
    }

    /** Active variant of an active product (is_active exists on both tables), or null. */
    public function findVariant(int $productId, string $stitchType, string $size): ?ProductVariant
    {
        return ProductVariant::query()
            ->where(['product_id' => $productId, 'stitch_type' => $stitchType, 'size' => $size, 'is_active' => true])
            ->whereHas('product', fn (Builder $query) => $query->where('is_active', true))
            ->first();
    }

    /** The color for a new line: compulsory (and one of the product's own) when the product has colors, null when it has none. */
    private function chosenColor(int $productId, ?int $colorId): ?ProductColor
    {
        $colors = ProductColor::query()->where('product_id', $productId)->get();

        if ($colors->isEmpty() && $colorId === null) {
            return null;
        }

        return $colors->find($colorId) ?? throw ValidationException::withMessages([
            'cart' => $colorId === null
                ? 'This piece comes in different colors. Please open it and choose one.'
                : 'This color is no longer available. Please refresh the page and choose again.',
        ]);
    }

    /** What makes two bag lines the same line. */
    private function lineKey(Cart $cart, ProductVariant $variant, ?ProductColor $color): array
    {
        return [
            'cart_id' => $cart->id, 'product_id' => $variant->product_id, 'stitch_type' => $variant->stitch_type,
            'size' => $variant->size, 'color_key' => $color?->id ?? 0,
        ];
    }

    private function assertRoom(Cart $cart, ProductVariant $variant, ?ProductColor $color, int $wanted, ?CartItem $item): void
    {
        $stock = $variant->availableIn($color);
        $elsewhere = $this->heldByOtherLines($cart, $variant, $color, $item);

        if ($wanted <= min($stock - $elsewhere, self::MAX_PER_LINE)) {
            return;
        }

        throw ValidationException::withMessages([
            'cart' => $stock - $elsewhere > self::MAX_PER_LINE
                ? 'You can order up to '.self::MAX_PER_LINE.' of the same piece.'
                : 'Only '.$stock.' left in this '.($color?->has_own_stock ? 'color' : 'size').($elsewhere > 0 ? ', including what is already in your bag.' : '.'),
        ]);
    }

    /** Units other lines of this bag already take from the same stock. Only possible for a product sold by color. */
    private function heldByOtherLines(Cart $cart, ProductVariant $variant, ?ProductColor $color, ?CartItem $item): int
    {
        if ($color === null) {
            return 0;
        }

        $lines = CartItem::query()->where(['cart_id' => $cart->id, 'product_id' => $variant->product_id])->whereKeyNot($item?->id ?? 0);

        if ($color->has_own_stock) {
            $lines->where('product_color_id', $color->id);
        } else {
            $lines->where(['stitch_type' => $variant->stitch_type, 'size' => $variant->size])
                ->whereIn('product_color_id', ProductColor::query()->select('id')->where('product_id', $variant->product_id)->whereNull('stock_qty'));
        }

        return (int) $lines->sum('quantity');
    }

    private function ownedItem(int $itemId): CartItem
    {
        $cart = $this->cart();

        // Items from another visitor's cart simply "do not exist" (no IDOR).
        return CartItem::query()->where('cart_id', $cart?->id ?? 0)->whereKey($itemId)->firstOrFail();
    }

    /** One query for every variant referenced by the given lines. */
    private function variantsFor(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        $variants = ProductVariant::query()
            ->whereIn('product_id', $items->pluck('product_id')->unique())
            ->get();

        return $variants->keyBy(fn (ProductVariant $variant) => $this->key($variant->product_id, $variant->stitch_type, $variant->size))->all();
    }

    private function key(int $productId, string $stitchType, string $size): string
    {
        return $productId.'|'.$stitchType.'|'.$size;
    }
}
