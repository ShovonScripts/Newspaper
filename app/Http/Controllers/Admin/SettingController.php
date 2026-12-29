<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\ActivityLogger;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class SettingController extends Controller
{
    /**
     * Friendly Bangla metadata for grouped site settings.
     *
     * @return array<string, array{title: string, fields: array<string, array{group: string, label: string, placeholder?: string}>}>
     */
    private function schema(): array
    {
        return [
            'general' => [
                'title' => 'সাধারণ ও ব্র্যান্ড',
                'fields' => [
                    'site_name_bn' => ['group' => 'general', 'label' => 'সাইটের বাংলা নাম'],
                    'site_name_en' => ['group' => 'general', 'label' => 'সাইটের ইংরেজি নাম'],
                    'tagline_bn' => ['group' => 'general', 'label' => 'স্লোগান / ট্যাগলাইন'],
                    'brand_accent_color' => ['group' => 'general', 'label' => 'ব্র্যান্ড প্রাইমারি রঙ (Accent Color)', 'type' => 'color', 'placeholder' => '#D4232A'],
                    'special_box_title' => ['group' => 'general', 'label' => 'বিশেষ আয়োজন বক্সের শিরোনাম', 'placeholder' => 'সালতামামি ২০২৬'],
                    'copyright_bn' => ['group' => 'general', 'label' => 'ফুটার কপিরাইট টেক্সট (ঐচ্ছিক)'],
                ],
            ],
            'editorial' => [
                'title' => 'সম্পাদকীয় ও যোগাযোগ',
                'fields' => [
                    'editor_acting' => ['group' => 'editorial', 'label' => 'ভারপ্রাপ্ত সম্পাদক'],
                    'editor_executive' => ['group' => 'editorial', 'label' => 'নির্বাহী সম্পাদক'],
                    'office_address_bn' => ['group' => 'editorial', 'label' => 'অফিসের ঠিকানা'],
                    'office_phone' => ['group' => 'editorial', 'label' => 'ফোন নম্বর'],
                    'office_email' => ['group' => 'editorial', 'label' => 'ই-মেইল'],
                ],
            ],
            'social' => [
                'title' => 'সোশ্যাল ও চ্যানেল',
                'fields' => [
                    'fb_url' => ['group' => 'social', 'label' => 'Facebook পেজ লিংক'],
                    'youtube_url' => ['group' => 'social', 'label' => 'YouTube চ্যানেল লিংক'],
                    'x_url' => ['group' => 'social', 'label' => 'X (Twitter) লিংক'],
                    'linkedin_url' => ['group' => 'social', 'label' => 'LinkedIn লিংক'],
                    'google_news_url' => ['group' => 'social', 'label' => 'Google News চ্যানেল লিংক'],
                    'whatsapp_url' => ['group' => 'social', 'label' => 'WhatsApp চ্যানেল লিংক'],
                    'messenger_url' => ['group' => 'social', 'label' => 'Messenger চ্যানেল লিংক'],
                ],
            ],
            'seo' => [
                'title' => 'SEO ও অ্যানালিটিক্স',
                'fields' => [
                    'meta_description' => ['group' => 'seo', 'label' => 'ডিফল্ট Meta Description'],
                    'meta_keywords' => ['group' => 'seo', 'label' => 'ডিফল্ট Meta Keywords'],
                    'gtm_id' => ['group' => 'analytics', 'label' => 'Google Tag Manager ID', 'placeholder' => 'GTM-XXXXXXX'],
                    'ga4_id' => ['group' => 'analytics', 'label' => 'Google Analytics 4 ID', 'placeholder' => 'G-XXXXXXXXXX'],
                    'meta_pixel_id' => ['group' => 'analytics', 'label' => 'Meta / Facebook Pixel ID'],
                    'izooto_script' => ['group' => 'analytics', 'label' => 'iZooto Push Script URL (ঐচ্ছিক)'],
                ],
            ],
        ];
    }

    public function index(): View
    {
        $values = SiteSetting::query()->pluck('value', 'key')->all();
        $imageCacheCount = $this->countImageCacheFiles();

        return view('admin.settings.index', [
            'schema' => $this->schema(),
            'values' => $values,
            'imageCacheCount' => $imageCacheCount,
            'systemInfo' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'cache_driver' => (string) config('cache.default'),
                'session_driver' => (string) config('session.driver'),
                'db_driver' => (string) config('database.default'),
                'app_env' => (string) config('app.env'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'settings.brand_accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'settings.brand_accent_color.regex' => 'ব্র্যান্ড রঙ অবশ্যই সঠিক হেক্স কোড হতে হবে (যেমন: #D4232A)।',
        ]);

        $keyToGroup = [];
        foreach ($this->schema() as $section) {
            foreach ($section['fields'] as $key => $meta) {
                $keyToGroup[$key] = $meta['group'];
            }
        }

        foreach ($validated['settings'] as $key => $value) {
            if (! isset($keyToGroup[$key])) {
                continue;
            }
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $keyToGroup[$key],
                    'value' => $value ?? '',
                ]
            );
        }

        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('settings.updated', 'সাইট সেটিংস আপডেট করা হয়েছে।');

        return redirect()->route('admin.settings.index')->with('success', 'সাইট সেটিংস সংরক্ষণ করা হয়েছে।');
    }

    public function uploadBrandAsset(Request $request): RedirectResponse
    {
        if ($request->boolean('reset_logo')) {
            SiteSetting::updateOrCreate(
                ['key' => 'custom_logo_path'],
                ['group' => 'general', 'value' => '']
            );
            Cache::forget(CacheKeys::SITE_SETTINGS);
            Cache::forget(CacheKeys::HOME_PAYLOAD);
            ActivityLogger::log('settings.brand_logo_reset', 'কাস্টম লোগো রিসেট করে ডিফল্ট SVG লোগোতে ফিরিয়ে নেওয়া হয়েছে।');

            return back()->with('success', 'ডিফল্ট SVG লোগো পুনরায় চালু হয়েছে।');
        }

        $request->validate([
            'logo' => ['nullable', 'file', 'max:1024', 'mimes:svg,png,webp'],
            'favicon' => ['nullable', 'file', 'max:512', 'mimes:png,ico,svg'],
            'og_banner_strip' => ['nullable', 'file', 'max:1024', 'mimes:png'],
        ]);

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            if (! in_array($ext, ['svg', 'png', 'webp'], true)) {
                $ext = 'png';
            }
            $fileName = "custom-logo.{$ext}";
            $destPath = public_path("images/{$fileName}");
            $file->move(public_path('images'), $fileName);
            if ($ext === 'svg') {
                $this->sanitizeSvgFile($destPath);
            }
            SiteSetting::updateOrCreate(
                ['key' => 'custom_logo_path'],
                ['group' => 'general', 'value' => "images/{$fileName}"]
            );
        }

        if ($request->hasFile('favicon')) {
            $file = $request->file('favicon');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            if (! in_array($ext, ['png', 'ico', 'svg'], true)) {
                $ext = 'png';
            }
            $fileName = "favicon.{$ext}";
            $destPath = public_path("images/{$fileName}");
            $file->move(public_path('images'), $fileName);
            if ($ext === 'svg') {
                $this->sanitizeSvgFile($destPath);
            }
            SiteSetting::updateOrCreate(
                ['key' => 'favicon_path'],
                ['group' => 'general', 'value' => "images/{$fileName}"]
            );
        }

        if ($request->hasFile('og_banner_strip')) {
            $request->file('og_banner_strip')->move(public_path('images'), 'og-banner-strip.png');
            $ogDir = public_path('cache/img/og-banner');
            if (is_dir($ogDir)) {
                foreach (glob($ogDir.'/*.jpg') ?: [] as $cachedFile) {
                    @unlink($cachedFile);
                }
            }
        }

        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('settings.brand_assets_updated', 'ব্র্যান্ড লোগো / ফেভিকন / OG ব্যানার স্ট্রিপ আপডেট করা হয়েছে।');

        return back()->with('success', 'ব্র্যান্ড অ্যাসেট আপডেট হয়েছে।');
    }

    private function sanitizeSvgFile(string $path): void
    {
        if (! is_file($path)) {
            return;
        }

        $svg = (string) file_get_contents($path);
        $svg = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svg);
        $svg = (string) preg_replace('/<foreignObject\b[^>]*>.*?<\/foreignObject>/is', '', $svg);
        $svg = (string) preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = (string) preg_replace('/(href|xlink:href)\s*=\s*(?:"\s*javascript:[^"]*"|\'\s*javascript:[^\']*\')/i', '', $svg);

        file_put_contents($path, $svg);
    }

    private function countImageCacheFiles(): int
    {
        $cacheRoot = public_path('cache/img');
        if (! is_dir($cacheRoot)) {
            return 0;
        }

        $count = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cacheRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && ! in_array($file->getFilename(), ['.gitkeep', '.htaccess'], true)) {
                $count++;
            }
        }

        return $count;
    }
}
