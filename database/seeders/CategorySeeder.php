<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $primary = [
            ['slug' => 'national',      'name_bn' => 'জাতীয়',        'nav_order' => 1,  'home_layout' => 'asymmetric_grid', 'home_order' => 1,  'home_limit' => 9],
            ['slug' => 'politics',      'name_bn' => 'রাজনীতি',       'nav_order' => 2,  'home_layout' => 'four_col_row',    'home_order' => 2,  'home_limit' => 4],
            ['slug' => 'international', 'name_bn' => 'আন্তর্জাতিক',    'nav_order' => 3,  'home_layout' => 'four_col_row',    'home_order' => 5,  'home_limit' => 4],
            ['slug' => 'country',       'name_bn' => 'সারাদেশ',       'nav_order' => 4,  'home_layout' => 'two_col_sidebar', 'home_order' => 3,  'home_limit' => 6],
            ['slug' => 'economy',       'name_bn' => 'অর্থনীতি',       'nav_order' => 5,  'home_layout' => 'four_col_row',    'home_order' => 7,  'home_limit' => 4],
            ['slug' => 'sports',        'name_bn' => 'স্পোর্টস',       'nav_order' => 6,  'home_layout' => 'four_col_row',    'home_order' => 6,  'home_limit' => 4],
            ['slug' => 'entertainment', 'name_bn' => 'বিনোদন',        'nav_order' => 7,  'home_layout' => 'asymmetric_grid', 'home_order' => 4,  'home_limit' => 5],
            ['slug' => 'lifestyle',     'name_bn' => 'লাইফস্টাইল',    'nav_order' => 8,  'home_layout' => 'list_compact',    'home_order' => 10, 'home_limit' => 4],
            ['slug' => 'islam',         'name_bn' => 'ইসলাম',         'nav_order' => 9,  'home_layout' => 'list_compact',    'home_order' => 9,  'home_limit' => 4],
            ['slug' => 'tech',          'name_bn' => 'তথ্য-প্রযুক্তি',  'nav_order' => 10, 'home_layout' => 'four_col_row',    'home_order' => 8,  'home_limit' => 4],
            ['slug' => 'automobile',    'name_bn' => 'অটোমোবাইল',     'nav_order' => 11, 'home_layout' => 'none',            'home_order' => 0,  'home_limit' => 4],
            ['slug' => 'education',     'name_bn' => 'শিক্ষা',         'nav_order' => 12, 'home_layout' => 'list_compact',    'home_order' => 11, 'home_limit' => 4],
        ];

        $map = [];
        foreach ($primary as $item) {
            $map[$item['slug']] = Category::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'parent_id' => null,
                    'name_bn' => $item['name_bn'],
                    'show_in_nav' => true,
                    'nav_order' => $item['nav_order'],
                    'home_layout' => $item['home_layout'],
                    'home_order' => $item['home_order'],
                    'home_limit' => $item['home_limit'],
                    'is_active' => true,
                ],
            );
        }

        $sportsChildren = [
            ['slug' => 'cricket',  'name_bn' => 'ক্রিকেট',  'nav_order' => 1],
            ['slug' => 'football', 'name_bn' => 'ফুটবল',   'nav_order' => 2],
            ['slug' => 'tennis',   'name_bn' => 'টেনিস',   'nav_order' => 3],
            ['slug' => 'others',   'name_bn' => 'অন্যান্য', 'nav_order' => 4],
        ];

        foreach ($sportsChildren as $child) {
            Category::updateOrCreate(
                ['slug' => $child['slug']],
                [
                    'parent_id' => $map['sports']->id,
                    'name_bn' => $child['name_bn'],
                    'show_in_nav' => false,
                    'nav_order' => $child['nav_order'],
                    'home_layout' => 'none',
                    'home_order' => 0,
                    'home_limit' => 4,
                    'is_active' => true,
                ],
            );
        }

        $secondary = [
            ['jobs',           'চাকরি'],
            ['health',         'হেলথ'],
            ['science',        'বিজ্ঞান'],
            ['opinion',        'মতামত'],
            ['literature',     'শিল্প ও সাহিত্য'],
            ['cockpit',        'ককপিট'],
            ['migration',      'অভিবাসন'],
            ['law',            'আইন-আদালত'],
            ['special-report', 'বিশেষ প্রতিবেদন'],
            ['women-children', 'নারী ও শিশু'],
            ['weather',        'আবহাওয়া'],
            ['probash',        'প্রবাস'],
            ['interview',      'সাক্ষাৎকার'],
            ['offbeat',        'অফবিট'],
            ['agriculture',    'কৃষি ও পরিবেশ'],
            ['corporate',      'কর্পোরেট সংবাদ'],
        ];

        foreach ($secondary as $idx => [$slug, $nameBn]) {
            Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'parent_id' => null,
                    'name_bn' => $nameBn,
                    'show_in_nav' => false,
                    'nav_order' => 20 + $idx,
                    'home_layout' => 'none',
                    'home_order' => 0,
                    'home_limit' => 4,
                    'is_active' => true,
                ],
            );
        }
    }
}
