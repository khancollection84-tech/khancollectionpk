<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('stitch_type', ['stitched', 'unstitched']);
            $table->string('size', 20);                       // XS, S, M, L, XL or "Unstitched"
            $table->string('sku', 50)->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('price_delta')->default(0); // e.g. stitching add-on on top of products.price
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'stitch_type', 'size']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
