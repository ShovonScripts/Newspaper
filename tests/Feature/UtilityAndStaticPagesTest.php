<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilityAndStaticPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_country_map_page_renders_island_and_districts(): void
    {
        $this->get('/country-map')
            ->assertOk()
            ->assertSee('data-island="BangladeshMap"', false)
            ->assertSee('ঢাকা', false)
            ->assertSee('চট্টগ্রাম', false);
    }

    public function test_namaz_time_page_renders_widget_and_7_day_table(): void
    {
        $this->get('/namaz-time')
            ->assertOk()
            ->assertSee('data-island="PrayerTimeWidget"', false)
            ->assertSee('আগামী ৭ দিনের সময়সূচি', false)
            ->assertSee('ঢাকা', false);

        $this->get('/namaz-time?district=chattogram')
            ->assertOk()
            ->assertSee('চট্টগ্রাম', false)
            ->assertSee('ফজর', false)
            ->assertSee('ইশা', false);
    }

    public function test_calendar_page_renders_gregorian_bongabdo_and_hijri(): void
    {
        $this->get('/calendar')
            ->assertOk()
            ->assertSee('আজকের ইংরেজি তারিখ', false)
            ->assertSee('আজকের বাংলা তারিখ', false)
            ->assertSee('আজকের হিজরি তারিখ', false);

        $this->get('/calendar?year=2026&month=4')
            ->assertOk()
            ->assertSee('এপ্রিল ২০২৬', false)
            ->assertSee('বৈশাখ', false);
    }

    public function test_converter_page_renders_island(): void
    {
        $this->get('/converter')
            ->assertOk()
            ->assertSee('data-island="BanglaConverter"', false)
            ->assertSee('বাংলা কনভার্টার', false);
    }

    public function test_all_seeded_static_pages_render_and_missing_returns_404(): void
    {
        foreach ([
            'privacy-policy' => 'গোপনীয়তা নীতি',
            'about-us' => 'আমাদের সম্পর্কে',
            'contact-us' => 'যোগাযোগ',
            'team' => 'আমাদের টিম',
            'career' => 'ক্যারিয়ার',
        ] as $slug => $expectedTitle) {
            $this->get("/page/{$slug}")
                ->assertOk()
                ->assertSee($expectedTitle, false);
        }

        $this->get('/page/missing-page')->assertNotFound();
    }
}
