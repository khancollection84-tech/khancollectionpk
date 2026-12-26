<?php

/*
 | The storefront category tree (max 4 levels), shared by CategorySeeder and the restructure migration.
 | Node: [slug, name, type, title, subtitle, children]. Siblings keep the order written here (sort_order follows
 | a depth-first count). `keep` marks slugs that already existed, so the migration leaves their title/subtitle alone.
 */

use App\Models\Category;

$G = Category::TYPE_GROUP;
$S = Category::TYPE_SEASON;
$T = Category::TYPE_STYLE;
$C = Category::TYPE_COLLECTION;

return [
    'tree' => [
        ['women', 'Women', $G, 'Women Collection', 'Ladies Khaddar, Viscose, Karandi, Velvet, Linen, Lawn and Cotton.', [
            ['women-winter', 'Winter', $S, 'Women Winter', 'Warm stitched and unstitched ladies winter wear.', [
                ['women-winter-stitched', 'Stitched', $T, 'Women Winter Stitched', 'Ready-to-wear winter three-piece in sizes XS to XL.', []],
                ['women-winter-unstitched', 'Unstitched', $T, 'Women Winter Unstitched', 'Unstitched winter fabrics for your own tailor.', [
                    ['karandi', 'Karandi', $C, 'Karandi', 'Rich slub-textured karandi crafted for winter.', []],
                    ['viscose', 'Viscose', $C, 'Viscose', 'Fluid draped viscose three-piece seasonal edits.', []],
                    ['women-khaddar', 'Khaddar', $C, 'Women Khaddar 3-Piece', 'Signature khaddar three-piece suits.', []],
                    ['women-linen', 'Linen', $C, 'Women Linen', 'Textured linen three-piece for cooler days.', []],
                    ['velvet', 'Velvet', $C, 'Velvet Couture', 'Plush micro-velvet formal and festive wear.', []],
                ]],
            ]],
            ['women-summer', 'Summer', $S, 'Women Summer', 'Light stitched and unstitched ladies summer wear.', [
                ['women-summer-stitched', 'Stitched', $T, 'Women Summer Stitched', 'Ready-to-wear summer three-piece in sizes XS to XL.', []],
                ['women-summer-unstitched', 'Unstitched', $T, 'Women Summer Unstitched', 'Unstitched summer fabrics for your own tailor.', [
                    ['lawn', 'Lawn', $C, 'Summer Lawn', 'Lightweight printed and embroidered lawn.', []],
                    ['women-cotton', 'Cotton', $C, 'Women Cotton', 'Breathable cotton three-piece for everyday wear.', []],
                ]],
            ]],
        ]],
        ['men', 'Men', $G, 'Men Collection', 'Gents Karandi, Khaddar, Wash & Wear, Press Wool, Cotton and Boski.', [
            ['men-winter', 'Winter', $S, 'Men Winter', 'Warm gents winter suiting.', [
                ['men-karandi', 'Karandi', $C, 'Men Karandi', 'Gents karandi winter suiting.', []],
                ['men-khaddar', 'Khaddar', $C, 'Men Khaddar', 'Classic gents winter khaddar unstitched suiting.', []],
                ['men-winter-wash-and-wear', 'Wash & Wear', $C, 'Men Winter Wash & Wear', 'Heavier wrinkle-resistant wash and wear for winter.', []],
                ['men-press-wool', 'Press Wool', $C, 'Men Press Wool', 'Smooth pressed wool gents suiting.', []],
            ]],
            ['men-summer', 'Summer', $S, 'Men Summer', 'Light gents summer suiting.', [
                ['men-cotton', 'Cotton', $C, 'Men Cotton', 'Breathable gents cotton suiting.', []],
                ['wash-and-wear', 'Wash & Wear', $C, 'Wash & Wear', "Crisp, wrinkle-resistant men's summer suiting.", []],
                ['men-boski', 'Boski', $C, 'Men Boski', 'Soft, lustrous gents boski suiting.', []],
                ['men-chikankari', 'Chikankari', $C, 'Men Chikankari', 'Hand-embroidered chikankari (chicken embroidery) gents suiting.', []],
            ]],
        ]],
    ],

    // Root-level pages that stay: "All Winter / All Summer" tabs and the home "Unstitched" tile.
    'legacy_active' => [
        ['winter', 'Winter', $S, 'Winter Edit', 'Everything for the cold season, women and men.'],
        ['summer', 'Summer', $S, 'Summer Edit', 'Everything for the warm season, women and men.'],
        ['unstitched', 'Unstitched', $T, 'Unstitched', "Unstitched three-piece ladies suits and 4.5m men's suiting."],
    ],

    // Nothing links to these any more: hidden (never deleted), so old URLs still render "No products to show".
    'legacy_hidden' => [
        ['stitched', 'Stitched', $T, 'Stitched Pret', 'Ready-to-wear silhouettes tailored in sizes XS to XL.'],
        ['spring', 'Spring', $S, 'Spring Collection', 'Soft pastel hues and effortless seasonal silhouettes.'],
        ['formals', 'Formals', $T, 'Luxury Formals', 'Statement festive and occasion wear.'],
        // Spare root slots for future tabs: rename, re-parent and switch them on from Admin → Categories.
        ['draft-slot-1', 'Draft Slot 1', $C, 'Draft Slot 1', null],
        ['draft-slot-2', 'Draft Slot 2', $C, 'Draft Slot 2', null],
        ['draft-slot-3', 'Draft Slot 3', $C, 'Draft Slot 3', null],
        ['draft-slot-4', 'Draft Slot 4', $C, 'Draft Slot 4', null],
    ],
];
