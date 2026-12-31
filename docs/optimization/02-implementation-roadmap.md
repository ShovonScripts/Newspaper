# 02 — Prioritized Optimization & Security Implementation Roadmap

Tasks are ordered by **actual severity and impact** discovered in `01-initial-audit.md`.

---

## Phase A — P0 Critical Security & Production Stability

### Task A1: Fix `AnalyticsController` Broken MySQL Columns, CSV Formula Injection & 80-Query N+1
- **Priority:** `P0`
- **Problem:** `AnalyticsController::buildPayload()` sums non-existent `impressions`/`clicks` columns (MySQL 500), runs 80 queries via category/author N+1 loops, and `export()` is vulnerable to CSV formula injection.
- **Root Cause:** Column rename mismatch (`impressions_count`/`clicks_count`) masked by SQLite quirk; per-row Eloquent queries inside `.map()`.
- **Proposed Solution:** Fix column names to `impressions_count`/`clicks_count`; replace KPI, category, and author loops with 3 single-pass `GROUP BY` aggregate queries; sanitize CSV cells against leading `=`, `+`, `-`, `@`, `\t`, `\r`.
- **Files:** `app/Http/Controllers/Admin/AnalyticsController.php`, `tests/Feature/AdminNewsroomSuiteTest.php`
- **Benefits:** Prevents guaranteed production 500 on MySQL; reduces `/admin/analytics/data` from 80 queries to ~8 queries; eliminates CWE-1236.
- **Risks:** Low; preserve exact JSON keys and CSV columns.
- **Testing:** `php artisan test --filter=AdminNewsroomSuiteTest` + new assertions for real ad KPIs & CSV formula neutralization.
- **Rollback:** `git checkout -- app/Http/Controllers/Admin/AnalyticsController.php`

### Task A2: Prevent JSON-LD `<script>` Breakout XSS & Harden Security Headers
- **Priority:** `P0`
- **Problem:** `layouts/app.blade.php` encodes JSON-LD without `JSON_HEX_TAG`; `SecurityHeadersMiddleware` lacks HSTS (HTTPS), `X-Permitted-Cross-Domain-Policies`, and `Cross-Origin-Opener-Policy`.
- **Root Cause:** Missing `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` flags in `json_encode`.
- **Proposed Solution:** Add `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` to JSON-LD output; add conditional HSTS (`$request->isSecure()`), `X-Permitted-Cross-Domain-Policies: none`, and `Cross-Origin-Opener-Policy: same-origin-allow-popups` in `SecurityHeadersMiddleware`.
- **Files:** `resources/views/layouts/app.blade.php`, `app/Http/Middleware/SecurityHeadersMiddleware.php`, `tests/Feature/SecurityAndHardeningTest.php`
- **Benefits:** Closes stored XSS breakout vector; strengthens transport & cross-origin isolation.
- **Risks:** Low; `same-origin-allow-popups` preserves Facebook/Twitter share popups.
- **Testing:** `php artisan test --filter=SecurityAndHardeningTest` + test `</script>` escaping in JSON-LD.
- **Rollback:** Revert the 2 files.

### Task A3: Guard Unpublished Articles in OG Banner Endpoint & Harden Poll Voting Race/Cookie
- **Priority:** `P0`
- **Problem:** `/img/og-banner/{article}` serves draft/scheduled articles; `PollApiController::vote()` has a duplicate-key race condition and sets `httpOnly: false` on `bm_poll_{id}`.
- **Root Cause:** Unfiltered route model binding in `ImageController::ogBanner`; non-atomic check-then-insert in `PollApiController`.
- **Proposed Solution:** Require published article in `ImageController::ogBanner` (404 for draft/scheduled unless authenticated staff); wrap `poll_votes` insert to catch `UniqueConstraintViolationException` and return 409 cleanly; set `httpOnly: true` on `bm_poll_{id}`.
- **Files:** `app/Http/Controllers/Public/ImageController.php`, `app/Http/Controllers/Api/V1/PollApiController.php`, `tests/Feature/ImagePipelineTest.php`, `tests/Feature/PhotoGalleryAndPollTest.php`
- **Benefits:** Prevents unpublished content leakage; eliminates 500s on concurrent poll votes; protects poll cookie from JS access.
- **Risks:** Check existing `ImagePipelineTest` to ensure seeded/published article is used.
- **Testing:** `php artisan test --filter="ImagePipelineTest|PhotoGalleryAndPollTest"`
- **Rollback:** Revert both controllers.

---

## Phase B — P1 Database Indexing & Query Optimization

### Task B1: Add Safe Composite Database Indexes Migration
- **Priority:** `P1`
- **Problem:** Missing composite indexes for author listings, view-count sorting, admin draft/recent sorting, active ad priority, and daily view range scans.
- **Root Cause:** Initial schema indexed primary public feeds but not secondary analytics/admin access patterns.
- **Proposed Solution:** Add reversible migration `database/migrations/2026_12_31_000020_add_performance_indexes.php` with:
  - `articles(author_id, status, published_at)`
  - `articles(status, view_count)`
  - `articles(status, updated_at)`
  - `ad_slots(is_active, priority)`
  - `article_views_daily(view_date, article_id, views)`
