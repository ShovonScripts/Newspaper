<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdSlotController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CacheController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommandCenterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EditorialCalendarController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PhotoGalleryController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SystemToolsController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    // Guest Authentication Routes
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login.store');
    });

    // Authenticated Admin Routes
    Route::middleware(['auth', 'active_user'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
        Route::post('/dashboard/quick-draft', [DashboardController::class, 'quickDraft'])->name('dashboard.quick-draft');
        Route::post('/dashboard/quick-action', [DashboardController::class, 'quickAction'])
            ->middleware('role:super_admin,editor')
            ->name('dashboard.quick-action');

        // Global Command Palette Search & Live Newsroom Notifications
        Route::get('/command-search', [CommandCenterController::class, 'search'])->name('command.search');
        Route::get('/notifications', [CommandCenterController::class, 'notifications'])->name('notifications');

        // Editorial Publishing Calendar (all staff can view; editor+ can reschedule / quick-create)
        Route::get('/calendar', [EditorialCalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/data', [EditorialCalendarController::class, 'data'])->name('calendar.data');

        // Personal Profile & Password
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Inline article search for ArticleEditor ("আরও পড়ুন")
        Route::get('/articles/search-inline', [ArticleController::class, 'searchInline'])->name('articles.search-inline');

        // Lead, Breaking & Special managers + Bulk/Quick actions (editor+)
        Route::middleware('role:super_admin,editor')->group(function (): void {
            Route::get('/articles/leads', [ArticleController::class, 'leads'])->name('articles.leads');
            Route::put('/articles/leads', [ArticleController::class, 'updateLeads'])->name('articles.leads.update');
            Route::get('/articles/breaking', [ArticleController::class, 'breakingManager'])->name('articles.breaking');
            Route::put('/articles/breaking', [ArticleController::class, 'updateBreaking'])->name('articles.breaking.update');
            Route::put('/articles/special', [ArticleController::class, 'updateSpecial'])->name('articles.special.update');
            Route::post('/articles/bulk', [ArticleController::class, 'bulk'])->name('articles.bulk');
            Route::post('/articles/{article}/toggle', [ArticleController::class, 'toggleFlag'])->name('articles.toggle');
            Route::post('/articles/{article}/duplicate', [ArticleController::class, 'duplicate'])->name('articles.duplicate');
            Route::post('/articles/{id}/restore', [ArticleController::class, 'restore'])
                ->whereNumber('id')
                ->name('articles.restore');
        });

        // Draft/Scheduled Article Preview, Revision History & Safe Server Autosave (policy enforced in controller)
        Route::get('/articles/{article}/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::get('/articles/{article}/revisions', [ArticleController::class, 'revisions'])->name('articles.revisions');
        Route::post('/articles/{article}/revisions/{revision}/restore', [ArticleController::class, 'restoreRevision'])
            ->whereNumber('revision')
            ->name('articles.revisions.restore');
        Route::post('/articles/{article}/autosave', [ArticleController::class, 'autosave'])->name('articles.autosave');

        // Articles CRUD (fine-grained RBAC enforced in controller + ArticlePolicy)
        Route::resource('articles', ArticleController::class)->except(['show']);

        // Media library (all staff can list, upload, update metadata & move folders; editor+ can delete)
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::post('/media/bulk', [MediaController::class, 'bulk'])->name('media.bulk');
        Route::put('/media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::post('/media/{media}/transform', [MediaController::class, 'transform'])->name('media.transform');
        Route::delete('/media/{media}', [MediaController::class, 'destroy'])
            ->middleware('role:super_admin,editor')
            ->name('media.destroy');

        // Tags (JSON search open to all staff for TagSelector; mutations editor+)
        Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
        Route::middleware('role:super_admin,editor')->group(function (): void {
            Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
            Route::put('/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
            Route::post('/tags/{tag}/toggle-trending', [TagController::class, 'toggleTrending'])->name('tags.toggle-trending');
            Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

            Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
            Route::resource('categories', CategoryController::class)->except(['show']);

            Route::post('/videos/{video}/toggle', [VideoController::class, 'toggle'])->name('videos.toggle');
            Route::resource('videos', VideoController::class)->except(['show']);

            Route::post('/galleries/{gallery}/toggle', [PhotoGalleryController::class, 'toggle'])->name('galleries.toggle');
            Route::resource('galleries', PhotoGalleryController::class)->except(['show']);

            Route::post('/polls/{poll}/toggle', [PollController::class, 'toggle'])->name('polls.toggle');
            Route::resource('polls', PollController::class)->except(['show']);

            Route::post('/ads/{ad}/toggle', [AdSlotController::class, 'toggle'])->name('ads.toggle');
            Route::post('/ads/{ad}/reset-stats', [AdSlotController::class, 'resetStats'])->name('ads.reset-stats');
            Route::resource('ads', AdSlotController::class)->except(['show']);

            Route::post('/pages/{page}/toggle', [PageController::class, 'toggle'])->name('pages.toggle');
            Route::resource('pages', PageController::class)->except(['show']);

            Route::post('/cache/clear', [CacheController::class, 'clear'])->name('cache.clear');
            Route::post('/system/run-scheduler', [SystemToolsController::class, 'runScheduler'])->name('system.run-scheduler');

            // SEO Command Center (Editorial SEO Audit, Redirects, Sitemaps & IndexNow)
            Route::get('/seo', [SeoController::class, 'index'])->name('seo.index');
            Route::post('/seo/articles/{article}/quick-update', [SeoController::class, 'quickUpdateArticle'])->name('seo.articles.quick-update');
            Route::post('/seo/articles/recalculate', [SeoController::class, 'recalculateScores'])->name('seo.articles.recalculate');
            Route::put('/seo/categories/{category}', [SeoController::class, 'updateCategorySeo'])->name('seo.categories.update');
            Route::post('/seo/redirects', [SeoController::class, 'storeRedirect'])->name('seo.redirects.store');
            Route::post('/seo/redirects/{redirect}/toggle', [SeoController::class, 'toggleRedirect'])->name('seo.redirects.toggle');
            Route::delete('/seo/redirects/{redirect}', [SeoController::class, 'destroyRedirect'])->name('seo.redirects.destroy');
            Route::post('/seo/sitemaps/refresh', [SeoController::class, 'refreshSitemaps'])->name('seo.sitemaps.refresh');
            Route::post('/seo/indexnow/ping', [SeoController::class, 'pingIndexNow'])->name('seo.indexnow.ping');

            // Editorial Calendar Mutations & Newsroom Analytics Center (editor+)
            Route::post('/calendar/reschedule/{article}', [EditorialCalendarController::class, 'reschedule'])->name('calendar.reschedule');
            Route::post('/calendar/quick-schedule', [EditorialCalendarController::class, 'quickSchedule'])->name('calendar.quick-schedule');
            Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('/analytics/data', [AnalyticsController::class, 'data'])->name('analytics.data');
            Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
        });

        // Super Admin only
        Route::middleware('role:super_admin')->group(function (): void {
            Route::put('/seo/settings', [SeoController::class, 'updateSettings'])->name('seo.settings.update');
            Route::put('/seo/robots', [SeoController::class, 'updateRobots'])->name('seo.robots.update');
            Route::post('/seo/indexnow/generate-key', [SeoController::class, 'generateIndexNowKey'])->name('seo.indexnow.generate-key');
            Route::delete('/articles/{id}/force', [ArticleController::class, 'forceDelete'])
                ->whereNumber('id')
                ->name('articles.force-delete');

            Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
            Route::resource('users', UserController::class)->except(['show']);

            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/brand-assets', [SettingController::class, 'uploadBrandAsset'])->name('settings.brand-assets');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
            Route::post('/system/clear-image-cache', [SystemToolsController::class, 'clearImageCache'])->name('system.clear-image-cache');
        });
    });
});
