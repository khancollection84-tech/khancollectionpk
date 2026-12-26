<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        // CAPI / pixel columns stay NULL — tracking is deferred to the final stage.
        StoreSetting::query()->updateOrCreate(['id' => 1], [
            'store_name' => 'KHAN COLLECTION',
            'whatsapp_number' => '0336 6124555',
            'support_email' => 'support@khancollection.pk',
            'free_shipping_threshold' => 5000,
            'flat_shipping_fee' => 250,
        ]);
    }
}
