<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Brand & Localization
    |--------------------------------------------------------------------------
    */
    'brand' => [
        'name_en' => 'Bangla Mail',
        'name_bn' => 'বাংলা মেইল',
        'display_timezone' => 'Asia/Dhaka',
        'locale' => 'bn_BD',
    ],

    /*
    |--------------------------------------------------------------------------
    | Whitelisted Image Resize Presets (GD Driver)
    |--------------------------------------------------------------------------
    | Only presets defined here are accepted by /img/resize/{preset}/{path}.
    | See docs/decisions/0003-php-gd-image-and-og-banner-service.md.
    */
    'image_presets' => [
        'thumb_sm' => ['width' => 160, 'height' => 90, 'format' => 'webp', 'quality' => 75],
        'card_md'  => ['width' => 400, 'height' => 225, 'format' => 'webp', 'quality' => 78],
        'lead_lg'  => ['width' => 640, 'height' => 360, 'format' => 'webp', 'quality' => 80],
        'hero_xl'  => ['width' => 960, 'height' => 540, 'format' => 'webp', 'quality' => 82],
    ],

    'og_banner' => [
        'width' => 1200,
        'height' => 625,
        'format' => 'jpg',
        'quality' => 85,
        'strip_path' => public_path('images/og-banner-strip.png'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination Limits
    |--------------------------------------------------------------------------
    */
    'pagination' => [
        'category' => 24,
        'latest' => 24,
        'topic' => 24,
        'search' => 20,
        'archive' => 24,
        'author' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Prayer Time Calculation Defaults
    |--------------------------------------------------------------------------
    */
    'prayer' => [
        'default_district' => 'dhaka',
        'method' => 'karachi',
        'asr_school' => 'hanafi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Article View Deduplication
    |--------------------------------------------------------------------------
    */
    'views' => [
        'dedup_ttl_seconds' => 600,
    ],
];
