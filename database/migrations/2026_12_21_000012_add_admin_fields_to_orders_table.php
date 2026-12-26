<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('admin_read_at')->nullable()->after('placed_at')->index(); // NULL = "New order" bell
            $table->timestamp('cancelled_at')->nullable()->after('admin_read_at');
            $table->timestamp('stock_restored_at')->nullable()->after('cancelled_at'); // double-restore guard
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['admin_read_at', 'cancelled_at', 'stock_restored_at']);
        });
    }
};
