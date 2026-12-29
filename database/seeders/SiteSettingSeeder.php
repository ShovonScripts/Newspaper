<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['general',   'site_name_bn',      'বাংলা মেইল'],
            ['general',   'site_name_en',      'Bangla Mail'],
            ['general',   'tagline_bn',        'আজকের খবর, সর্বশেষ খবর, ব্রেকিং নিউজ, বাংলা নিউজ'],
            ['general',   'special_box_title', 'সালতামামি ২০২৬'],
            ['editorial', 'editor_acting',     'নজরুল ইসলাম'],
            ['editorial', 'editor_executive',  'হারুন জামিল'],
            ['editorial', 'office_address_bn', '৯৭ সোহরাওয়ার্দী এভিনিউ, বারিধারা, ঢাকা ১২১২'],
            ['editorial', 'office_phone',      '+8809613444433'],
            ['editorial', 'office_email',      'contact@banglamail.local'],
            ['social',    'fb_url',            'https://facebook.com/'],
            ['social',    'youtube_url',       'https://youtube.com/'],
            ['social',    'x_url',             'https://x.com/'],
            ['social',    'linkedin_url',      'https://linkedin.com/'],
            ['social',    'google_news_url',   'https://news.google.com/'],
            ['social',    'whatsapp_url',      'https://whatsapp.com/'],
            ['social',    'messenger_url',     'https://m.me/'],
            ['seo',       'meta_description',  'বাংলাদেশ ও বিশ্বের সর্বশেষ সংবাদ, রাজনীতি, অর্থনীতি, খেলাধুলা, বিনোদন ও তথ্য-প্রযুক্তির নির্ভরযোগ্য বাংলা নিউজ পোর্টাল।'],
            ['seo',       'meta_keywords',     'বাংলা নিউজ, আজকের খবর, সর্বশেষ খবর, ব্রেকিং নিউজ, বাংলাদেশ'],
            ['analytics', 'gtm_id',            ''],
            ['analytics', 'ga4_id',            ''],
        ];

        foreach ($settings as [$group, $key, $value]) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $group,
                    'value' => $value,
                ],
            );
        }
    }
}
