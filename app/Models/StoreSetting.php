<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class StoreSetting extends Model
{
    protected $fillable = [
        'store_name', 'whatsapp_number', 'support_email', 'announcement_text',
        'free_shipping_threshold', 'flat_shipping_fee',
        // Deferred (final stage) — stored only, never read or sent in Phase 2.
        'meta_pixel_id', 'meta_capi_access_token', 'meta_test_event_code',
        'tiktok_pixel_id', 'tiktok_events_api_token', 'tiktok_test_event_code',
    ];

    protected function casts(): array
    {
        return [
            'free_shipping_threshold' => 'integer',
            'flat_shipping_fee' => 'integer',
            'meta_capi_access_token' => 'encrypted',
            'tiktok_events_api_token' => 'encrypted',
        ];
    }

    private static ?self $memo = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetMemo());
        static::deleted(fn () => static::forgetMemo());
    }

    /** Settings for display (cached; read once per request). The encrypted tokens are never part of the cache. */
    public static function current(): self
    {
        return static::$memo ??= (new static)->newFromBuilder(StorefrontCache::remember(
            StorefrontCache::SETTINGS,
            fn () => Arr::except(static::stored()->getAttributes(), ['meta_capi_access_token', 'tiktok_events_api_token']),
        ));
    }

    /** The live row, straight from the database (created on first use): for editing it and for charging an order. */
    public static function stored(): self
    {
        return static::query()->firstOrCreate([], [
            'store_name' => 'KHAN COLLECTION',
            'free_shipping_threshold' => 5000,
            'flat_shipping_fee' => 250,
        ]);
    }

    public static function forgetMemo(): void
    {
        static::$memo = null;
        StorefrontCache::forget(StorefrontCache::SETTINGS);
    }

    /** Shipping for a given subtotal: free at/above the threshold, flat fee below, zero for an empty bag. */
    public function shippingFor(int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        return $subtotal >= $this->free_shipping_threshold ? 0 : $this->flat_shipping_fee;
    }

    /** UI-safe preview of an encrypted secret: never the value itself, only its last 4 characters. */
    public static function mask(?string $secret): ?string
    {
        if ($secret === null || $secret === '') {
            return null;
        }

        return '••••••••'.substr($secret, -4);
    }

    public function getWhatsappUrlAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);

        // Local Pakistani format (0336 6124555) → international (92336…) so wa.me opens the right chat.
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '92'.substr($digits, 1);
        }

        return $digits !== '' ? 'https://wa.me/'.$digits : '#';
    }

    /** Marquee segments: only the free-shipping line, built from the live threshold in settings. */
    public function getAnnouncementItemsAttribute(): array
    {
        return ['FREE SHIPPING ON '.config('storefront.shipping.currency').' '.number_format($this->free_shipping_threshold).' & ABOVE'];
    }

    /** Plain-text version of the bar (admin preview). */
    public function getAnnouncementAttribute(): string
    {
        return implode(' • ', $this->announcement_items);
    }
}
