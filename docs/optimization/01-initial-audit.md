# 01 — Initial Architecture, Performance & Security Audit

**Project:** Bangla Mail News Portal (`c:\xampp\htdocs\ProDo\Newspaper`)  
**Audit Date:** 2026-12-31  
**Baseline Test Suite:** `php artisan test` → **93 passed (1,089 assertions)** in 62.02s  
**Baseline Build:** `npm run build` → **97 modules transformed** in 2.00s

---

## 1. Technology Stack & Environment

| Layer | Detected Version / Configuration |
| :--- | :--- |
| **PHP** | `8.2.12` (XAMPP Windows ZTS CLI; extensions: `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`; no `opcache`/`redis`/`apcu` active in local CLI) |
| **Laravel** | `12.78.0` (`laravel/framework ^12.0`) |
| **Inertia.js** | Not installed — architecture is **Laravel Blade SSR + Vue 3 Interactive Islands** (ADR-001) |
| **Vue.js** | `3.5.48` (`@vitejs/plugin-vue ^6.1.2`) |
| **Vite** | `7.3.8` (`laravel-vite-plugin ^2.0.0`) |
| **Tailwind CSS** | `4.0.0` (`@tailwindcss/vite ^4.0.0`) |
| **Database** | MariaDB `10.4.32` (XAMPP local; `utf8mb4_unicode_ci`). Local MySQL daemon was stopped during CLI audit; baseline query counts & response timings were measured reproducibly on seeded in-memory SQLite (`DatabaseSeeder`, 40+ articles, 64 districts) matching `phpunit.xml`. |
| **Cache / Session / Queue** | `.env.example` configures `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=sync`. Redis is optional / unavailable on shared hosting (ADR-004). |
| **Hosting Target** | Windows XAMPP (local dev) & cPanel / LiteSpeed shared hosting (zero Node.js runtime in production). |
| **Key Packages** | `intervention/image ^3.11` (GD), `ezyang/htmlpurifier ^4.19`, `@fontsource/noto-serif-bengali ^6.0.0`, `axios ^1.11.0` (bundled via `bootstrap.js` but **unused** across codebase). |
| **Dependency Vulnerabilities** | `composer audit`: **0 advisories**; `npm audit --omit=dev`: **0 vulnerabilities**. |

---

## 2. Existing Architecture Summary

- **Public SSR:** 13 public controllers (`HomeController`, `ArticleController`, `CategoryController`, `TopicController`, `SearchController`, `ArchiveController`, `AuthorController`, `PageController`, `PhotoGalleryController`, `PollController`, `UtilityController`, `FeedController`, `ImageController`, `AdTrackingController`) rendering Blade views via `layouts/app.blade.php` + `PublicLayoutComposer`.
- **Public API (`/api/v1/*`):** 7 controllers (`NewsApiController`, `SearchApiController`, `DistrictApiController`, `PrayerApiController`, `ViewTrackingController`, `PollApiController`, `AdApiController`) with per-route rate limiting (`throttle:10–60,1`).
- **Editorial Admin Panel (`/admin/*`):** 21 controllers with RBAC (`super_admin`, `editor`, `sub_editor`, `reporter`), `ArticlePolicy`, `UserPolicy`, `EnsureUserIsActive`, and `ActivityLogger`.
- **Vue 3 Islands:** 13 lazy-loaded public islands in `resources/js/app.js` and 13 lazy-loaded admin islands in `resources/js/admin.js`.
- **Caching & Invalidation:** Explicit `CacheKeys` constants (zero `Cache::tags()` usage) with 10 Eloquent observers (`ArticleObserver`, `CategoryObserver`, `TagObserver`, `VideoObserver`, `AdSlotObserver`, `SiteSettingObserver`, `PageObserver`, `PhotoGalleryObserver`, `PollObserver`, `SeoRedirectObserver`).
- **Image Pipeline:** Whitelisted presets (`thumb_sm`, `card_md`, `lead_lg`, `hero_xl`) + `1200×625` OG banner written to `public/cache/img/` and bypassed via `public/.htaccess`.

---

## 3. Measured Performance Baseline

### 3.1 Backend Query Counts & Response Sizes (Seeded SQLite, `CACHE_STORE=array`)

