<?php

return [
    // Everything the admin shows (clock, lists, reports) is in PKT; the database stays UTC.
    'timezone' => 'Asia/Karachi',
    'utc_offset_hours' => 5,   // Pakistan has no DST — used for SQL day grouping without tz tables

    'per_page' => 20,

    'uploads' => [
        'disk' => 'public',
        'directory' => 'products',
        'max_kb' => 10240,      // 10 MB per image (PHP's upload_max_filesize / post_max_size must allow it too)
        'min_px' => 600,        // shortest accepted side; anything smaller looks blurry on the storefront
        'max_width' => 1600,    // wider photos are scaled down to this (never up)
        'max_pixels' => 64_000_000,   // decompression-bomb guard (about 8000×8000)
        'webp_quality' => 88,
        'jpeg_quality' => 90,   // used when this PHP build cannot write WebP
        'max_images' => 8,      // per product
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'sizes' => ['XS', 'S', 'M', 'L', 'XL'],

    'max_colors' => 40,   // swatches per product
];
