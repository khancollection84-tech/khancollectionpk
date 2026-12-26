<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** PKT helpers: timestamps are stored in UTC and shown in Asia/Karachi. */
class Pkt
{
    public static function fmt(?CarbonInterface $date, string $format = 'd M Y, h:i A'): string
    {
        return $date ? $date->copy()->timezone(config('admin.timezone'))->format($format) : '—';
    }

    /** Start of a PKT day (from "Y-m-d" or now) expressed in UTC. */
    public static function startOfDayUtc(?string $ymd = null): Carbon
    {
        return Carbon::parse($ymd ?: 'now', config('admin.timezone'))->startOfDay()->utc();
    }

    public static function endOfDayUtc(?string $ymd = null): Carbon
    {
        return Carbon::parse($ymd ?: 'now', config('admin.timezone'))->endOfDay()->utc();
    }

    public static function today(): string
    {
        return Carbon::now(config('admin.timezone'))->toDateString();
    }
}
