<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\RegisterRequest;
use App\Models\User;
use App\Services\CartService;
use App\Services\GuestToken;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function store(RegisterRequest $request, GuestToken $guest, CartService $cart, WishlistService $wishlist): RedirectResponse
    {
        $guestToken = $guest->peek();

        // Whitelisted fields only; `is_admin` cannot be supplied (not fillable) — there is no public admin signup.
        $user = User::query()->create($request->safe()->only(['name', 'email', 'phone', 'password']));

        Auth::login($user);
        $request->session()->regenerate();

        $cart->mergeGuestInto($user, $guestToken);
        $wishlist->mergeGuestInto($user, $guestToken);
        $guest->forget();

        return redirect()->route('store.account')->with('status', 'Welcome to Khan Collection.');
    }
}