| Route | Cache State | HTTP | Time (ms) | DB Queries | Response Bytes | Key Observation |
| :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `/` (Homepage) | Cold | 200 | 101.55 | **81** | 162,800 | N per-category queries + `SELECT *` incl. `body_html` |
| `/` (Homepage) | Warm | 200 | 34.69 | **9** | 162,800 | **9/9 queries are redundant `Schema::hasTable()` checks** |
| `/education/40` (Article) | Cold | 200 | 20.88 | 14 | 75,849 | Loads full article + related (`SELECT *`) |
| `/education/40` (Article) | Warm | 200 | 13.86 | **4** | 75,849 | **4/4 queries are redundant `Schema::hasTable()` checks** |
| `/national` (Category) | Warm | 200 | 13.11 | **9** | 59,286 | Uncached category feed + 3 `Schema::hasTable()` + `body_html` |
| `/latest-news` | Warm | 200 | 18.12 | 9 | 83,770 | Uncached + `SELECT *` incl. `body_html` |
| `/api/v1/news/latest` | Warm | 200 | 5.14 | 0 | 7,808 | Cached (no `Cache-Control` HTTP header) |
| `/api/v1/news/popular?window=24h` | Warm | 200 | 2.12 | 0 | 7,041 | Cached (no `Cache-Control` HTTP header) |
| `/admin` (Dashboard) | Warm | 200 | 22.35 | **35** | 41,107 | 5 separate `COUNT(*)` queries + `body_html` on 36 rows |
| `/admin/articles` | Warm | 200 | 28.80 | **17** | 150,784 | 5 separate `COUNT(*)` queries + `body_html` on 20 rows |
| `/admin/analytics/data?days=30` | Warm | 200 | 21.50 | **80** | 19,730 | **Massive N+1 (2N categories + 3N authors) + broken MySQL column names** |
| `/admin/media?format=json` | Warm | 200 | 10.10 | 10 | 25,158 | 6 stats queries run on every filter/page change |

### 3.2 Serialized Cache Payload Size

- `CacheKeys::HOME_PAYLOAD` serialized size: **888,113 bytes (~888 KB)** for only 40 seeded articles, because `articles.body_html` (`longText`) is selected on every homepage card query.

### 3.3 Frontend Vite Bundle Baseline

| Asset | Raw Size | Gzip Size | Observation |
| :--- | :---: | :---: | :--- |
| `runtime-dom.esm-bundler.js` | **147.28 kB** | **55.99 kB** | Includes unused `axios` (~35–40 kB) imported in `resources/js/bootstrap.js` |
| `app.css` | 118.80 kB | 21.43 kB | Tailwind CSS v4 + Noto Serif Bengali `@font-face` |
| `app.js` | 6.77 kB | 2.60 kB | Public island loader + smooth nav |
| `admin.js` | 2.46 kB | 0.91 kB | Admin island loader |
| Public islands (13 chunks) | 1.05–10.22 kB each | 0.70–3.71 kB each | Properly code-split via dynamic `import()` |
| Fonts (3 Bengali weights) | 56.7–69.5 kB each | — | Self-hosted WOFF2 |

---

## 4. Identified Problems & Root Causes

### 4.1 Critical Security & Production Stability Issues (P0)

1. **MySQL Production Crash in `AnalyticsController::buildPayload()`** (`app/Http/Controllers/Admin/AnalyticsController.php:129-130`):  
   Queries `AdSlot::query()->sum('impressions')` and `sum('clicks')`, whereas the actual schema columns (`2026_12_29_000015_upgrade_ad_slots_table.php`) are `impressions_count` and `clicks_count`. SQLite silently returned `0` due to double-quoted string fallback, masking a guaranteed `SQLSTATE[42S22] Unknown column` HTTP 500 crash on MySQL/MariaDB.
2. **JSON-LD `<script>` Breakout XSS Vector** (`resources/views/layouts/app.blade.php:142`):  
   `{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}` omits `JSON_HEX_TAG`. Any article title, excerpt, or FAQ text containing `</script>` can break out of `<script type="application/ld+json">` and inject arbitrary script.
3. **CSV Formula Injection (CWE-1236) in Analytics Export** (`app/Http/Controllers/Admin/AnalyticsController.php:55-80`):  
   Article titles and author names written to CSV are not neutralized against leading `=`, `+`, `-`, `@`, `\t`, `\r` spreadsheet formula triggers.
4. **Unpublished Article Exposure in OG Banner Endpoint** (`app/Http/Controllers/Public/ImageController.php:27`):  
   `/img/og-banner/{article}` uses unconstrained route model binding and generates/serves OG banners for `draft` and `scheduled` articles without checking publication status.
5. **Concurrent Vote Race Condition & Non-HttpOnly Poll Cookie** (`app/Http/Controllers/Api/V1/PollApiController.php`):  
   Check-then-insert on `poll_votes` can throw an unhandled `UniqueConstraintViolationException` (500) under concurrent double-clicks; `bm_poll_{id}` cookie is set with `httpOnly: false` even though client JS never reads `document.cookie`.

