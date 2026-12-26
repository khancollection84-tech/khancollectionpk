<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

/**
 * Launch catalogue: Women's Khaddar 3-Piece (4) and Men's Wash & Wear (3).
 * Images are local branded SVG placeholders under public/images/demo/products.
 */
class ProductSeeder extends Seeder
{
    private const SIZES = ['XS', 'S', 'M', 'L', 'XL'];

    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');

        $khaddarCare = 'Crafted in soft winter khaddar with a rich hand-feel, paired with matching dyed trousers and a coordinated dupatta.';
        $washCare = 'Crisp, wrinkle-resistant wash & wear suiting with a smooth fall and an all-day comfortable finish. 4.5 metres.';

        $catalogue = [
            ['code' => 'kc-w101', 'sku' => 'KC-W101', 'title' => 'Gulbahar Khaddar 3-Piece', 'subtitle' => 'Women • Unstitched 3-Pc • Winter Shawl',
                'price' => 5450, 'old' => 6200, 'badge' => 'New Arrival', 'fabric' => 'Khaddar', 'order' => 1, 'type' => 'unstitched',
                'cats' => ['women-khaddar', 'winter', 'unstitched'], 'stock' => [24],
                'desc' => 'Warm winter slub khaddar shirt with embroidered neckline and sleeve motifs, dyed khaddar trouser fabric, and a woven jacquard wool shawl.'],
            ['code' => 'kc-w102', 'sku' => 'KC-W102', 'title' => 'Dilkash Embroidered Khaddar 3-Pc', 'subtitle' => 'Women • Stitched 3-Pc • Neckline Embroidery',
                'price' => 6950, 'old' => null, 'badge' => 'Bestseller', 'fabric' => 'Khaddar', 'order' => 2, 'type' => 'stitched',
                'cats' => ['women-winter-stitched', 'winter', 'stitched'], 'stock' => [4, 12, 18, 9, 3],
                'desc' => 'Ready-to-wear khaddar three-piece with delicate neckline embroidery, straight-cut trousers and a soft woollen-feel dupatta. '.$khaddarCare],
            ['code' => 'kc-w103', 'sku' => 'KC-W103', 'title' => 'Meher Printed Khaddar 3-Piece', 'subtitle' => 'Women • Unstitched 3-Pc • Soft Wool Dupatta',
                'price' => 4950, 'old' => null, 'badge' => 'COD Ready', 'fabric' => 'Khaddar', 'order' => 3, 'type' => 'unstitched',
                'cats' => ['women-khaddar', 'winter', 'unstitched'], 'stock' => [30],
                'desc' => 'Digitally printed khaddar shirt, plain dyed trouser fabric and a soft wool dupatta. '.$khaddarCare],
            ['code' => 'kc-w104', 'sku' => 'KC-W104', 'title' => 'Zoya Heritage Khaddar 3-Piece', 'subtitle' => 'Women • Stitched 3-Pc • Winter Edit',
                'price' => 7450, 'old' => 8500, 'badge' => '-12%', 'fabric' => 'Khaddar', 'order' => 4, 'type' => 'stitched',
                'cats' => ['women-winter-stitched', 'winter', 'stitched'], 'stock' => [0, 7, 11, 6, 2],
                'desc' => 'Heritage-inspired khaddar three-piece with tonal thread embroidery, tailored in standard sizes XS to XL. '.$khaddarCare],
            ['code' => 'kc-m201', 'sku' => 'KC-M201', 'title' => 'Signature Wash & Wear — Charcoal', 'subtitle' => 'Men • Unstitched 4.5m • Wrinkle-Resistant',
                'price' => 3850, 'old' => 4400, 'badge' => 'New Arrival', 'fabric' => 'Wash & Wear', 'order' => 5, 'type' => 'unstitched',
                'cats' => ['wash-and-wear', 'summer', 'unstitched'], 'stock' => [40],
                'desc' => $washCare],
            ['code' => 'kc-m202', 'sku' => 'KC-M202', 'title' => 'Royal Wash & Wear — Pearl Ivory', 'subtitle' => 'Men • Unstitched 4.5m • Smooth Fall Finish',
                'price' => 3950, 'old' => null, 'badge' => 'Bestseller', 'fabric' => 'Wash & Wear', 'order' => 6, 'type' => 'unstitched',
                'cats' => ['wash-and-wear', 'summer', 'unstitched'], 'stock' => [35],
                'desc' => $washCare],
            ['code' => 'kc-m203', 'sku' => 'KC-M203', 'title' => 'Classic Wash & Wear — Deep Navy', 'subtitle' => 'Men • Unstitched 4.5m • All-Day Comfort',
                'price' => 4100, 'old' => null, 'badge' => 'COD Ready', 'fabric' => 'Wash & Wear', 'order' => 7, 'type' => 'unstitched',
                'cats' => ['wash-and-wear', 'summer', 'unstitched'], 'stock' => [28],
                'desc' => $washCare],
        ];

        foreach ($catalogue as $row) {
            $product = Product::updateOrCreate(['sku' => $row['sku']], [
                'slug' => $this->slugFor($row['title']),
                'title' => $row['title'],
                'subtitle' => $row['subtitle'],
                'description' => $row['desc'],
                'fabric' => $row['fabric'],
                'price' => $row['price'],
                'compare_at_price' => $row['old'],
                'badge' => $row['badge'],
                'sort_order' => $row['order'],
                'is_active' => true,
            ]);

            $product->categories()->sync(array_map(fn (string $slug) => $categories[$slug], $row['cats']));

            $product->images()->delete();
            foreach ([1, 2, 3] as $n) {
                $product->images()->create([
                    'path' => "images/demo/products/{$row['code']}-{$n}.svg",
                    'alt' => $row['title'].($n > 1 ? " — view {$n}" : ''),
                    'sort_order' => $n - 1,
                ]);
            }

            $product->variants()->delete();
            $sizes = $row['type'] === 'stitched' ? self::SIZES : ['Unstitched'];
            foreach ($sizes as $i => $size) {
                $product->variants()->create([
                    'stitch_type' => $row['type'] === 'stitched' ? ProductVariant::STITCHED : ProductVariant::UNSTITCHED,
                    'size' => $size,
                    'sku' => $row['sku'].'-'.strtoupper($size === 'Unstitched' ? 'UN' : $size),
                    'stock' => $row['stock'][$i],
                    'price_delta' => 0,
                    'sort_order' => $i,
                    'is_active' => true,
                ]);
            }
        }
    }

    private function slugFor(string $title): string
    {
        return \Illuminate\Support\Str::slug(str_replace('&', 'and', $title));
    }
}
