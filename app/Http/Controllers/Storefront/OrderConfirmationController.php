<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderConfirmationController extends Controller
{
    public function __invoke(Request $request, Order $order): View
    {
        $placedHere = in_array($order->order_code, (array) $request->session()->get('placed_order_codes', []), true);
        $owner = $request->user() && $order->user_id === $request->user()->id;

        // Everyone else (including guessed codes) gets a plain 404.
        abort_unless($placedHere || $owner, 404);

        return view('storefront.order-confirmation', ['order' => $order->load('items')]);
    }
}
