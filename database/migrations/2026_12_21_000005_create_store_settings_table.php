<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name', 80)->default('KHAN COLLECTION');
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('support_email', 120)->nullable();
            $table->string('announcement_text', 255)->nullable();
            $table->unsignedInteger('free_shipping_threshold')->default(5000);
            $table->unsignedInteger('flat_shipping_fee')->default(250);

            // DEFERRED (final stage): optional tracking fields. Stored only — nothing reads or sends them yet.
            $table->string('meta_pixel_id', 60)->nullable();
            $table->text('meta_capi_access_token')->nullable();      // encrypted cast on the model
            $table->string('meta_test_event_code', 60)->nullable();
            $table->string('tiktok_pixel_id', 60)->nullable();
            $table->text('tiktok_events_api_token')->nullable();     // encrypted cast on the model
            $table->string('tiktok_test_event_code', 60)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
