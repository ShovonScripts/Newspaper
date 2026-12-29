<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use Illuminate\Database\Seeder;

class AdSlotSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['slot_key' => 'header_leaderboard',      'label' => 'Header Leaderboard (728x90 / 970x90)', 'device' => 'all'],
            ['slot_key' => 'home_mid_1',              'label' => 'Homepage Mid Banner 1',                'device' => 'all'],
            ['slot_key' => 'home_mid_2',              'label' => 'Homepage Mid Banner 2',                'device' => 'all'],
            ['slot_key' => 'article_sidebar_300x250', 'label' => 'Article Sidebar (300x250)',            'device' => 'all'],
            ['slot_key' => 'article_inline_1',        'label' => 'Article Inline Mid-Body',              'device' => 'all'],
        ];

        foreach ($slots as $slot) {
            AdSlot::updateOrCreate(
                ['slot_key' => $slot['slot_key']],
                [
                    'label' => $slot['label'],
                    'type' => 'image_banner',
                    'device' => $slot['device'],
                    'is_active' => false,
                ],
            );
        }
    }
}
