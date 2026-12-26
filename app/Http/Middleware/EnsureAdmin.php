<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Guards every /admin route (except login): guests → /admin/login, signed-in non-admins → 403. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        // Re-verify the role straight from the database on EVERY request (never trust cached/session state).
        abort_unless(User::query()->whereKey($user->getKey())->where('is_admin', true)->exists(), 403);

        return $next($request);
    }
}
