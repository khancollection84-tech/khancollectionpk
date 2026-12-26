<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart, private OrderService $orders) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $address = $user?->addresses()->orderByDesc('is_default')->orderByDesc('id')->first();

        return view('storefront.checkout', [
            'cart' => $this->cart->summary(),
            'prefill' => [
                'customer_name' => $address?->recipient_name ?? $user?->name,
                'phone' => $address?->phone ?? $user?->phone,
                'email' => $user?->email,
                'city' => $address?->city,
                'area' => $address?->area,
                'address' => $address?->address,
            ],
        ]);
    }

    public function place(PlaceOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->place($request->customer(), $request->user());

        // Persistent (not single-use flash) so a mobile refresh of the confirmation page keeps working.
        $request->session()->push('placed_order_codes', $order->order_code);

        return redirect()->route('store.order.confirmation', $order);
    }
}
