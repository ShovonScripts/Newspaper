<?php

namespace App\Providers;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\Video;
use App\Observers\AdSlotObserver;
use App\Observers\ArticleObserver;
use App\Observers\CategoryObserver;
use App\Observers\PageObserver;
use App\Observers\PhotoGalleryObserver;
use App\Observers\PollObserver;
use App\Observers\SeoRedirectObserver;
use App\Observers\SiteSettingObserver;
use App\Observers\TagObserver;
use App\Observers\VideoObserver;
use App\Support\CacheKeys;
use App\View\Composers\PublicLayoutComposer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Article::observe(ArticleObserver::class);
        Category::observe(CategoryObserver::class);
        Tag::observe(TagObserver::class);
        Video::observe(VideoObserver::class);
        AdSlot::observe(AdSlotObserver::class);
        SiteSetting::observe(SiteSettingObserver::class);
        Page::observe(PageObserver::class);
        PhotoGallery::observe(PhotoGalleryObserver::class);
        Poll::observe(PollObserver::class);
        SeoRedirect::observe(SeoRedirectObserver::class);

        View::composer(['layouts.app', 'components.trending-bar', 'components.ad-slot', 'pages.article'], PublicLayoutComposer::class);

        View::composer('layouts.admin', function ($view): void {
            $draftCount = 0;
            $scheduledCount = 0;
            $siteSettings = [];
            try {
                if (Schema::hasTable('articles')) {
                    $draftCount = Article::query()->where('status', 'draft')->count();
                    $scheduledCount = Article::query()->where('status', 'scheduled')->count();
                }
                if (Schema::hasTable('site_settings')) {
                    $siteSettings = Cache::remember(
                        CacheKeys::SITE_SETTINGS,
                        now()->addHours(24),
                        fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
                    );
                }
            } catch (Throwable) {
                // Keep defaults safely.
            }

            $view->with([
                'adminDraftCount' => $draftCount,
                'adminScheduledCount' => $scheduledCount,
                'adminSiteSettings' => $siteSettings,
            ]);
        });
    }
}
