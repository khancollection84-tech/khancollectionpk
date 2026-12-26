<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * The 4-level storefront tree from database/data/category_tree.php:
 * Women / Men -> Winter / Summer -> Stitched / Unstitched (women) -> fabrics, plus the root winter, summer and
 * unstitched pages and the hidden legacy roots. "All" is a virtual collection and has no row.
 * Idempotent: existing slugs are updated in place, nothing is deleted.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/category_tree.php');
        $order = 0;

        $write = function (array $nodes, ?int $parentId) use (&$write, &$order): void {
            foreach ($nodes as [$slug, $name, $type, $title, $subtitle, $children]) {
                $category = Category::updateOrCreate(['slug' => $slug], [
                    'parent_id' => $parentId, 'type' => $type, 'name' => $name, 'title' => $title,
                    'subtitle' => $subtitle, 'sort_order' => ++$order, 'is_active' => true,
                ]);
                $write($children, $category->id);
            }
        };
        $write($data['tree'], null);

        foreach (['legacy_active' => true, 'legacy_hidden' => false] as $key => $active) {
            foreach ($data[$key] as [$slug, $name, $type, $title, $subtitle]) {
                Category::updateOrCreate(['slug' => $slug], [
                    'parent_id' => null, 'type' => $type, 'name' => $name, 'title' => $title,
                    'subtitle' => $subtitle, 'sort_order' => ++$order, 'is_active' => $active,
                ]);
            }
        }
    }
}
