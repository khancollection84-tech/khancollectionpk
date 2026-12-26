<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Small cache for the read-only data every storefront page needs (category tree, store settings). Plain arrays only.
 * Admin changes clear it at once; the lifetime is just a safety net for edits made straight in the database.
 */
final class StorefrontCache
{
    public const CATEGORIES = 'storefront.categories';

    public const SETTINGS = 'storefront.settings';

    public static function remember(string $key, Closure $load): array
    {
        return self::store()->remember($key, config('storefront.cache.ttl'), $load);
    }

    /** After the surrounding transaction commits, so no visitor can re-cache the old rows in between. */
    public static function forget(string $key): void
    {
        DB::afterCommit(fn () => self::store()->forget($key));
    }

    private static function store(): Repository
    {
        return Cache::store(config('storefront.cache.store'));
    }
}
