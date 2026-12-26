<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Additive only: adds Men › Summer › Chikankari (active) and four hidden root "Draft Slot" categories the client
 * can rename, re-parent and switch on from Admin. Rows that already exist are never touched.
 */
return new class extends Migration
{
    private const DRAFTS = ['draft-slot-1', 'draft-slot-2', 'draft-slot-3', 'draft-slot-4'];

    public function up(): void
    {
        $now = now();
        $taken = fn (string $slug) => DB::table('categories')->where('slug', $slug)->exists()
            || DB::table('category_redirects')->where('old_slug', $slug)->exists();

        DB::transaction(function () use ($now, $taken) {
            $summer = DB::table('categories')->where('slug', 'men-summer')->first(['id']);
            $boski = DB::table('categories')->where('slug', 'men-boski')->value('sort_order');

            if ($summer && ! $taken('men-chikankari')) {
                DB::table('categories')->insert([
                    'parent_id' => $summer->id, 'type' => 'collection', 'slug' => 'men-chikankari', 'name' => 'Chikankari',
                    'title' => 'Men Chikankari', 'subtitle' => 'Hand-embroidered chikankari (chicken embroidery) gents suiting.',
                    'sort_order' => $boski ?? 0, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            foreach (self::DRAFTS as $i => $slug) {
                if ($taken($slug)) {
                    continue;
                }
                $n = $i + 1;
                DB::table('categories')->insert([
                    'parent_id' => null, 'type' => 'collection', 'slug' => $slug, 'name' => "Draft Slot {$n}",
                    'title' => "Draft Slot {$n}", 'subtitle' => null, 'sort_order' => 9000 + $n, 'is_active' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('categories')->whereIn('slug', ['men-chikankari', ...self::DRAFTS])->pluck('id');
            DB::table('category_product')->whereIn('category_id', $ids)->delete();
            DB::table('category_redirects')->whereIn('category_id', $ids)->delete();
            DB::table('categories')->whereIn('id', $ids)->delete();
        });
    }
};
