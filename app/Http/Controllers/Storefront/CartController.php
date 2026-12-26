<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CartItemRequest;
use App\Http\Requests\Storefront\CartQuantityRequest;
use App\Services\CartService;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;

/** JSON endpoints behind the bag drawer, product pages and checkout summary. */
class CartController extends Controller
{
    public function __construct(private CartService $cart, private WishlistService $wishlist) {}

    public function show(): JsonResponse
    {
        return $this->state();
    }

    public function add(CartItemRequest $request): JsonResponse
    {
        $this->cart->add(
            $request->integer('product_id'), $request->string('stitch_type')->toString(), $request->string('size')->toString(),
            $request->integer('quantity', 1), $request->filled('product_color_id') ? $request->integer('product_color_id') : null,
        );

        return $this->state('Added to your bag');
    }

    public function update(CartQuantityRequest $request, int $item): JsonResponse
    {
        $this->cart->setQuantity($item, $request->integer('quantity'));

        return $this->state();
    }

    public function remove(int $item): JsonResponse
    {
        $this->cart->remove($item);

        return $this->state('Removed from your bag');
    }

    private function state(?string $message = null): JsonResponse
    {
        $summary = $this->cart->summary();

        return response()->json([
            'message' => $message,
            'cart_count' => $summary['count'],
            'wishlist_count' => $this->wishlist->count(),
            'html' => view('partials.storefront.cart-body', ['cart' => $summary])->render(),
        ]);
    }
}
