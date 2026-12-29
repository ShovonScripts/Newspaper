<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use Illuminate\Database\Seeder;

class AdSlotSeeder extends Seeder
{
    public function run(): void
    {
        $positions = config('news.ad_positions', []);

        foreach ($positions as $slotKey => $meta) {
            $slot = AdSlot::query()->firstOrNew(['slot_key' => $slotKey]);
            $slot->label = $meta['label'] ?? $slotKey;
            $slot->format = $meta['format'] ?? 'leaderboard';
            if (! $slot->exists) {
                $slot->type = 'image_banner';
                $slot->device = $meta['device'] ?? 'all';
                $slot->priority = $meta['priority'] ?? 10;
                $slot->is_dismissible = true;
                $slot->is_active = false;
            }
            $slot->save();
        }
    }
}
