<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * IndexNow instant URL indexing client (Bing, Yandex, Seznam, Naver).
 * Never sends real external HTTP traffic in local/testing environments.
 */
class IndexNowService
{
    public function getKey(): ?string
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return null;
            }
            $settings = Cache::remember(
                CacheKeys::SITE_SETTINGS,
                now()->addHours(24),
                fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
            );
            $key = trim((string) ($settings['seo_indexnow_key'] ?? ''));

            return preg_match('/^[a-f0-9]{32}$/i', $key) ? strtolower($key) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function isAutoPingEnabled(): bool
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return false;
            }
            $settings = Cache::remember(
                CacheKeys::SITE_SETTINGS,
                now()->addHours(24),
                fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
            );

            return ($settings['seo_indexnow_auto'] ?? '0') === '1';
        } catch (Throwable) {
            return false;
        }
    }

    public function generateKey(): string
    {
        $key = bin2hex(random_bytes(16));
        SiteSetting::updateOrCreate(
            ['key' => 'seo_indexnow_key'],
            ['group' => 'seo', 'value' => $key]
        );
        Cache::forget(CacheKeys::SITE_SETTINGS);

        return $key;
    }

    /**
     * @param  array<int, string>  $urls
     * @return array{ok: bool, status: int, message: string}
     */
    public function submitUrls(array $urls): array
    {
        $key = $this->getKey();
        if (! $key) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'প্রথমে একটি IndexNow API Key তৈরি করুন।',
            ];
        }

        $cleanUrls = array_values(array_filter(array_unique(array_map('trim', $urls)), fn ($u) => filter_var($u, FILTER_VALIDATE_URL) !== false));
        if ($cleanUrls === []) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'কোনো বৈধ URL পাওয়া যায়নি।',
            ];
        }

        $host = parse_url(url('/'), PHP_URL_HOST) ?: 'localhost';
        $keyLocation = url("/{$key}.txt");

        // Never make real outbound requests in unit/feature tests or localhost
        if (app()->runningUnitTests() || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return [
                'ok' => true,
                'status' => 200,
                'message' => 'লোকাল/টেস্ট মোডে IndexNow পেলোড যাচাই সফল ('.count($cleanUrls).'টি URL প্রস্তুত)। প্রোডাকশন ডোমেইনে এটি সরাসরি IndexNow-এ পিং করবে।',
            ];
        }

        try {
            $response = Http::timeout(6)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => array_slice($cleanUrls, 0, 100),
            ]);

            $ok = $response->status() >= 200 && $response->status() < 300;

            return [
                'ok' => $ok,
                'status' => $response->status(),
                'message' => $ok
                    ? count($cleanUrls).'টি URL সফলভাবে IndexNow-এ জমা হয়েছে।'
                    : 'IndexNow সার্ভারে পিং ব্যর্থ হয়েছে (HTTP '.$response->status().')।',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 500,
                'message' => 'IndexNow সংযোগে ত্রুটি: '.$e->getMessage(),
            ];
        }
    }
}
