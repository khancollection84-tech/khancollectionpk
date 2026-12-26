<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddressRequest;
use App\Http\Requests\Storefront\ProfileRequest;
use App\Models\Address;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccountController extends Controller
{
    private const MAX_ADDRESSES = 5;

    public function show(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            return view('storefront.account', ['user' => null]);
        }

        return view('storefront.account', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->orderByDesc('placed_at')->orderByDesc('id')->get(),
            'addresses' => $user->addresses()->orderByDesc('is_default')->orderByDesc('id')->get(),
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        // Another customer's order (or a guest order) looks exactly like a missing one.
        abort_unless(Gate::forUser($request->user())->allows('view', $order), 404);

        return view('storefront.account-order', ['order' => $order->load('items')]);
    }

    public function updateProfile(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->safe()->only(['name', 'phone']));

        return back()->with('status', 'Your profile has been updated.');
    }

    public function storeAddress(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= self::MAX_ADDRESSES) {
            return back()->withErrors(['limit' => 'You can save up to '.self::MAX_ADDRESSES.' delivery addresses.'], 'address');
        }

        $address = new Address($request->validated());
        $address->forceFill(['user_id' => $user->id, 'is_default' => ! $user->addresses()->exists()])->save();

        return back()->with('status', 'Delivery address saved.');
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless(Gate::forUser($request->user())->allows('delete', $address), 404);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->orderByDesc('id')->first()?->update(['is_default' => true]);
        }

        return back()->with('status', 'Delivery address removed.');
    }
}
