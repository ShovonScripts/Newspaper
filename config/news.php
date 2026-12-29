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

    /*
    |--------------------------------------------------------------------------
    | Standard Newspaper Advertising Placements
    |--------------------------------------------------------------------------
    */
    'ad_positions' => [
        'header_leaderboard' => ['label' => 'হেডার টপ লিডারবোর্ড — 970×90 / 320×100', 'format' => 'leaderboard', 'size_hint' => '970×90 (ডেস্কটপ), 320×100 (মোবাইল)', 'priority' => 1],
        'home_billboard' => ['label' => 'হোমপেজ টপ বিলবোর্ড — 970×250 / 320×100', 'format' => 'billboard', 'size_hint' => '970×250 (ডেস্কটপ), 320×100 (মোবাইল)', 'priority' => 2],
        'home_hero_sidebar' => ['label' => 'হোমপেজ হিরো সাইডবার — 300×250', 'format' => 'sidebar_rect', 'size_hint' => '300×250', 'priority' => 3],
        'home_mid_1' => ['label' => 'হোমপেজ মিড ব্যানার ১ — 970×90', 'format' => 'leaderboard', 'size_hint' => '970×90 / 728×90', 'priority' => 4],
        'home_native_1' => ['label' => 'হোমপেজ স্পন্সরড নেটিভ কার্ড', 'format' => 'native_card', 'size_hint' => '16:9 থাম্বনেইল + শিরোনাম + CTA', 'priority' => 5],
        'home_mid_2' => ['label' => 'হোমপেজ মিড ব্যানার ২ — 970×90', 'format' => 'leaderboard', 'size_hint' => '970×90 / 728×90', 'priority' => 6],
        'article_sidebar_300x250' => ['label' => 'সংবাদ সাইডবার বক্স — 300×250', 'format' => 'sidebar_rect', 'size_hint' => '300×250', 'priority' => 7],
        'article_sidebar_sticky' => ['label' => 'সংবাদ সাইডবার স্টিকি স্কাইস্ক্র্যাপার — 300×600', 'format' => 'sidebar_rect', 'size_hint' => '300×600', 'priority' => 8],
        'article_inline_1' => ['label' => 'সংবাদের ভেতরে ব্যানার (২য় প্যারার পর) — 728×90', 'format' => 'inline_banner', 'size_hint' => '728×90 / 320×100', 'priority' => 9],
        'article_bottom_banner' => ['label' => 'সংবাদের নিচে ব্যানার — 728×90', 'format' => 'inline_banner', 'size_hint' => '728×90 / 320×100', 'priority' => 10],
        'category_top_banner' => ['label' => 'বিভাগীয় পেজ টপ ব্যানার — 970×90', 'format' => 'leaderboard', 'size_hint' => '970×90 / 320×100', 'priority' => 11],
        'site_sticky_bottom' => ['label' => 'ফ্লোটিং স্টিকি বটম ব্যানার — 728×90 / 320×50', 'format' => 'sticky_bottom', 'size_hint' => '728×90 (ডেস্কটপ), 320×50 (মোবাইল)', 'priority' => 12],
        'site_popup_modal' => ['label' => 'ওয়েলকাম পপআপ / ইন্টারস্টিশিয়াল — 600×400', 'format' => 'popup_modal', 'size_hint' => '600×400 / 360×360', 'priority' => 13],
    ],
];