### 4.2 High-Impact Database & Backend Performance Issues (P1)

6. **Per-Request `Schema::hasTable()` Overhead (9 queries on warm `/`, 4 on warm article)**:  
   `HomeController`, `PublicLayoutComposer`, `HomePageService`, `SeoSchemaService`, and `AppServiceProvider` run `Schema::hasTable()` outside cache callbacks on every request.
7. **`SELECT *` Including `body_html` on All Listing & Homepage Queries (`888 KB` cache blob)**:  
   `HomePageService`, `ArticleService`, `CategoryController`, `ArchiveController`, `AuthorController`, `TopicController`, `DashboardController`, and `Admin\ArticleController` fetch `body_html` (`longText`) for summary cards, bloating DB I/O, RAM, and serialized cache size by ~80%.
8. **80-Query N+1 Storm in `AnalyticsController::buildPayload()`**:  
   Runs 2 queries per category + 3 queries per author + 4 separate KPI queries instead of 3 grouped aggregate queries.
9. **35-Query Admin Dashboard & Redundant `COUNT(*)` Queries**:  
   `DashboardController` and `Admin\ArticleController` run 5 separate `COUNT(*)` queries on `articles`; `layouts.admin` composer runs 2 uncached `COUNT(*)` + 2 `Schema::hasTable()` queries on every admin page.
10. **Unused `axios` Bundled in Critical Public JS (`~35–40 kB` wasted)**:  
    `resources/js/bootstrap.js` imports `axios` into both `app.js` and `admin.js`, even though 0 components use `axios`.
11. **Missing Composite Database Indexes**:  
    - `articles(author_id, status, published_at)` for author pages & analytics grouping
    - `articles(status, view_count)` for fallback popular & top stories queries
    - `articles(status, updated_at)` for admin dashboard draft/recent queues
    - `ad_slots(is_active, priority)` for `HomePageService::getActiveAds()`
    - `article_views_daily(view_date, article_id, views)` covering index for range aggregations
12. **Uncached Category First Pages**:  
    `CacheKeys::categoryPage($slug, $page)` is already defined and invalidated by `ArticleObserver`, but `CategoryController::show()` never uses it.

### 4.3 Frontend UX, Core Web Vitals & Delivery Issues (P2)

13. **Missing `AbortController`, Race-Condition Guard & Error/Retry States in Vue Islands**:  
    `SearchWidget.vue`, `LatestPopularWidget.vue`, and `BangladeshMap.vue` do not cancel stale requests with `AbortController`, lack matched skeleton loaders, and `SearchWidget`/`LatestPopularWidget` lack error/retry states.
14. **No Optimistic UI on `PollWidget.vue`**:  
    Voting waits for server round-trip before animating results; needs optimistic update with rollback on error and double-submit guard.
15. **Unthrottled Scroll Layout Thrashing in `ArticleToolbar.vue`**:  
    Calls `getBoundingClientRect()` and `offsetHeight` on every raw `scroll` event without `requestAnimationFrame` throttling.
16. **Missing Compression (`mod_deflate` / `mod_brotli`) in `public/.htaccess` & Missing HTTP `Cache-Control` on Public Read APIs**:  
    Shared hosting Apache/LiteSpeed `.htaccess` lacks text compression rules for HTML/CSS/JS/JSON/XML/SVG; `/api/v1/news/*` and `/api/v1/prayer-times` omit `Cache-Control: public, max-age=...` headers.
17. **Security Headers Hardening**:  
    `SecurityHeadersMiddleware` lacks conditional `Strict-Transport-Security` (when `$request->isSecure()`), `X-Permitted-Cross-Domain-Policies: none`, and `Cross-Origin-Opener-Policy: same-origin-allow-popups`.
18. **Health Check & Reliability**:  
    `/up` exists (Laravel built-in), but there is no structured `/api/v1/health` (or DB+cache readiness verification) and `ArticleService::recordView()` performs 2 queries instead of 1 upsert on first daily hit.

---

## 5. Infrastructure Limitations (Documented for Production)

- **Shared Hosting (cPanel / LiteSpeed):** No persistent Node.js runtime, no guaranteed Redis/Memcached, no multi-node load balancer. All implemented optimizations strictly preserve zero-Node production compatibility, zero `Cache::tags()`, and `file`/`database` cache compatibility.
- **OPcache / PHP-FPM / HTTP/3 / Cloudflare CDN:** Controlled at host/cPanel/Cloudflare level; documented in the final report with exact `.htaccess` and cPanel recommendations.
