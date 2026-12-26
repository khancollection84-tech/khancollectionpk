<?php

namespace App\Services;

use GdImage;

/**
 * Prepares a validated product photo for the storefront: upright (EXIF), at most `max_width` wide (never enlarged),
 * high-quality WebP. Returns null whenever the original file is the better or only choice, so the caller stores it as it is:
 * GD is not enabled, the photo is too big for this server's memory, or it is already small, upright and lighter than the result.
 */
class ImageOptimizer
{
    /** @return array{bytes: string, extension: string}|null */
    public function optimize(string $path): ?array
    {
        $info = @getimagesize($path);

        if (! extension_loaded('gd') || $info === false) {
            return null;
        }

        [$width, $height] = $info;
        $mime = $info['mime'];
        $orientation = $mime === 'image/jpeg' ? $this->orientation($path) : 1;
        $sideways = $orientation >= 5;                       // the photo is stored rotated by 90°
        $scale = min(1, config('admin.uploads.max_width') / ($sideways ? $height : $width));

        // Already web-ready: a WebP that needs neither turning nor shrinking must not lose quality to a second encode.
        if ($mime === 'image/webp' && $scale === 1) {
            return null;
        }

        if (! $this->fitsInMemory($width, $height) || ! ($image = $this->read($path, $mime))) {
            return null;
        }

        if ($scale < 1) {
            $image = $this->resize($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        }

        $image = $this->upright($image, $orientation);
        $result = $this->encode($image, $mime, $mime === 'image/jpeg' ? $this->iccProfile($path) : null);

        // Nothing had to change and the original is lighter: keep it. (JPEGs with EXIF are always re-encoded, which drops GPS data.)
        if ($result !== null && $scale === 1 && $orientation === 1 && strlen($result['bytes']) >= filesize($path) && ! $this->hasExif($path, $mime)) {
            return null;
        }

        return $result;
    }

    private function orientation(string $path): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $value = (int) ($exif['Orientation'] ?? 1);

        return $value >= 1 && $value <= 8 ? $value : 1;
    }

    private function hasExif(string $path, string $mime): bool
    {
        return $mime === 'image/jpeg' && str_contains((string) file_get_contents($path, length: 65536), "Exif\0\0");
    }

    /** GD needs about 5 bytes per source pixel; leave room for the scaled copy and the encoder. */
    private function fitsInMemory(int $width, int $height): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || memory_get_usage() + $width * $height * 5 + 48 * 1048576 < $limit;
    }

    private function read(string $path, string $mime): ?GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $image) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function resize(GdImage $source, int $width, int $height): GdImage
    {
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $target;
    }

    /** The eight EXIF orientations: an optional mirror plus a turn (imagerotate turns counter-clockwise). */
    private function upright(GdImage $image, int $orientation): GdImage
    {
        $turn = [3 => 180, 4 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90][$orientation] ?? 0;

        if ($turn !== 0) {
            $image = imagerotate($image, $turn, 0);
            imagesavealpha($image, true);
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    /** @return array{bytes: string, extension: string}|null */
    private function encode(GdImage $image, string $mime, ?string $icc): ?array
    {
        $u = config('admin.uploads');
        $webp = function_exists('imagewebp') && max(imagesx($image), imagesy($image)) <= 16383;   // WebP's own size limit

        ob_start();
        $ok = match (true) {
            $webp => imagewebp($image, null, $u['webp_quality']),
            $mime === 'image/png' => imagepng($image, null, 9),
            default => imagejpeg($image, null, $u['jpeg_quality']),
        };
        $bytes = (string) ob_get_clean();

        if (! $ok || $bytes === '') {
            return null;
        }

        return $webp
            ? ['bytes' => $icc ? $this->withIccProfile($bytes, $icc, imagesx($image), imagesy($image)) : $bytes, 'extension' => 'webp']
            : ['bytes' => $bytes, 'extension' => $mime === 'image/png' ? 'png' : 'jpg'];
    }

    /**
     * The colour profile of a JPEG (APP2 segments). GD ignores it, and phone photos in Display P3 would look washed out
     * without it, so it is carried over: fabric colours stay as photographed.
     */
    private function iccProfile(string $path): ?string
    {
        $data = (string) file_get_contents($path);
        $length = strlen($data);
        $chunks = [];

        for ($at = 2; $at + 4 <= $length && $data[$at] === "\xFF"; $at += 2 + $size) {
            $marker = ord($data[$at + 1]);
            $size = unpack('n', $data, $at + 2)[1];

            if ($marker === 0xDA || $size < 2) {
                break;   // image data starts here
            }
            if ($marker === 0xE2 && substr($data, $at + 4, 12) === "ICC_PROFILE\0") {
                $chunks[ord($data[$at + 16])] = substr($data, $at + 18, $size - 16);
            }
        }

        ksort($chunks);

        return $chunks === [] ? null : implode('', $chunks);
    }

    /** Rewraps GD's simple lossy WebP as an extended one that carries the colour profile. */
    private function withIccProfile(string $webp, string $icc, int $width, int $height): string
    {
        if (substr($webp, 0, 4) !== 'RIFF' || substr($webp, 8, 8) !== 'WEBPVP8 ') {
            return $webp;
        }

        $uint24 = fn (int $n) => substr(pack('V', $n), 0, 3);
        $chunk = fn (string $id, string $body) => $id.pack('V', strlen($body)).$body.(strlen($body) % 2 ? "\0" : '');

        $body = 'WEBP'
            .$chunk('VP8X', "\x20\0\0\0".$uint24($width - 1).$uint24($height - 1))   // 0x20 = has a colour profile
            .$chunk('ICCP', $icc)
            .substr($webp, 12);

        return 'RIFF'.pack('V', strlen($body)).$body;
    }
}
