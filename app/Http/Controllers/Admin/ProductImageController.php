<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImagesRequest;
use App\Http\Requests\Admin\ReorderImagesRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ProductImageController extends Controller
{
    public function store(ProductImagesRequest $request, Product $product, ImageUploadService $images): RedirectResponse|JsonResponse
    {
        $images->storeMany($product, $request->file('images'));

        return $request->wantsJson()
            ? response()->json(['ok' => true])
            : back()->with('status', 'Images uploaded.');
    }

    public function destroy(Product $product, ProductImage $image, ImageUploadService $images): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);   // an image can only be removed through its own product

        $images->delete($image);

        return back()->with('status', 'Image removed.');
    }

    public function reorder(ReorderImagesRequest $request, Product $product, ImageUploadService $images): JsonResponse
    {
        $images->reorder($product, $request->validated('order'));

        return response()->json(['ok' => true]);
    }
}
