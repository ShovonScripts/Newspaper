<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BrandingAndLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bangla_label_helpers_return_expected_translations(): void
    {
        $this->assertSame('সুপার অ্যাডমিন', BanglaHelper::roleLabelBn('super_admin'));
        $this->assertSame('সম্পাদক', BanglaHelper::roleLabelBn('editor'));
        $this->assertSame('সহ-সম্পাদক', BanglaHelper::roleLabelBn('sub_editor'));
        $this->assertSame('প্রতিবেদক', BanglaHelper::roleLabelBn('reporter'));

        $this->assertSame('প্রকাশিত', BanglaHelper::statusLabelBn('published'));
        $this->assertSame('খসড়া', BanglaHelper::statusLabelBn('draft'));
        $this->assertSame('শিডিউলড', BanglaHelper::statusLabelBn('scheduled'));
        $this->assertSame('আর্কাইভড', BanglaHelper::statusLabelBn('archived'));
        $this->assertSame('ট্র্যাশড', BanglaHelper::statusLabelBn('trashed'));

        $this->assertSame('ইমেজ ব্যানার', BanglaHelper::adTypeLabelBn('image_banner'));
        $this->assertSame('স্ক্রিপ্ট / HTML', BanglaHelper::adTypeLabelBn('script'));

        $this->assertSame('সব ডিভাইস', BanglaHelper::deviceLabelBn('all'));
        $this->assertSame('ডেস্কটপ', BanglaHelper::deviceLabelBn('desktop'));
        $this->assertSame('মোবাইল', BanglaHelper::deviceLabelBn('mobile'));
    }

    public function test_dynamic_branding_settings_and_strict_analytics_validation(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->put('/admin/settings', [
            'settings' => [
                'site_name_bn' => 'নতুন বার্তা',
                'site_name_en' => 'Notun Barta',
                'copyright_bn' => '© ২০২৬ নতুন বার্তা প্রকাশনী।',
                'brand_accent_color' => '#0F766E',
                'ga4_id' => 'G-TEST12345',
                'gtm_id' => 'GTM-ABC1234',
                'meta_pixel_id' => '123456789012',
            ],
        ])->assertRedirect(route('admin.settings.index'));

        $home = $this->get('/')->assertOk();
        $home->assertSee('নতুন বার্তা', false)
            ->assertSee('<tspan fill="var(--brand-crimson)">Notun</tspan><tspan class="fill-ink"> Barta</tspan>', false)
            ->assertSee('© ২০২৬ নতুন বার্তা প্রকাশনী।', false)
            ->assertSee('--brand-crimson: #0F766E', false)
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST12345', false)
            ->assertSee('GTM-ABC1234', false)
            ->assertSee('123456789012', false);

        // Invalid hex color fails validation
        $this->actingAs($admin)->put('/admin/settings', [
            'settings' => [
                'brand_accent_color' => 'red;}body{display:none',
            ],
        ])->assertSessionHasErrors('settings.brand_accent_color');

        // Malicious analytics IDs stored directly in DB are never echoed into HTML
        SiteSetting::updateOrCreate(['key' => 'ga4_id'], ['group' => 'analytics', 'value' => '"><script>alert(1)</script>']);
        SiteSetting::updateOrCreate(['key' => 'brand_accent_color'], ['group' => 'general', 'value' => 'red;color:blue']);
        Cache::forget(CacheKeys::SITE_SETTINGS);

        $sanitized = $this->get('/')->assertOk();
        $sanitized->assertDontSee('alert(1)', false)
            ->assertDontSee('red;color:blue', false);
    }

    public function test_brand_asset_upload_and_reset_logo_flow(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $createdFiles = [];

        try {
            $logo = UploadedFile::fake()->image('brand.png', 240, 60);
            $favicon = UploadedFile::fake()->image('fav.png', 32, 32);

            $this->actingAs($admin)->post('/admin/settings/brand-assets', [
                'logo' => $logo,
                'favicon' => $favicon,
            ])->assertRedirect();

            $logoFile = public_path('images/custom-logo.png');
            $favFile = public_path('images/favicon.png');
            $createdFiles = [$logoFile, $favFile];

            $this->assertFileExists($logoFile);
            $this->assertFileExists($favFile);

            $home = $this->get('/')->assertOk();
            $home->assertSee('images/custom-logo.png', false)
                ->assertSee('rel="icon"', false)
                ->assertSee('images/favicon.png', false);

            // Reset logo back to default SVG wordmark
            $this->actingAs($admin)->post('/admin/settings/brand-assets', [
                'reset_logo' => '1',
            ])->assertRedirect();

            $this->get('/')->assertOk()
                ->assertDontSee('images/custom-logo.png', false)
                ->assertSee('viewBox="0 0 320 64"', false);
        } finally {
            foreach ($createdFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    public function test_admin_panel_renders_localized_bangla_labels(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('সুপার অ্যাডমিন', false)
            ->assertSee('প্রকাশিত', false)
            ->assertSee('পিএইচপি ভার্সন', false)
            ->assertDontSee('(Draft)', false)
            ->assertDontSee('(Drafts)', false);

        $this->actingAs($admin)->get('/admin/articles')
            ->assertOk()
            ->assertSee('প্রকাশিত', false)
            ->assertSee('খসড়া', false);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('সুপার অ্যাডমিন', false)
            ->assertSee('সম্পাদক', false)
            ->assertSee('প্রতিবেদক', false);

        $this->actingAs($admin)->get('/admin/videos')
            ->assertOk()
            ->assertSee('প্রকাশিত', false);

        $this->actingAs($admin)->get('/admin/ads')
            ->assertOk()
            ->assertSee('ইমেজ ব্যানার', false)
            ->assertSee('সব ডিভাইস', false);
    }
}
