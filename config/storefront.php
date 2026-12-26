<?php

/*
|--------------------------------------------------------------------------
| Khan Collection — storefront configuration
|--------------------------------------------------------------------------
| Navigation copy, whitelisted filter options and shop constants.
| The category catalogue itself (slugs, titles, hierarchy) lives in the database
| (`categories` table, seeded by CategorySeeder) — it is NOT duplicated here.
*/

return [

    'brand' => [
        'name' => 'KHAN COLLECTION',
        'tagline' => 'Couture • Pret',
    ],

    // Public social profiles (storefront footer + menu drawer).
    'social' => [
        'facebook' => 'https://www.facebook.com/profile.php?id=61598021814596',
        'instagram' => 'https://www.instagram.com/hkhancollection/',
        'tiktok' => 'https://www.tiktok.com/@hkhancollection',
        'snapchat' => 'https://www.snapchat.com/add/hkhancollection?share_id=wtCdZakqMaw&locale=en-GB',
    ],

    // Threshold / flat fee / WhatsApp / email now live in `store_settings` (single source of truth).
    'shipping' => [
        'currency' => 'PKR',
    ],

    'cities' => [
        'Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan',
        'Peshawar', 'Sialkot', 'Gujranwala', 'Hyderabad', 'Quetta', 'Other City',
    ],

    'contact_topics' => [
        'order' => 'COD Order Tracking',
        'sizing' => 'Sizing & Fit Help',
        'exchange' => 'Return & Exchange',
        'general' => 'General Product Inquiry',
    ],

    // Category tree + store settings. The file store saves a database round trip on every page (see App\Support\StorefrontCache).
    'cache' => [
        'store' => env('STOREFRONT_CACHE_STORE', 'file'),
        'ttl' => 600,
    ],

    'per_page' => 24,
    'low_stock_threshold' => 5,

    // Navigation is built from the active `categories` rows (see CatalogService::navigation()).
    'max_header_tabs' => 5,   // "All" + groups + seasons; keeps the header to one tidy row
    'max_footer_links' => 8,

    /*
     | Whitelisted collection query options. Anything not listed here is ignored
     | by CollectionFilterRequest, so raw request input never reaches a query.
     */
    'sorts' => [
        'featured' => 'Featured',
        'newest' => 'New Arrivals',
        'price-asc' => 'Price: Low to High',
        'price-desc' => 'Price: High to Low',
    ],
    'genders' => ['women' => 'Women', 'men' => 'Men'],
    'seasons' => ['winter' => 'Winter', 'summer' => 'Summer'],
    'stitch_types' => ['stitched' => 'Ready To Wear (Stitched)', 'unstitched' => 'Unstitched'],
    'fabrics' => ['Khaddar', 'Wash & Wear', 'Viscose', 'Lawn', 'Karandi', 'Velvet'],
    'price_ranges' => [
        'under-5000' => ['label' => 'Under PKR 5,000', 'min' => null, 'max' => 4999],
        '5000-10000' => ['label' => 'PKR 5,000 – PKR 10,000', 'min' => 5000, 'max' => 10000],
        'above-10000' => ['label' => 'Above PKR 10,000', 'min' => 10001, 'max' => null],
    ],
];
