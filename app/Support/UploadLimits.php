<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** What this server really accepts: our own limit capped by PHP's upload_max_filesize and post_max_size. */
final class UploadLimits
{
    /** Largest single file in bytes (our config, or PHP's lower limit). */
    public static function perFile(): int
    {
        return (int) min(config('admin.uploads.max_kb') * 1024, UploadedFile::getMaxFilesize());
    }

    /** Largest whole form submission in bytes (0 = unlimited). */
    public static function perSubmit(): int
    {
        return max(0, (int) ini_parse_quantity((string) ini_get('post_max_size')));
    }

    /** "10 MB", "2.5 MB". */
    public static function label(int $bytes): string
    {
        return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.').' MB';
    }

    public static function submitTooLargeMessage(): string
    {
        return 'Those photos together are larger than this server accepts in one go ('.self::label(self::perSubmit()).'). Nothing was saved. Upload fewer photos at a time.';
    }
}
