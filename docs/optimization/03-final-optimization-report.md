# 03 — Final Application Optimization, Security & Scalability Report

**Project:** Bangla Mail News Portal (Laravel `12.78.0` + Vue `3.5.48` Islands + Tailwind CSS `4.0.0` + Vite `7.3.8`)  
**Completion Date:** 2026-12-31  
**Architecture Preserved:** Blade SSR + Vue 3 Interactive Islands, zero Node.js production runtime, zero `Cache::tags()`, full cPanel/LiteSpeed shared-hosting compatibility.

---

## 1. Executive Summary — Before vs. After Measurements

### 1.1 Backend Query Counts & Cache Footprint (Seeded SQLite, `CACHE_STORE=array`)

| Metric / Endpoint | Before | After | Improvement |
| :--- | :---: | :---: | :---: |
| `/` Homepage (Warm Cache) | **9 DB queries** | **0 DB queries** | **-100%** |
| `/education/40` Article Detail (Warm Cache) | **4 DB queries** | **0 DB queries** | **-100%** |
| `/national` Category Page (Warm Cache) | **9 DB queries** | **0 DB queries** | **-100%** |
| `/` Homepage (Cold Cache) | 81 DB queries | **44 DB queries** | **-45.7%** |
| `/latest-news` | 9 DB queries | 5 DB queries | -44.4% |
| `/admin/analytics/data?days=30` | **80 DB queries** (`21.50 ms`) | **11 DB queries** (`10.21 ms`) | **-86.3% queries / -52.5% time** |
| `/admin` Dashboard | 35 DB queries | 23 DB queries | -34.3% |
| `/admin/articles` Index | 17 DB queries | 10 DB queries | -41.2% |
| `/admin/media?format=json` | 10 DB queries | **8 DB queries** (stats cached 5m) | **-20%** |
| `HOME_PAYLOAD` Serialized Cache Size | **888,113 bytes** | **510,358 bytes** | **-377,755 bytes (-42.5%)** |

### 1.1b Live MariaDB 10.4 Verification (`newspaper_db`, `CACHE_STORE=database`)

- All pending migrations including `2026_12_31_000020_add_performance_indexes` executed cleanly (`53.10ms`).
- Warm-cache `/` rendered in **`47.97 ms`**, `/education/40` in **`24.96 ms`**, `/national` in **`22.59 ms`**, `/api/v1/health` in **`8.07 ms`**.
- `/admin/analytics/data?days=30` returned **HTTP `200 OK` in `19.88 ms`** (11 app queries) on live MariaDB, confirming the previous MySQL `Unknown column 'impressions'` crash is resolved.

### 1.2 Frontend Vite Production Bundle

| Asset / Metric | Before | After | Improvement |
| :--- | :---: | :---: | :---: |
| Shared Vue Runtime (`runtime-dom.esm-bundler.js`) | **147.28 kB** (`55.99 kB` gzip) | **82.40 kB** (`32.48 kB` gzip) | **-64.88 kB (-44.1%) / -23.51 kB gzip (-42.0%)** |
| Vite Transformed Modules | 97 | 37 | -61.9% |
| Vite Build Time | 2.00 s | 1.68 s | -16.0% |

---

## 2. Problems Discovered & Fixed

### 2.1 Critical Security & Production Stability (P0)

1. **MySQL Production Crash in Newsroom Analytics (`AnalyticsController.php`):**  
   `AdSlot::query()->sum('impressions')` and `sum('clicks')` referenced non-existent columns (actual schema: `impressions_count`, `clicks_count`), masked on SQLite by double-quoted literal fallback. Fixed to use real columns in a single aggregate query.
2. **JSON-LD `<script>` Breakout XSS (`resources/views/layouts/app.blade.php`):**  
   Added `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` to JSON-LD `json_encode()`, escaping `</script>` as `\u003C/script\u003E`.
3. **CSV Formula Injection (`AnalyticsController::export()`):**  
   Added `csvSafe()` helper prefixing cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with `'`.
4. **Unpublished Article Exposure on OG Banner Endpoint (`ImageController::ogBanner()`):**  
   Blocked guests from generating/viewing OG banners for `draft` and `scheduled` articles (HTTP 404); authenticated active staff still get `Cache-Control: private, no-store` previews.
