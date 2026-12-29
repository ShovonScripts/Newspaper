<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\Video;
use App\Services\FeedService;
use App\Services\IndexNowService;
use App\Services\SeoAnalyzerService;
use App\Support\ActivityLogger;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SeoController extends Controller
{
    public function __construct(
        private readonly SeoAnalyzerService $analyzer,
        private readonly FeedService $feedService,
        private readonly IndexNowService $indexNow
    ) {}

    public function index(Request $request): View
    {
        $payload = $this->buildAuditPayload();

        return view('admin.seo.index', [
            'summary' => $payload['summary'],
            'seoProps' => [
                'initial' => $payload,
                'isSuper' => $request->user()?->hasRole('super_admin') ?? false,
                'urls' => [
                    'quick_article_base' => url('/admin/seo/articles'),
                    'recalculate' => route('admin.seo.articles.recalculate'),
                    'category_base' => url('/admin/seo/categories'),
                    'redirects_store' => route('admin.seo.redirects.store'),
                    'redirects_base' => url('/admin/seo/redirects'),
                    'sitemaps_refresh' => route('admin.seo.sitemaps.refresh'),
                    'indexnow_ping' => route('admin.seo.indexnow.ping'),
                    'indexnow_key' => route('admin.seo.indexnow.generate-key'),
                    'settings_update' => route('admin.seo.settings.update'),
                    'robots_update' => route('admin.seo.robots.update'),
                ],
            ],
        ]);
    }

    public function quickUpdateArticle(Request $request, Article $article): JsonResponse
    {
        $data = $request->validate([
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'meta_keywords' => ['nullable', 'string', 'max:300'],
            'meta_robots' => ['nullable', 'string', 'max:80'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
        ]);

        $article->fill($data);
        $article->seo_score = $this->analyzer->scoreArticle($article);
        $article->save();

        ActivityLogger::log('seo.article_updated', "SEO মেটাডাটা আপডেট (#{$article->id}): {$article->title}", $article);

        return response()->json([
            'message' => 'সংবাদের SEO মেটাডাটা আপডেট হয়েছে (স্কোর: '.BanglaHelper::toBnDigits($article->seo_score).'/১০০)।',
            'seo_score' => $article->seo_score,
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function recalculateScores(Request $request): JsonResponse
    {
        $autoFillMeta = $request->boolean('auto_fill_meta');
        $updated = 0;

        Article::query()
            ->withCount('tags')
            ->chunkById(100, function ($articles) use ($autoFillMeta, &$updated): void {
                foreach ($articles as $article) {
                    $dirty = false;
                    if ($autoFillMeta && empty($article->meta_description)) {
                        $source = $article->excerpt ?: trim(preg_replace('/\s+/u', ' ', strip_tags((string) $article->body_html)) ?? '');
                        if ($source !== '') {
                            $article->meta_description = mb_substr($source, 0, 158);
                            $dirty = true;
                        }
                    }

                    $score = $this->analyzer->scoreArticle($article, (int) $article->tags_count);
                    if ((int) $article->seo_score !== $score || $dirty) {
                        $article->seo_score = $score;
                        $article->saveQuietly();
                        $updated++;
                    }
                }
            });

        Cache::forget(CacheKeys::FEED_SITEMAP);
        ActivityLogger::log('seo.recalculated', "মোট {$updated}টি সংবাদের SEO স্কোর পুনর্গণনা করা হয়েছে।");

        return response()->json([
            'message' => BanglaHelper::toBnDigits($updated).'টি সংবাদের SEO স্কোর আপডেট করা হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function updateCategorySeo(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);

        $category->update($data);
        ActivityLogger::log('seo.category_updated', "বিভাগের SEO আপডেট: {$category->name_bn}", $category);

        return response()->json([
            'message' => "“{$category->name_bn}” বিভাগের SEO তথ্য সংরক্ষিত হয়েছে।",
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function storeRedirect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_path' => ['required', 'string', 'max:255'],
            'to_url' => ['nullable', 'string', 'max:500'],
            'status_code' => ['required', Rule::in([301, 302, 410])],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $fromPath = SeoRedirect::normalizePath($validated['from_path']);
        if ($fromPath === '/' || str_starts_with($fromPath, '/admin')) {
            return response()->json([
                'message' => 'হোমপেজ (/) বা /admin পাথে রিডাইরেক্ট তৈরি করা যাবে না।',
            ], 422);
        }

        if ((int) $validated['status_code'] !== 410) {
            $toUrl = trim((string) ($validated['to_url'] ?? ''));
            if ($toUrl === '' || (! str_starts_with($toUrl, '/') && ! preg_match('/^https?:\/\//i', $toUrl))) {
                return response()->json([
                    'message' => '৩০০/৩০২ রিডাইরেক্টের জন্য সঠিক গন্তব্য পাথ (/...) বা URL (https://...) দিন।',
                ], 422);
            }
            if (SeoRedirect::normalizePath($toUrl) === $fromPath) {
                return response()->json([
                    'message' => 'সোর্স ও গন্তব্য একই হতে পারবে না।',
                ], 422);
            }
            $validated['to_url'] = $toUrl;
        } else {
            $validated['to_url'] = null;
        }

        if (SeoRedirect::query()->where('from_path', $fromPath)->exists()) {
            return response()->json([
                'message' => 'এই সোর্স পাথের জন্য ইতিমধ্যেই একটি রিডাইরেক্ট রয়েছে।',
            ], 422);
        }

        $redirect = SeoRedirect::create([
            'from_path' => $fromPath,
            'to_url' => $validated['to_url'],
            'status_code' => (int) $validated['status_code'],
            'note' => $validated['note'] ?? null,
            'is_active' => true,
        ]);

        ActivityLogger::log('seo.redirect_created', "SEO রিডাইরেক্ট তৈরি ({$redirect->status_code}): {$redirect->from_path}", $redirect);

        return response()->json([
            'message' => 'রিডাইরেক্ট সফলভাবে যুক্ত হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ], 201);
    }

    public function toggleRedirect(SeoRedirect $redirect): JsonResponse
    {
        $redirect->update(['is_active' => ! $redirect->is_active]);
        ActivityLogger::log('seo.redirect_toggled', "রিডাইরেক্ট টগল: {$redirect->from_path}", $redirect);

        return response()->json([
            'message' => 'রিডাইরেক্ট অবস্থা আপডেট হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function destroyRedirect(SeoRedirect $redirect): JsonResponse
    {
        $path = $redirect->from_path;
        $redirect->delete();
        ActivityLogger::log('seo.redirect_deleted', "রিডাইরেক্ট মুছে ফেলা হয়েছে: {$path}");

        return response()->json([
            'message' => 'রিডাইরেক্ট মুছে ফেলা হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function refreshSitemaps(): JsonResponse
    {
        foreach ([
            CacheKeys::FEED_RSS,
            CacheKeys::FEED_SITEMAP,
            CacheKeys::FEED_SITEMAP_NEWS,
            CacheKeys::FEED_SITEMAP_IMAGES,
            CacheKeys::FEED_SITEMAP_VIDEOS,
            CacheKeys::ROBOTS_TXT,
        ] as $key) {
            Cache::forget($key);
        }

        // Pre-warm all XML sitemaps cleanly
        $this->feedService->buildSitemapIndex();
        $this->feedService->buildNewsSitemap();
        $this->feedService->buildImageSitemap();
        $this->feedService->buildVideoSitemap();
        $this->feedService->buildRss();

        ActivityLogger::log('seo.sitemaps_refreshed', 'সকল XML সাইটম্যাপ ও RSS ফিড পুনর্নির্মাণ করা হয়েছে।');

        return response()->json([
            'message' => 'সকল সাইটম্যাপ (Main, Google News, Image, Video ও RSS) সফলভাবে রিফ্রেশ হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function pingIndexNow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'urls' => ['nullable', 'string', 'max:4000'],
        ]);

        $rawLines = trim((string) ($validated['urls'] ?? ''));
        if ($rawLines !== '') {
            $urls = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $rawLines) ?: [])));
        } else {
            $urls = Article::query()
                ->published()
                ->with(['category:id,slug', 'subcategory:id,slug'])
                ->orderByDesc('published_at')
                ->limit(15)
                ->get(['id', 'category_id', 'subcategory_id'])
                ->map(fn (Article $a) => url($a->url))
                ->prepend(url('/'))
                ->values()
                ->all();
        }

        $result = $this->indexNow->submitUrls($urls);
        ActivityLogger::log('seo.indexnow_ping', $result['message']);

        return response()->json([
            'message' => $result['message'],
            'ok' => $result['ok'],
        ], $result['ok'] ? 200 : 422);
    }

    public function generateIndexNowKey(): JsonResponse
    {
        $key = $this->indexNow->generateKey();
        ActivityLogger::log('seo.indexnow_key_generated', 'নতুন IndexNow API Key তৈরি করা হয়েছে।');

        return response()->json([
            'message' => 'নতুন IndexNow Key তৈরি হয়েছে এবং ভেরিফিকেশন রুট সক্রিয় হয়েছে।',
            'key' => $key,
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.meta_description' => ['nullable', 'string', 'max:320'],
            'settings.meta_keywords' => ['nullable', 'string', 'max:500'],
            'settings.seo_google_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]*$/'],
            'settings.seo_bing_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]*$/'],
            'settings.seo_yandex_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]*$/'],
            'settings.seo_fb_app_id' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]*$/'],
            'settings.seo_twitter_handle' => ['nullable', 'string', 'max:32', 'regex:/^@?[A-Za-z0-9_]*$/'],
            'settings.seo_geo_region' => ['nullable', 'string', 'max:16'],
            'settings.seo_geo_placename' => ['nullable', 'string', 'max:120'],
            'settings.seo_publishing_principles_url' => ['nullable', 'url', 'max:300'],
            'settings.seo_masthead_url' => ['nullable', 'url', 'max:300'],
            'settings.seo_indexnow_auto' => ['nullable', Rule::in(['0', '1', 0, 1])],
        ]);

        foreach ($validated['settings'] as $key => $val) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['group' => 'seo', 'value' => (string) ($val ?? '')]
            );
        }

        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('seo.settings_updated', 'গ্লোবাল SEO ও ভেরিফিকেশন সেটিংস আপডেট করা হয়েছে।');

        return response()->json([
            'message' => 'গ্লোবাল SEO ও ভেরিফিকেশন সেটিংস সংরক্ষিত হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    public function updateRobots(Request $request): JsonResponse
    {
        if ($request->boolean('reset_default')) {
            SiteSetting::query()->where('key', 'seo_robots_txt')->delete();
            Cache::forget(CacheKeys::ROBOTS_TXT);
            $content = $this->feedService->defaultRobotsTxt();
            @file_put_contents(public_path('robots.txt'), $content);
            ActivityLogger::log('seo.robots_reset', 'robots.txt ডিফল্ট ফরম্যাটে রিসেট করা হয়েছে।');

            return response()->json([
                'message' => 'robots.txt প্রস্তাবিত বাংলাদেশ নিউজ ডিফল্টে রিসেট হয়েছে।',
                'payload' => $this->buildAuditPayload(),
            ]);
        }

        $validated = $request->validate([
            'robots_txt' => ['required', 'string', 'max:5000'],
        ]);

        $clean = trim(str_replace("\r\n", "\n", $validated['robots_txt']))."\n";
        SiteSetting::updateOrCreate(
            ['key' => 'seo_robots_txt'],
            ['group' => 'seo', 'value' => trim($clean)]
        );
        Cache::forget(CacheKeys::ROBOTS_TXT);
        @file_put_contents(public_path('robots.txt'), $clean);

        ActivityLogger::log('seo.robots_updated', 'কাস্টম robots.txt আপডেট করা হয়েছে।');

        return response()->json([
            'message' => 'robots.txt সফলভাবে সংরক্ষণ ও পাবলিশ হয়েছে।',
            'payload' => $this->buildAuditPayload(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAuditPayload(): array
    {
        $published = Article::query()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,slug'])
            ->withCount('tags')
            ->orderByDesc('published_at')
            ->limit(250)
            ->get();

        $totalPublished = $published->count();
        $scoreSum = 0;
        $missingMeta = 0;
        $missingImage = 0;
        $missingFocus = 0;
        $thinArticles = 0;
        $needsWork = [];

        foreach ($published as $art) {
            $analysis = $this->analyzer->analyze([
                'title' => $art->title,
                'meta_title' => $art->meta_title,
                'excerpt' => $art->excerpt,
                'meta_description' => $art->meta_description,
                'body_html' => $art->body_html,
                'focus_keyword' => $art->focus_keyword,
                'featured_image_id' => $art->featured_image_id,
                'image_caption' => $art->image_caption,
                'tag_count' => (int) $art->tags_count,
            ]);

            $score = $analysis['score'];
            $scoreSum += $score;
            if (empty($art->meta_description)) {
                $missingMeta++;
            }
            if (empty($art->featured_image_id)) {
                $missingImage++;
            }
            if (empty($art->focus_keyword)) {
                $missingFocus++;
            }
            if ($analysis['word_count'] < 150) {
                $thinArticles++;
            }

            $needsWork[] = [
                'id' => $art->id,
                'title' => $art->title,
                'category_bn' => $art->category?->name_bn ?? '—',
                'url' => $art->url,
                'edit_url' => route('admin.articles.edit', $art),
                'score' => $score,
                'score_bn' => BanglaHelper::toBnDigits($score),
                'grade' => $analysis['grade'],
                'grade_bn' => $analysis['grade_bn'],
                'word_count' => $analysis['word_count'],
                'word_count_bn' => BanglaHelper::toBnDigits($analysis['word_count']),
                'focus_keyword' => $art->focus_keyword ?? '',
                'meta_title' => $art->meta_title ?? '',
                'meta_description' => $art->meta_description ?? '',
                'meta_keywords' => $art->meta_keywords ?? '',
                'meta_robots' => $art->meta_robots ?? '',
                'canonical_url' => $art->canonical_url ?? '',
                'has_image' => ! empty($art->featured_image_id),
            ];
        }

        usort($needsWork, fn ($a, $b) => $a['score'] <=> $b['score']);

        $avgScore = $totalPublished > 0 ? (int) round($scoreSum / $totalPublished) : 0;
        $news48hCount = Article::query()->published()->where('published_at', '>=', now()->subHours(48))->count();
        $galleryCount = Schema::hasTable('photo_galleries') ? PhotoGallery::query()->published()->count() : 0;
        $videoCount = Video::query()->published()->count();

        $redirects = Schema::hasTable('seo_redirects')
            ? SeoRedirect::query()->orderByDesc('id')->limit(100)->get()->map(fn (SeoRedirect $r): array => [
                'id' => $r->id,
                'from_path' => $r->from_path,
                'to_url' => $r->to_url ?? '',
                'status_code' => $r->status_code,
                'hits' => $r->hits,
                'hits_bn' => BanglaHelper::toBnDigits($r->hits),
                'last_hit_bn' => $r->last_hit_at ? BanglaHelper::relativeTimeBn($r->last_hit_at) : '—',
                'is_active' => (bool) $r->is_active,
                'note' => $r->note ?? '',
            ])->values()->all()
            : [];

        $categories = Category::query()
            ->active()
            ->with('parent:id,name_bn')
            ->orderBy('parent_id')
            ->orderBy('nav_order')
            ->get(['id', 'parent_id', 'name_bn', 'slug', 'meta_title', 'meta_description'])
            ->map(fn (Category $c): array => [
                'id' => $c->id,
                'name_bn' => $c->parent ? "{$c->parent->name_bn} → {$c->name_bn}" : $c->name_bn,
                'slug' => $c->slug,
                'meta_title' => $c->meta_title ?? '',
                'meta_description' => $c->meta_description ?? '',
            ])
            ->values()
            ->all();

        $allSettings = SiteSetting::query()->pluck('value', 'key')->all();
        $indexNowKey = $this->indexNow->getKey();

        return [
            'summary' => [
                'avg_score' => $avgScore,
                'avg_score_bn' => BanglaHelper::toBnDigits($avgScore),
                'total_published' => $totalPublished,
                'total_published_bn' => BanglaHelper::toBnDigits($totalPublished),
                'missing_meta' => $missingMeta,
                'missing_meta_bn' => BanglaHelper::toBnDigits($missingMeta),
                'missing_image' => $missingImage,
                'missing_image_bn' => BanglaHelper::toBnDigits($missingImage),
                'missing_focus' => $missingFocus,
                'missing_focus_bn' => BanglaHelper::toBnDigits($missingFocus),
                'thin_articles' => $thinArticles,
                'thin_articles_bn' => BanglaHelper::toBnDigits($thinArticles),
                'active_redirects' => collect($redirects)->where('is_active', true)->count(),
                'active_redirects_bn' => BanglaHelper::toBnDigits(collect($redirects)->where('is_active', true)->count()),
                'news_48h_bn' => BanglaHelper::toBnDigits($news48hCount),
                'gallery_count_bn' => BanglaHelper::toBnDigits($galleryCount),
                'video_count_bn' => BanglaHelper::toBnDigits($videoCount),
            ],
            'audit_articles' => array_slice($needsWork, 0, 40),
            'categories' => $categories,
            'redirects' => $redirects,
            'sitemaps' => [
                ['label' => 'প্রধান XML সাইটম্যাপ (URL + ছবি)', 'url' => url('/sitemap.xml'), 'hint' => 'সকল সংবাদ, বিভাগ, পেজ ও ছবিঘর'],
                ['label' => 'Google News সাইটম্যাপ (৪৮ ঘণ্টা)', 'url' => url('/news-sitemap.xml'), 'hint' => 'Google News Publisher Center-এর জন্য'],
                ['label' => 'Image সাইটম্যাপ (Google Images)', 'url' => url('/image-sitemap.xml'), 'hint' => 'সংবাদ ও ছবিঘরের উচ্চ-রেজোলিউশন ছবি'],
                ['label' => 'Video সাইটম্যাপ (মাল্টিমিডিয়া)', 'url' => url('/video-sitemap.xml'), 'hint' => 'YouTube ভিডিও গ্যালারি'],
                ['label' => 'RSS 2.0 নিউজ ফিড', 'url' => url('/rss/rss.xml'), 'hint' => 'Google News ও ফিড রিডার'],
                ['label' => 'Robots.txt (ক্রলার নীতি)', 'url' => url('/robots.txt'), 'hint' => 'ডাইনামিক সার্চ ইঞ্জিন নির্দেশনা'],
            ],
            'robots_txt' => $this->feedService->buildRobotsTxt(),
            'indexnow' => [
                'key' => $indexNowKey ?? '',
                'key_url' => $indexNowKey ? url("/{$indexNowKey}.txt") : '',
                'auto' => ($allSettings['seo_indexnow_auto'] ?? '0') === '1',
            ],
            'settings' => [
                'meta_description' => $allSettings['meta_description'] ?? '',
                'meta_keywords' => $allSettings['meta_keywords'] ?? '',
                'seo_google_verification' => $allSettings['seo_google_verification'] ?? '',
                'seo_bing_verification' => $allSettings['seo_bing_verification'] ?? '',
                'seo_yandex_verification' => $allSettings['seo_yandex_verification'] ?? '',
                'seo_fb_app_id' => $allSettings['seo_fb_app_id'] ?? '',
                'seo_twitter_handle' => $allSettings['seo_twitter_handle'] ?? '',
                'seo_geo_region' => $allSettings['seo_geo_region'] ?? 'BD',
                'seo_geo_placename' => $allSettings['seo_geo_placename'] ?? 'Dhaka, Bangladesh',
                'seo_publishing_principles_url' => $allSettings['seo_publishing_principles_url'] ?? '',
                'seo_masthead_url' => $allSettings['seo_masthead_url'] ?? '',
                'seo_indexnow_auto' => $allSettings['seo_indexnow_auto'] ?? '0',
            ],
        ];
    }
}
