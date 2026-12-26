<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\LoginRequest;
use App\Services\CartService;
use App\Services\GuestToken;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function store(LoginRequest $request, GuestToken $guest, CartService $cart, WishlistService $wishlist): RedirectResponse
    {
        $guestToken = $guest->peek();

        // `is_admin => false` is part of the credential query: an admin signs in at /admin/login only. Here the right admin
        // password fails with the same message as a wrong password, so neither the account nor its role is revealed.
        $ok = Auth::attempt([
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'is_admin' => false,
        ], $request->boolean('remember'));

        if (! $ok) {
            return redirect()->route('store.account')
                ->withErrors(['credentials' => 'These credentials do not match our records.'], 'login')
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();   // new session ID (session-fixation protection)

        $cart->mergeGuestInto($request->user(), $guestToken);
        $wishlist->mergeGuestInto($request->user(), $guestToken);
        $guest->forget();

        $this->discardAdminIntended($request);

        return redirect()->intended(route('store.account'));
    }

    /** A customer must never be sent to an admin URL that an earlier signed-out visit left in the session. */
    private function discardAdminIntended(Request $request): void
    {
        $intended = (string) $request->session()->get('url.intended', '');

        if ($intended === '') {
            return;
        }

        $parts = parse_url($intended);
        $host = $parts['host'] ?? null;
        $path = '/'.ltrim((string) ($parts['path'] ?? '/'), '/');

        // Foreign host → drop it (open-redirect guard); admin path → drop it; otherwise keep the normal intended URL.
        if (($host !== null && strcasecmp($host, $request->getHost()) !== 0) || $path === '/admin' || str_starts_with($path, '/admin/')) {
            $request->session()->forget('url.intended');
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();       // drop the whole session
        $request->session()->regenerateToken();  // fresh CSRF token

        return redirect()->route('store.home');
    }
}
