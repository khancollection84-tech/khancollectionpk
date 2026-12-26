<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Additive: existing bag lines and orders keep every value and simply have no color. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('product_color_id')->nullable()->after('size')->constrained()->nullOnDelete();
            $table->string('color_name', 60)->nullable()->after('product_color_id');
            // The chosen color's id, 0 for none. Part of the line key: a NULL would switch the unique index off, and unlike
            // product_color_id it stays put when a color is deleted, so two lines can never collapse into one.
            $table->unsignedBigInteger('color_key')->default(0)->after('color_name');

            // Same line key as before plus the color. Added first: the cart_id foreign key needs an index at all times.
            $table->unique(['cart_id', 'product_id', 'stitch_type', 'size', 'color_key'], 'cart_items_color_line_unique');
        });
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropUnique('cart_items_line_unique'));

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_color_id')->nullable()->after('variant_id')->constrained()->nullOnDelete();
            $table->string('color_name', 60)->nullable()->after('size');
            $table->boolean('from_color_stock')->default(false)->after('color_name');   // units came out of the color's own stock
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_color_id');
            $table->dropColumn(['color_name', 'from_color_stock']);
        });

        DB::table('cart_items')->where('color_key', '!=', 0)->delete();   // the old line key cannot tell two colors apart
        Schema::table('cart_items', fn (Blueprint $table) => $table->unique(['cart_id', 'product_id', 'stitch_type', 'size'], 'cart_items_line_unique'));
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_color_line_unique');
            $table->dropConstrainedForeignId('product_color_id');
            $table->dropColumn(['color_name', 'color_key']);
        });
    }
};
