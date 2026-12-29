<?php

namespace App\Providers;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\Video;
use App\Observers\AdSlotObserver;
use App\Observers\ArticleObserver;
use App\Observers\CategoryObserver;
use App\Observers\SiteSettingObserver;
use App\Observers\TagObserver;
use App\Observers\VideoObserver;
use Illuminate\Support\ServiceProvider;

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
    }
}
