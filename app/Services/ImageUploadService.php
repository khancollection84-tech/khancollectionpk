<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Product image storage. Uploads (already validated by ImageRules) go to the `public` disk under random UUID names;
 * deletes only ever unlink files under `products/` there — never the static demo art in public/images/.
 */
class ImageUploadService
{
    private const EXT_BY_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private ImageOptimizer $optimizer) {}

    /**
     * Stores a batch, all or nothing: if any photo fails, the ones already written are removed and the saved photos stay untouched.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeMany(Product $product, array $files): void
    {
        $disk = Storage::disk(config('admin.uploads.disk'));
        $written = [];

        try {
            foreach ($files as $file) {
                $written[] = $this->write($file);
            }

            DB::transaction(function () use ($product, $written) {
                $next = $product->images()->exists() ? (int) $product->images()->max('sort_order') + 1 : 0;   // 0 = primary, 1 = hover

                foreach ($written as $offset => $path) {
                    $product->images()->create(['path' => $path, 'alt' => $product->title, 'sort_order' => $next + $offset]);
                }
            });
        } catch (Throwable $e) {
            $disk->delete($written);

            throw $e;
        }
    }

    private function write(UploadedFile $file): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $result = $this->optimizer->optimize($file->getRealPath())
            ?? ['bytes' => $file->getContent(), 'extension' => self::EXT_BY_MIME[$mime] ?? throw new RuntimeException('Unexpected image type.')];

        $path = config('admin.uploads.directory').'/'.Str::uuid()->toString().'.'.$result['extension'];   // never the client's filename

        if (! Storage::disk(config('admin.uploads.disk'))->put($path, $result['bytes'])) {
            throw new RuntimeException('Could not write a product image to storage.');
        }

        return $path;
    }

    /** Removes the row, and the file only when it is one of OUR uploads. */
    public function delete(ProductImage $image): void
    {
        $image->delete();

        // The file goes last, and only once the row is really gone (after any surrounding transaction commits).
        DB::afterCommit(fn () => $this->unlinkIfUploaded($image->path));
    }

    public function deleteAllFor(Product $product): void
    {
        foreach ($product->images as $image) {
            $this->delete($image);
        }
    }

    private function unlinkIfUploaded(string $path): void
    {
        $directory = config('admin.uploads.directory').'/';

        // Strict guard: must be a plain products/<file> path (no traversal, not images/demo/...).
        if (! str_starts_with($path, $directory) || str_contains($path, '..') || substr_count($path, '/') !== 1) {
            return;
        }

        $disk = Storage::disk(config('admin.uploads.disk'));

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /** @param array<int,int> $orderedIds image ids in the desired order (first = primary, second = hover) */
    public function reorder(Product $product, array $orderedIds): void
    {
        $owned = $product->images()->pluck('id')->all();

        foreach (array_values(array_filter($orderedIds, fn ($id) => in_array((int) $id, $owned, true))) as $position => $id) {
            $product->images()->whereKey($id)->update(['sort_order' => $position]);
        }
    }
}