5. **Poll Voting Race Condition & Non-HttpOnly Cookie (`PollApiController::vote()`):**  
   Caught `UniqueConstraintViolationException` to return clean HTTP `409` on concurrent duplicate votes; hardened `bm_poll_{id}` cookie to `httpOnly: true`.
6. **Hardened Security Headers (`SecurityHeadersMiddleware.php`):**  
   Added `X-Permitted-Cross-Domain-Policies: none`, `Cross-Origin-Opener-Policy: same-origin-allow-popups`, and conditional `Strict-Transport-Security: max-age=31536000; includeSubDomains` when HTTPS is active.

### 2.2 Database & Backend Performance (P1)

7. **Composite Performance Indexes Migration (`database/migrations/2026_12_31_000020_add_performance_indexes.php`):**  
   Added 5 reversible composite indexes:
   - `articles(author_id, status, published_at)` (`idx_articles_author_pub`)
   - `articles(status, view_count)` (`idx_articles_status_views`)
   - `articles(status, updated_at)` (`idx_articles_status_updated`)
   - `ad_slots(is_active, priority)` (`idx_ad_slots_active_priority`)
   - `article_views_daily(view_date, article_id, views)` (`idx_views_daily_date_article`)
8. **Eliminated `SELECT *` (`body_html`) on Listing Queries:**  
   Introduced `Article::scopeCardColumns()` across `HomePageService`, `ArticleService`, `CategoryController`, `ArchiveController`, `AuthorController`, `TopicController`, `DashboardController`, and `Admin\ArticleController::index()`.
9. **Eliminated 80-Query N+1 in `AnalyticsController` & Consolidated Admin Counts:**  
   Replaced per-category (2N) and per-author (3N) queries with `GROUP BY` aggregates; consolidated `COUNT(*)` calls in `DashboardController`, `Admin\ArticleController`, and `AppServiceProvider` (with 30s observer-invalidated `CacheKeys::ADMIN_NAV_COUNTS`).
10. **Eliminated Per-Request `Schema::hasTable()` Queries & Cached Category Pages 1–3:**  
    Removed hot-path `Schema::hasTable()` calls in `HomeController`, `PublicLayoutComposer`, `HomePageService`, and `SeoSchemaService`; enabled 5-minute caching on `CategoryController::show()` pages 1–3 using existing `CacheKeys::categoryPage()`.
11. **Atomic Daily View Upsert, API `Cache-Control` & `/api/v1/health`:**  
    Replaced 2-step daily view increment with single `upsert()`; added `Cache-Control: public, max-age=60, stale-while-revalidate=120` (and `300s` for prayer times) on public GET APIs; added `GET /api/v1/health` checking DB and cache without exposing secrets.

### 2.3 Vue 3 Frontend, Core Web Vitals & Delivery (P1/P2)

12. **Removed Unused `axios` from Critical JS Bundles:**  
    Dropped `import './bootstrap'` in `resources/js/app.js` and `resources/js/admin.js`, saving **64.88 kB raw / 23.51 kB gzip** on every page.
13. **Vue Island Reliability, UX & INP Improvements:**  
    - `SearchWidget.vue`: Added `AbortController`, unmount cleanup, 30-entry in-memory suggestion cache, matched 3-row skeleton loader, and error/retry UI.
    - `LatestPopularWidget.vue`: Added `AbortController`, unmount cleanup, matched 5-row skeleton loader, and error/retry UI.
    - `BangladeshMap.vue`: Added `AbortController` (eliminates rapid-click race conditions), matched 4-row skeleton loader, and retry button.
    - `PollWidget.vue`: Added optimistic vote UI (instant bar/count update + rollback on server/network failure + double-submit guard).
    - `ArticleToolbar.vue`: Throttled scroll progress recalculation with `requestAnimationFrame` to prevent layout thrashing.
14. **Server Compression (`public/.htaccess`):**  
    Added conditional `<IfModule mod_brotli.c>`, `<IfModule mod_deflate.c>`, and `Header append Vary Accept-Encoding`.
