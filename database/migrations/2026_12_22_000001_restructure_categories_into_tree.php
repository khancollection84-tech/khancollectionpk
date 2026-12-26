<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns the flat 15-category list into the 4-level tree (data/category_tree.php), in ONE transaction.
 * Additive: no category or product is deleted, existing slugs keep working, product rows are untouched.
 *
 *  - Women Khaddar products that are Stitched move from women-khaddar to women-winter-stitched.
 *  - Unstitched Women Khaddar and Men Wash & Wear products keep their leaf (women-khaddar / wash-and-wear).
 *  - Root winter / summer / unstitched stay as "all" pages; stitched, spring and formals are hidden, not deleted.
 * On a fresh database (no categories yet) it does nothing: CategorySeeder builds the same tree.
 */
return new class extends Migration
{
    /** Pre-migration state restored by down(): slug => [parent slug, name, sort_order, is_active]. */
    private const BEFORE = [
        'women-khaddar' => ['women', 'Khaddar 3-Piece', 3, true], 'viscose' => ['women', 'Viscose', 4, true],
        'karandi' => ['women', 'Karandi', 5, true], 'velvet' => ['women', 'Velvet', 6, true], 'lawn' => ['women', 'Lawn', 7, true],
        'wash-and-wear' => ['men', 'Wash & Wear', 8, true], 'men-khaddar' => ['men', 'Men Khaddar', 9, true],
        'winter' => [null, 'Winter', 10, true], 'summer' => [null, 'Summer', 11, true],
        'spring' => [null, 'Spring', 12, true], 'formals' => [null, 'Formals', 13, true],
        'stitched' => [null, 'Stitched', 14, true], 'unstitched' => [null, 'Unstitched', 15, true],
    ];

    public function up(): void
    {
        if (! DB::table('categories')->where('slug', 'women')->exists()) {
            return;
        }

        $data = require database_path('data/category_tree.php');

        DB::transaction(function () use ($data) {
            $now = now();
            $order = 0;
            $existing = DB::table('categories')->pluck('id', 'slug');
            $redirects = DB::table('category_redirects')->pluck('category_id', 'old_slug');

            // 1. Build / update the tree. New slugs must not collide with an old address that redirects elsewhere.
            $write = function (array $nodes, ?int $parentId) use (&$write, &$order, &$existing, $redirects, $now): void {
                foreach ($nodes as [$slug, $name, $type, $title, $subtitle, $children]) {
                    $row = ['parent_id' => $parentId, 'type' => $type, 'name' => $name, 'sort_order' => ++$order, 'is_active' => true, 'updated_at' => $now];

                    if (isset($existing[$slug])) {
                        DB::table('categories')->where('id', $existing[$slug])->update($row);   // title / subtitle stay as the admin left them
                    } else {
                        throw_if(isset($redirects[$slug]), new RuntimeException("Slug {$slug} is already an old address."));
                        $existing[$slug] = DB::table('categories')->insertGetId($row + ['slug' => $slug, 'title' => $title, 'subtitle' => $subtitle, 'created_at' => $now]);
                    }
                    $write($children, $existing[$slug]);
                }
            };
            $write($data['tree'], null);

            foreach (['legacy_active' => true, 'legacy_hidden' => false] as $key => $active) {
                foreach ($data[$key] as [$slug, $name, $type, $title, $subtitle]) {
                    $row = ['parent_id' => null, 'type' => $type, 'sort_order' => ++$order, 'is_active' => $active, 'updated_at' => $now];
                    if (isset($existing[$slug])) {
                        DB::table('categories')->where('id', $existing[$slug])->update($row);
                    } else {
                        DB::table('categories')->insert($row + ['slug' => $slug, 'name' => $name, 'title' => $title, 'subtitle' => $subtitle, 'created_at' => $now]);
                    }
                }
            }

            // 2. Re-tag. Stitched Women Khaddar products move to women-winter-stitched (winter and stitched roots stay).
            $khaddar = $existing['women-khaddar'];
            $stitchedRoot = DB::table('categories')->where('slug', 'stitched')->value('id');
            $target = $existing['women-winter-stitched'];

            $moving = DB::table('category_product as a')
                ->join('category_product as b', 'a.product_id', '=', 'b.product_id')
                ->where('a.category_id', $khaddar)->where('b.category_id', $stitchedRoot)
                ->pluck('a.product_id');

            foreach ($moving as $productId) {
                DB::table('category_product')->where(['product_id' => $productId, 'category_id' => $khaddar])->delete();
                DB::table('category_product')->insertOrIgnore(['product_id' => $productId, 'category_id' => $target]);
            }
        });
    }

    public function down(): void
    {
        if (! DB::table('categories')->where('slug', 'women-winter')->exists()) {
            return;
        }

        DB::transaction(function () {
            $id = fn (string $slug) => DB::table('categories')->where('slug', $slug)->value('id');
            $stitched = $id('women-winter-stitched');
            $khaddar = $id('women-khaddar');

            // Products tagged women-winter-stitched go back to women-khaddar.
            foreach (DB::table('category_product')->where('category_id', $stitched)->pluck('product_id') as $productId) {
                DB::table('category_product')->insertOrIgnore(['product_id' => $productId, 'category_id' => $khaddar]);
            }

            // Any product still tagged with a node that is about to go is detached; the categories vanish with their pivots.
            $new = DB::table('categories')->whereNotIn('slug', array_merge(array_keys(self::BEFORE), ['women', 'men']))->pluck('id');
            DB::table('category_product')->whereIn('category_id', $new)->delete();

            foreach (self::BEFORE as $slug => [$parent, $name, $order, $active]) {
                DB::table('categories')->where('slug', $slug)->update([
                    'parent_id' => $parent ? $id($parent) : null, 'name' => $name, 'sort_order' => $order, 'is_active' => $active,
                    'type' => in_array($slug, ['winter', 'summer', 'spring'], true) ? 'season' : (in_array($slug, ['formals', 'stitched', 'unstitched'], true) ? 'style' : 'collection'),
                ]);
            }
            DB::table('categories')->whereIn('slug', ['women', 'men'])->update(['sort_order' => DB::raw("CASE slug WHEN 'women' THEN 1 ELSE 2 END")]);

            // Children first (deepest nodes have the highest ids), then parents.
            DB::table('categories')->whereIn('id', $new)->orderByDesc('id')->get()
                ->each(fn ($c) => DB::table('categories')->where('id', $c->id)->delete());
        });
    }
};