- **Files:** `database/migrations/2026_12_31_000020_add_performance_indexes.php`
- **Benefits:** Eliminates filesorts and full table scans on author pages, popular fallbacks, admin queues, and analytics.
- **Risks:** Minimal write overhead (5 narrow B-tree indexes). Fully reversible via `down()`.
- **Testing:** `php artisan test --filter=DatabaseSchemaTest` + migration up/down verification.
- **Rollback:** `php artisan migrate:rollback --step=1`

### Task B2: Eliminate `SELECT *` (`body_html`) on Listing Queries & Optimize `Article::scopeCardColumns()`
- **Priority:** `P1`
- **Problem:** `HOME_PAYLOAD` cache is **888 KB** because `body_html` is fetched for every article card across homepage, widgets, listings, and admin tables.
- **Root Cause:** Default `SELECT *` on `Article::query()` in list views.
- **Proposed Solution:** Add `Article::scopeCardColumns()` selecting only card/list columns (excluding `body_html` and heavy SEO meta text) and apply it in `HomePageService`, `ArticleService` (latest, popular, breaking, related, category feed, search, district), `CategoryController`, `ArchiveController`, `AuthorController`, `TopicController`, `DashboardController`, and `Admin\ArticleController::index()`. Also optimize `ArticleService::recordView()` to use atomic upsert.
- **Files:** `app/Models/Article.php`, `app/Services/HomePageService.php`, `app/Services/ArticleService.php`, `app/Http/Controllers/Public/*`, `app/Http/Controllers/Admin/DashboardController.php`, `app/Http/Controllers/Admin/ArticleController.php`
- **Benefits:** Cuts `HOME_PAYLOAD` serialized cache size by ~75–85%; reduces DB transfer and PHP memory per request.
- **Risks:** Ensure no card view or API formatter accesses `body_html` (verified: cards use `title`, `excerpt`, `kicker`, `url`, `published_at`, `featuredImage`).
- **Testing:** Full `php artisan test` + re-measure `HOME_PAYLOAD` serialized bytes.
- **Rollback:** Revert model & service edits.

### Task B3: Optimize Admin Dashboard & Article Index Aggregate Queries
- **Priority:** `P1`
- **Problem:** `DashboardController` runs 35 queries (5 separate `COUNT(*)` on `articles`), `Admin\ArticleController::index()` runs 5 separate `COUNT(*)` queries, `AppServiceProvider` admin composer runs 2 uncached `COUNT(*)` + 2 `Schema::hasTable()` on every admin page.
- **Root Cause:** Individual `count()` calls instead of conditional `SUM(CASE WHEN ...)` aggregates and short-TTL caching.
- **Proposed Solution:** Consolidate `articles` status counts into 1 single conditional aggregate query in `DashboardController`, `Admin\ArticleController::index()`, and `AppServiceProvider` (plus 30s cache invalidated by `ArticleObserver`).
- **Files:** `app/Http/Controllers/Admin/DashboardController.php`, `app/Http/Controllers/Admin/ArticleController.php`, `app/Providers/AppServiceProvider.php`, `app/Observers/ArticleObserver.php`, `app/Support/CacheKeys.php`
- **Benefits:** Reduces `/admin` queries from 35 to ~16 and `/admin/articles` from 17 to ~10.
- **Testing:** `php artisan test --filter="AdminPanel|DynamicDashboard"`
- **Rollback:** Revert modified controllers/provider.

---

## Phase C — P1 Laravel Backend & Caching Optimization

### Task C1: Eliminate Per-Request `Schema::hasTable()` Queries & Cache Category Page 1
- **Priority:** `P1`
- **Problem:** Warm-cache `/` executes **9 DB queries** and warm-cache article pages execute **4 DB queries**, all from redundant `Schema::hasTable()` checks. Category page 1 is uncached despite `CacheKeys::categoryPage` already being invalidated by `ArticleObserver`.
- **Root Cause:** Defensive `Schema::hasTable()` placed outside `Cache::remember()` and called repeatedly per request.
- **Proposed Solution:** Remove per-request `Schema::hasTable()` guards from hot paths (catch `QueryException` gracefully on cache miss instead) and memoize `SeoSchemaService::settings()` per instance/request; cache `CategoryController::show()` page 1 (when no query params) for 5 minutes using existing `CacheKeys::categoryPage($slug, 1)`.
- **Files:** `app/Http/Controllers/Public/HomeController.php`, `app/View/Composers/PublicLayoutComposer.php`, `app/Services/HomePageService.php`, `app/Services/SeoSchemaService.php`, `app/Http/Controllers/Public/CategoryController.php`
- **Benefits:** Warm-cache `/` drops from **9 → 0 DB queries**; warm-cache article drops from **4 → 0 DB queries**; category page 1 drops from **9 → 0 DB queries**.
- **Testing:** `php artisan test` + re-run `baseline.php`.
- **Rollback:** Revert modified files.

