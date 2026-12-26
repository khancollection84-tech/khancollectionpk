<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/** Random per-browser token (kept in the server-side session) that ties guest carts/wishlists to a visitor. */
class GuestToken
{
    private const KEY = 'kc_guest_token';

    public function __construct(private Session $session) {}

    public function get(): string
    {
        if (! $this->session->has(self::KEY)) {
            $this->session->put(self::KEY, Str::random(40));
        }

        return $this->session->get(self::KEY);
    }

    /** Existing token without creating one (so empty visitors never get a DB row). */
    public function peek(): ?string
    {
        return $this->session->get(self::KEY);
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
