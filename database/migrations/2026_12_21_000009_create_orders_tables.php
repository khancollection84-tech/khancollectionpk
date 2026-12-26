<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 12)->unique();                 // KC-XXXXXX (random, non-sequential)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'])->default('pending');
            $table->string('payment_method', 10)->default('cod');       // COD only
            $table->string('customer_name', 120);
            $table->string('phone', 30);
            $table->string('phone_normalized', 12)->index();            // 923XXXXXXXXX — used for tracking match
            $table->string('email')->nullable();
            $table->string('city', 80);
            $table->string('area', 150);
            $table->string('address', 300);
            $table->string('notes', 500)->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping_fee');
            $table->unsignedInteger('total');
            $table->timestamp('placed_at')->useCurrent();
            $table->timestamps();

            $table->index('email');
            $table->index(['user_id', 'placed_at']);
        });

        // Snapshot of what was sold. product_id / variant_id go NULL if the catalogue row is later deleted.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('title');
            $table->string('sku', 50);
            $table->string('image_path')->nullable();
            $table->string('stitch_type', 20);
            $table->string('size', 20);
            $table->unsignedInteger('unit_price');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