### Task C2: Add HTTP `Cache-Control` Headers on Public Read APIs & Health Endpoint
- **Priority:** `P2`
- **Problem:** Public read API endpoints (`/api/v1/news/*`, `/api/v1/prayer-times`, `/api/v1/districts/*/news`) return no `Cache-Control` headers, preventing browser/Cloudflare edge caching. No lightweight DB+cache health check endpoint exists.
- **Proposed Solution:** Add `Cache-Control: public, max-age=60, stale-while-revalidate=120` (and `max-age=300` for prayer times) on public GET API responses; add `GET /api/v1/health` returning DB/cache readiness without exposing secrets or stack traces.
- **Files:** `app/Http/Controllers/Api/V1/NewsApiController.php`, `PrayerApiController.php`, `DistrictApiController.php`, `routes/api.php`
- **Benefits:** Offloads repeat AJAX polling to browser/Cloudflare CDN; enables uptime monitoring.
- **Testing:** `php artisan test --filter=PublicApiV1Test`
- **Rollback:** Revert API controllers & `routes/api.php`.

---

## Phase D — P1/P2 Vue.js Frontend, Bundle & Core Web Vitals Optimization

### Task D1: Remove Unused `axios` from Critical JS Bundles
- **Priority:** `P1`
- **Problem:** `resources/js/bootstrap.js` bundles `axios` (~35–40 kB raw / ~14 kB gzip) into `runtime-dom.esm-bundler.js` (`147.28 kB`) despite 0 usages across the entire codebase.
- **Proposed Solution:** Remove `import './bootstrap'` from `resources/js/app.js` and `resources/js/admin.js` (keeping `package.json` clean or untouched if not needed).
- **Files:** `resources/js/app.js`, `resources/js/admin.js`
- **Benefits:** Cuts ~35–40 kB (~14 kB gzip) from every public and admin page load immediately.
- **Testing:** `npm run build` + compare bundle sizes before/after + `php artisan test`.
- **Rollback:** Restore `import './bootstrap';`.

### Task D2: Harden Vue Islands (`AbortController`, Skeletons, Error/Retry, Optimistic Poll UI, rAF Scroll)
- **Priority:** `P2`
- **Problem:**
  - `SearchWidget.vue`: No `AbortController`, no in-memory query cache, no error/retry state.
  - `LatestPopularWidget.vue`: No `AbortController`, text-only loading state, no error/retry state.
  - `BangladeshMap.vue`: No `AbortController` (race condition on rapid clicks), text-only loading state, no retry button.
  - `PollWidget.vue`: No optimistic UI when submitting a vote.
  - `ArticleToolbar.vue`: Raw `scroll` listener causing layout thrashing.
- **Proposed Solution:**
  - Add `AbortController` + abort on unmount + small Map cache + matched skeleton + error/retry to `SearchWidget.vue`.
  - Add `AbortController` + matched 5-row skeleton + error/retry to `LatestPopularWidget.vue`.
  - Add `AbortController` + matched skeleton + retry button to `BangladeshMap.vue`.
  - Add optimistic vote UI (instant bar/count update + rollback on error/422 + double-click lock) to `PollWidget.vue`.
  - Throttle `updateReadProgress` with `requestAnimationFrame` in `ArticleToolbar.vue`.
- **Files:** `resources/js/islands/SearchWidget.vue`, `LatestPopularWidget.vue`, `BangladeshMap.vue`, `PollWidget.vue`, `ArticleToolbar.vue`
- **Benefits:** Eliminates race conditions, improves perceived responsiveness (INP), eliminates scroll jank, prevents layout shift during loading.
- **Testing:** `npm run build` + `php artisan test`.
- **Rollback:** Revert island `.vue` files.

---

## Phase E — P2 Server Delivery & Final Verification

### Task E1: Add Gzip/Brotli Compression & Safe Static Caching in `public/.htaccess`
- **Priority:** `P2`
- **Problem:** `public/.htaccess` lacks `mod_deflate` and `mod_brotli` compression directives for HTML, CSS, JS, JSON, XML, and SVG.
- **Proposed Solution:** Add safe `<IfModule mod_brotli.c>` and `<IfModule mod_deflate.c>` blocks to `public/.htaccess` (gracefully ignored if a host module is absent).
- **Files:** `public/.htaccess`
- **Benefits:** 60–80% transfer size reduction on shared hosting Apache/LiteSpeed.
- **Testing:** Verify syntax & `php artisan test`.
- **Rollback:** Revert `public/.htaccess`.

### Task E2: Full Verification, Re-Baseline Measurement & Final Report
- **Priority:** `P1`
- **Steps:**
  1. Run full `php artisan test` (including all new security & optimization tests).
  2. Run `npm run build` and record final bundle sizes.
  3. Run `php artisan config:cache; php artisan route:cache; php artisan view:cache; php artisan optimize:clear`.
  4. Re-run `baseline.php` to capture exact before-and-after query counts, timings, and cache payload bytes.
  5. Write `docs/optimization/03-final-optimization-report.md`.
