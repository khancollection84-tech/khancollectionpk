<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\WishlistToggleRequest;
use App\Services\CartService;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlist, private CartService $cart) {}

    public function show(): JsonResponse
    {
        return $this->state();
    }

    public function toggle(WishlistToggleRequest $request): JsonResponse
    {
        $saved = $this->wishlist->toggle(
            $request->integer('product_id'),
            $request->filled('stitch_type') ? $request->string('stitch_type')->toString() : null,
            $request->filled('size') ? $request->string('size')->toString() : null,
        );

        return $this->state($saved ? 'Saved to your wishlist' : 'Removed from your wishlist', $saved);
    }

    public function remove(int $item): JsonResponse
    {
        $this->wishlist->remove($item);

        return $this->state('Removed from your wishlist');
    }

    public function moveToCart(int $item): JsonResponse
    {
        $this->wishlist->moveToCart($item);

        return $this->state('Moved to your bag');
    }

    private function state(?string $message = null, ?bool $saved = null): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'saved' => $saved,
            'cart_count' => $this->cart->count(),
            'wishlist_count' => $this->wishlist->count(),
            'product_ids' => $this->wishlist->productIds(),
            'html' => view('partials.storefront.wishlist-body', ['lines' => $this->wishlist->lines()])->render(),
        ]);
    }
}
