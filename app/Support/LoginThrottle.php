<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Sign-in limit shared by the customer and admin forms: 5 tries a minute per email + IP, then a red message with the wait time. */
final class LoginThrottle
{
    private const PER_MINUTE = 5;

    public static function limit(Request $request, string $form, string $formRoute, string $errorBag = 'default'): Limit
    {
        // Lowercased and without accents: the database treats "Ádmin@…" and "admin@…" as the same email, so the limiter must too.
        $email = is_string($request->input('email')) ? Str::transliterate(Str::lower($request->input('email'))) : '';

        return Limit::perMinute(self::PER_MINUTE)
            ->by($form.'|'.$email.'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => self::lockedOut($request, $headers, $formRoute, $errorBag));
    }

    private static function lockedOut(Request $request, array $headers, string $formRoute, string $errorBag): Response
    {
        $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
        $message = "Too many sign-in attempts. Please try again in {$seconds} ".Str::plural('second', $seconds).'.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 429, $headers)
            : redirect()->route($formRoute)->withErrors(['credentials' => $message], $errorBag)->withInput($request->only('email'));
    }
}
