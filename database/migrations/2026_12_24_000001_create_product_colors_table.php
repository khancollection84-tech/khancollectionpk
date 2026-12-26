<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional color swatches of a product. A product without rows here is sold exactly as before. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('hex_code', 7);                          // #RRGGBB
            $table->foreignId('product_image_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('stock_qty')->nullable();       // null = shares the size's stock, 0 = this color is sold out
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_colors');
    }
};
