<?php

use App\Http\Controllers\Public\AdTrackingController;
use App\Http\Controllers\Public\ArchiveController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\AuthorController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\FeedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ImageController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PhotoGalleryController;
use App\Http\Controllers\Public\PollController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\TopicController;
use App\Http\Controllers\Public\UtilityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Static & Utility Routes (MUST precede wildcard /{category} routes)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/latest-news', [CategoryController::class, 'latest'])->name('news.latest');
Route::get('/country-map', [UtilityController::class, 'countryMap'])->name('utility.country-map');
Route::get('/namaz-time', [UtilityController::class, 'namazTime'])->name('utility.namaz-time');
Route::get('/calendar', [UtilityController::class, 'calendar'])->name('utility.calendar');
Route::get('/converter', [UtilityController::class, 'converter'])->name('utility.converter');
Route::get('/photo', [PhotoGalleryController::class, 'index'])->name('photo.index');
Route::get('/photo/{id}', [PhotoGalleryController::class, 'show'])
    ->whereNumber('id')
    ->name('photo.show');
Route::get('/poll', [PollController::class, 'index'])->name('poll.index');
Route::get('/ad/click/{ad}', [AdTrackingController::class, 'click'])
    ->whereNumber('ad')
    ->middleware('throttle:60,1')
    ->name('ad.click');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/archive', [ArchiveController::class, 'index'])->name('archive');
Route::get('/topic/{slug}', [TopicController::class, 'show'])->name('topic.show');
Route::get('/author/{slug}', [AuthorController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('author.show');
Route::get('/page/{slug}', [PageController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('page.show');

// XML Feeds, Sitemaps, Robots & IndexNow Verification
Route::get('/rss/rss.xml', [FeedController::class, 'rss'])->name('feeds.rss');
Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('feeds.sitemap');
Route::get('/news-sitemap.xml', [FeedController::class, 'newsSitemap'])->name('feeds.news-sitemap');
Route::get('/image-sitemap.xml', [FeedController::class, 'imageSitemap'])->name('feeds.image-sitemap');
Route::get('/video-sitemap.xml', [FeedController::class, 'videoSitemap'])->name('feeds.video-sitemap');
Route::get('/robots.txt', [FeedController::class, 'robots'])->name('feeds.robots');
Route::get('/{key}.txt', [FeedController::class, 'indexNowKey'])
    ->where('key', '[a-f0-9]{32}')
    ->name('feeds.indexnow-key');

// Static-Cached Image Optimization & OG Banner Routes
Route::get('/img/resize/{preset}/{path}', [ImageController::class, 'resize'])
    ->where('preset', '[a-z_]+')
    ->where('path', '.*')
    ->name('img.resize');

Route::get('/img/og-banner/{article}', [ImageController::class, 'ogBanner'])
    ->whereNumber('article')
    ->name('img.og-banner');

// Admin Panel Routes (MUST precede wildcard /{category} routes)
require base_path('routes/admin.php');

/*
|--------------------------------------------------------------------------
| Wildcard Category & Canonical Article Routes (Register LAST)
|--------------------------------------------------------------------------
*/
Route::get('/{category}/{subcategory}/{id}', [ArticleController::class, 'showSub'])
    ->where(['category' => '(?!admin(?:/|$))[a-z0-9-]+', 'subcategory' => '[a-z0-9-]+'])
    ->whereNumber('id')
    ->name('article.show.sub');

Route::get('/{category}/{id}', [ArticleController::class, 'show'])
    ->where('category', '(?!admin(?:/|$))[a-z0-9-]+')
    ->whereNumber('id')
    ->name('article.show');

Route::get('/{category}/{subcategory}', [CategoryController::class, 'showSub'])
    ->where(['category' => '(?!admin(?:/|$))[a-z0-9-]+', 'subcategory' => '[a-z0-9-]+'])
    ->name('category.show.sub');

Route::get('/{category}', [CategoryController::class, 'show'])
    ->where('category', '(?!admin(?:/|$))[a-z0-9-]+')
    ->name('category.show');
