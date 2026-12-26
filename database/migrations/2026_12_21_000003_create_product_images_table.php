<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // `images/...` = static brand/demo asset in public/; anything else = path on the `public` disk.
            $table->string('path', 255);
            $table->string('alt', 160)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0); // 0 = primary, 1 = hover image
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
