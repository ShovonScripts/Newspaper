<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DivisionDistrictSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            PageSeeder::class,
            AdSlotSeeder::class,
            SiteSettingSeeder::class,
            DemoContentSeeder::class,
            GalleryPollSeeder::class,
        ]);
    }
}
