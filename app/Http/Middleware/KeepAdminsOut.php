<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admins look at the storefront but never act as a customer. Guests and customers pass straight through.
 *   no-admin          bag, wishlist, checkout: refused (JSON 403, or back to the panel with the reason)
 *   no-admin:account  customer account pages: sent to the panel
 */
class KeepAdminsOut
{
    public const MESSAGE = 'Admin accounts cannot place orders or use shopping bag/wishlist.';

    public function handle(Request $request, Closure $next, string $area = 'shop'): Response
    {
        if (! $request->user()?->is_admin) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MESSAGE], 403);
        }

        $redirect = redirect()->route('admin.dashboard');

        return $area === 'account' ? $redirect : $redirect->withErrors(['shopping' => self::MESSAGE]);
    }
}
