<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Rules\ProductPhoto;
use App\Support\UploadLimits;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/** Shared strict rules for product photo uploads. The per-file checks and their wording live in ProductPhoto. */
final class ImageRules
{
    public static function file(): array
    {
        return ['bail', 'file', new ProductPhoto];
    }

    /**
     * `uploaded` is Laravel's own rule for a file PHP refused (over upload_max_filesize) or received incomplete.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public static function messages(array $files): array
    {
        $max = config('admin.uploads.max_images');
        $messages = [
            'images.max' => "A product can have at most {$max} photos.",
            'images.*.file' => 'One of the uploads is not a file. Please choose the photos again.',
        ];

        foreach ($files as $i => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $messages["images.{$i}.uploaded"] = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? ProductPhoto::name($file).' is larger than this server accepts ('.UploadLimits::label(UploadLimits::perFile()).' per photo). Use a smaller file.'
                : ProductPhoto::name($file).' did not finish uploading. Please try again.';
        }

        return $messages;
    }

    /** Checked before anything is written, so a product never ends up with half of a batch. */
    public static function checkRoom(Validator $validator, ?Product $product, int $adding): void
    {
        $max = config('admin.uploads.max_images');
        $existing = $product?->images()->count() ?? 0;

        if ($existing > 0 && $adding > 0 && $existing + $adding > $max && ! $validator->errors()->has('images')) {
            $room = max(0, $max - $existing);
            $validator->errors()->add('images', "This product already has {$existing} photos, so you can add ".($room === 0 ? 'no more' : "{$room} more")." ({$max} at most). Remove one first to add another.");
        }
    }
}
