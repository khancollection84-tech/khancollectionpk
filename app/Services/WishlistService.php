<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Server-side wishlist keyed by product_id + stitch_type + size. */
class WishlistService
{
    private ?Collection $itemsMemo = null;

    public function __construct(private GuestToken $guest, private CartService $cart) {}

    public function wishlist(bool $create = false): ?Wishlist
    {
        $user = Auth::user();

        if ($user) {
            return $create
                ? Wishlist::query()->firstOrCreate(['user_id' => $user->id])
                : Wishlist::query()->where('user_id', $user->id)->first();
        }

        if ($create) {
            return Wishlist::query()->firstOrCreate(['session_token' => $this->guest->get()]);
        }

        $token = $this->guest->peek();

        return $token ? Wishlist::query()->where('session_token', $token)->first() : null;
    }

    /** Raw item rows (memoised per request): used for badge counts and heart states on cards. */
    public function rawItems(): Collection
    {
        if ($this->itemsMemo === null) {
            $wishlist = $this->wishlist();
            $this->itemsMemo = $wishlist ? $wishlist->items()->get(['id', 'product_id', 'stitch_type', 'size']) : collect();
        }

        return $this->itemsMemo;
    }

    public function count(): int
    {
        return $this->rawItems()->count();
    }

    /** @return array<int, int> product ids that have at least one saved variant */
    public function productIds(): array
    {
        return $this->rawItems()->pluck('product_id')->unique()->values()->all();
    }

    public function has(int $productId, string $stitchType, string $size): bool
    {
        return $this->rawItems()->contains(fn ($item) => $item->product_id === $productId && $item->stitch_type === $stitchType && $item->size === $size);
    }

    /**
     * Toggle a wishlist entry.
     * With stitch_type + size: toggles that exact variant (product page).
     * Without them: toggles the whole product (cards) — removes it if saved, otherwise saves the default variant.
     *
     * @return bool true when the product/variant is now saved
     */
    public function toggle(int $productId, ?string $stitchType, ?string $size): bool
    {
        $product = Product::query()->active()->with('variants')->find($productId);

        if (! $product) {
            throw ValidationException::withMessages(['wishlist' => 'This piece is no longer available.']);
        }

        $wishlist = $this->wishlist(true);

        if ($stitchType === null || $size === null) {
            $existing = $wishlist->items()->where('product_id', $productId);

            if ($existing->exists()) {
                $existing->delete();
                $this->itemsMemo = null;

                return false;
            }

            $variant = $product->active_variants->firstWhere(fn (ProductVariant $v) => $v->stock > 0) ?? $product->active_variants->first();

            if (! $variant) {
                throw ValidationException::withMessages(['wishlist' => 'This piece is no longer available.']);
            }

            [$stitchType, $size] = [$variant->stitch_type, $variant->size];
        } elseif (! $this->cart->findVariant($productId, $stitchType, $size)) {
            throw ValidationException::withMessages(['wishlist' => 'This option is no longer available.']);
        }

        $key = ['wishlist_id' => $wishlist->id, 'product_id' => $productId, 'stitch_type' => $stitchType, 'size' => $size];
        $existing = WishlistItem::query()->where($key)->first();
        $this->itemsMemo = null;

        if ($existing) {
            $existing->delete();

            return false;
        }

        WishlistItem::query()->create($key);

        return true;
    }

    public function remove(int $itemId): void
    {
        $wishlist = $this->wishlist();

        WishlistItem::query()->where('wishlist_id', $wishlist?->id ?? 0)->whereKey($itemId)->firstOrFail()->delete();
        $this->itemsMemo = null;
    }

    /** Wishlist entry → bag (then removed from the wishlist). */
    public function moveToCart(int $itemId): void
    {
        $wishlist = $this->wishlist();
        $item = WishlistItem::query()->where('wishlist_id', $wishlist?->id ?? 0)->whereKey($itemId)->firstOrFail();

        $this->cart->add($item->product_id, $item->stitch_type, $item->size, 1);

        $item->delete();
        $this->itemsMemo = null;
    }

    /** Drawer view model (priced from the database; flags sold-out entries). */
    public function lines(): Collection
    {
        $wishlist = $this->wishlist();

        if (! $wishlist) {
            return collect();
        }

        $items = $wishlist->items()->with(['product.images', 'product.variants'])->orderByDesc('id')->get();

        return $items->map(function (WishlistItem $item) {
            $product = $item->product;
            $variant = $product?->variants->first(fn (ProductVariant $v) => $v->stitch_type === $item->stitch_type && $v->size === $item->size);
            $available = $product && $product->is_active && $variant && $variant->is_active && $variant->stock > 0;

            return (object) [
                'id' => $item->id,
                'title' => $product?->title ?? 'Unavailable piece',
                'url' => $product ? route('store.product', $product->slug) : null,
                'image' => $product?->primary_image_url,
                'stitch_type' => $item->stitch_type,
                'size' => $item->size,
                'unit_price' => $available ? $product->price + $variant->price_delta : ($product?->price ?? 0),
                'available' => $available,
            ];
        });
    }

    public function mergeGuestInto(User $user, ?string $guestToken): void
    {
        if (! $guestToken) {
            return;
        }

        $guest = Wishlist::query()->where('session_token', $guestToken)->first();

        if (! $guest) {
            return;
        }

        DB::transaction(function () use ($guest, $user) {
            $target = Wishlist::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guest->items as $item) {
                WishlistItem::query()->firstOrCreate([
                    'wishlist_id' => $target->id, 'product_id' => $item->product_id,
                    'stitch_type' => $item->stitch_type, 'size' => $item->size,
                ]);
            }

            $guest->delete();
        });

        $this->itemsMemo = null;
    }
}