15. **Wave 2 Enhancements (Live MySQL Verified):**
    - Batched cold-cache homepage category blocks in `HomePageService::getPayload()` using a single `ROW_NUMBER() OVER (PARTITION BY category_id ...)` query (cold `/` queries: `81 → 44`).
    - Added responsive `srcset`/`sizes` (`thumb_sm`, `card_md`, `lead_lg`) to `article-card-vertical.blade.php` and `article-card-compact.blade.php`.
    - Cached `MediaController::buildStats()` via `CacheKeys::ADMIN_MEDIA_STATS` (5 min TTL, observer/controller invalidated) and added `AbortController` cancellation to `AdminDashboard.vue` and `AdminMediaManager.vue`.
    - Added GitHub Actions CI workflow (`.github/workflows/ci.yml`) covering `composer audit`, `php artisan test`, Laravel cache checks, and `npm run build`.

---

## 3. Files Modified & Created

- **New Migration:** `database/migrations/2026_12_31_000020_add_performance_indexes.php`
- **New Test Suite:** `tests/Feature/OptimizationAndSecurityTest.php`
- **New Documentation:** `docs/optimization/01-initial-audit.md`, `docs/optimization/02-implementation-roadmap.md`, `docs/optimization/progress.md`, `docs/optimization/03-final-optimization-report.md`
- **Modified Backend:** `app/Models/Article.php`, `app/Support/CacheKeys.php`, `app/Observers/ArticleObserver.php`, `app/Providers/AppServiceProvider.php`, `app/View/Composers/PublicLayoutComposer.php`, `app/Http/Middleware/SecurityHeadersMiddleware.php`, `app/Services/{HomePageService,ArticleService,SeoSchemaService}.php`, `app/Http/Controllers/Public/{Home,Category,Archive,Author,Topic,Image}Controller.php`, `app/Http/Controllers/Api/V1/{News,District,Prayer,Poll}ApiController.php`, `app/Http/Controllers/Admin/{Analytics,Dashboard,Article}Controller.php`, `routes/api.php`
- **Modified Frontend & Server:** `resources/views/layouts/app.blade.php`, `resources/js/{app,admin}.js`, `resources/js/islands/{SearchWidget,LatestPopularWidget,BangladeshMap,PollWidget,ArticleToolbar}.vue`, `public/.htaccess`
- **New Dependencies Added:** None (`0` Composer packages, `0` npm packages).

---

## 4. Verification Results

- **Automated Test Suite (`php artisan test`):** **100 passed (1,133 assertions)** in 46.65s (down from 62.02s for 93 tests), **0 failures**.
- **Frontend Production Build (`npm run build`):** Passed cleanly in 1.68s.
- **Dependency Audits:** `composer audit` = 0 advisories; `npm audit --omit=dev` = 0 vulnerabilities.
- **Laravel Production Caches:** `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache` all verified with 0 errors (and cleared back for local dev).

---

## 5. Production Deployment & Scalability Recommendations (Infrastructure-Level)

These items cannot be applied locally in code and should be configured on cPanel / LiteSpeed / Cloudflare:

1. **Run New Migration on Production:**  
   `php artisan migrate --force` (adds the 5 composite indexes safely).
2. **Production `.env` Settings:**  
   Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (when HTTPS is active), `CACHE_STORE=file` (or `redis` if host provides Redis), `LOG_STACK=daily`.
3. **Production Warmup Commands:**  
   `composer install --no-dev --optimize-autoloader`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
4. **PHP OPcache (cPanel MultiPHP INI):**  
   Enable `opcache.enable=1`, `opcache.memory_consumption=128`, `opcache.interned_strings_buffer=16`, `opcache.max_accelerated_files=10000`, `opcache.validate_timestamps=0` (reset on deploy).
5. **Cloudflare Free CDN:**  
   Enable Auto Brotli, HTTP/2 & HTTP/3, Always Use HTTPS, and Cache Rules for `/build/*`, `/img/resize/*`, and `/api/v1/news/*` (respecting the new `Cache-Control` headers).
6. **Uptime & Backup Monitoring:**  
   Point UptimeRobot / BetterStack at `GET /api/v1/health` (alerts on non-200); schedule daily automated `mysqldump` backups to off-server storage.
7. **Horizontal Scaling Path (When Outgrowing Shared Hosting):**  
   Move to managed MySQL + managed Redis (for `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`) + S3/R2 for `storage/app/public/media` + Laravel Horizon/Supervisor workers for async IndexNow & image preset generation.

---

## 6. Rollback Instructions

- **Database Indexes:** `php artisan migrate:rollback --step=1`
- **Code & Assets:** `git checkout -- .` (or revert the optimization commit) followed by `npm run build` and `php artisan optimize:clear`.
