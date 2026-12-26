<?php

namespace App\Rules;

use App\Support\UploadLimits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * One precise message per rejected product photo: always names the file, and gives its real pixel size when it is too small.
 * Type is sniffed from the content (never the browser's claim) and must agree with the extension, so SVG/PHP/renamed files fail.
 */
class ProductPhoto implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('One of the uploads is not a file. Please choose the photos again.');

            return;
        }

        if ($problem = self::problem($value)) {
            $fail($problem);
        }
    }

    public static function name(UploadedFile $file): string
    {
        return Str::limit($file->getClientOriginalName() ?: 'Photo', 60);
    }

    private static function problem(UploadedFile $file): ?string
    {
        $u = config('admin.uploads');
        $name = self::name($file);
        $path = $file->getRealPath();

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($mime, $u['mimes'], true) || ! in_array($extension, $u['extensions'], true)) {
            return "{$name} is not a JPG, PNG or WebP photo.";
        }

        $expected = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']][$mime];
        if (! in_array($extension, $expected, true)) {
            return "{$name} is really a ".strtoupper($expected[0]).' file. Rename it to end in .'.$expected[0].' or export it again.';
        }

        if ($file->getSize() > $u['max_kb'] * 1024) {
            return "{$name} is ".UploadLimits::label($file->getSize()).' — too large. Use up to '.UploadLimits::label($u['max_kb'] * 1024).' per photo.';
        }

        $size = @getimagesize($path);
        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return "{$name} looks damaged and could not be read. Export or download it again.";
        }

        [$width, $height] = $size;

        if ($width * $height > $u['max_pixels']) {
            return "{$name} is {$width}×{$height} px — too large to process. Use up to 8000×8000 px.";
        }

        if (min($width, $height) < $u['min_px']) {
            return "{$name} is {$width}×{$height} px — too small and will look blurry. Use at least {$u['min_px']}×{$u['min_px']} px (recommended 1200×1600 px, portrait 3:4).";
        }

        return null;
    }
}
