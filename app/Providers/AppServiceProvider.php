<?php

namespace App\Providers;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\Video;
use App\Observers\AdSlotObserver;
use App\Observers\ArticleObserver;
use App\Observers\CategoryObserver;
use App\Observers\PhotoGalleryObserver;
use App\Observers\PollObserver;
use App\Observers\SiteSettingObserver;
use App\Observers\TagObserver;
use App\Observers\VideoObserver;
use App\View\Composers\PublicLayoutComposer;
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
        PhotoGallery::observe(PhotoGalleryObserver::class);
        Poll::observe(PollObserver::class);

        View::composer(['layouts.app', 'components.trending-bar', 'components.ad-slot', 'pages.article'], PublicLayoutComposer::class);

        View::composer('layouts.admin', function ($view): void {
            $draftCount = 0;
            $scheduledCount = 0;
            try {
                if (Schema::hasTable('articles')) {
                    $draftCount = Article::query()->where('status', 'draft')->count();
                    $scheduledCount = Article::query()->where('status', 'scheduled')->count();
                }
            } catch (Throwable) {
                // Keep defaults safely.
            }

            $view->with([
                'adminDraftCount' => $draftCount,
                'adminScheduledCount' => $scheduledCount,
            ]);
        });
    }
}
