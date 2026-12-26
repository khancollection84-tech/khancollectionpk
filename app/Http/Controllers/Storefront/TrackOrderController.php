<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\TrackOrderRequest;
use App\Models\Order;
use App\Support\Phone;
use Illuminate\Contracts\View\View;

class TrackOrderController extends Controller
{
    public function show(): View
    {
        return view('storefront.track-order', ['order' => null]);
    }

    public function lookup(TrackOrderRequest $request): View
    {
        $code = strtoupper(trim($request->string('order_code')->toString()));
        $code = str_starts_with($code, 'KC-') ? $code : 'KC-'.ltrim($code, '#');
        $contact = trim($request->string('contact')->toString());

        $order = Order::query()->where('order_code', $code)->first();

        $matches = $order && (
            (str_contains($contact, '@') && strcasecmp((string) $order->email, $contact) === 0)
            || (Phone::normalize($contact) !== null && hash_equals($order->phone_normalized, Phone::normalize($contact)))
        );

        // One generic answer for every miss: wrong code, wrong phone/email, or both.
        return view('storefront.track-order', [
            'order' => $matches ? $order->load('items') : null,
            'searched' => true,
        ]);
    }
}
