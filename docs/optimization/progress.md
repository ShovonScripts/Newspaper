# Optimization Progress Tracker

Status legend: `[ ]` Not started · `[~]` In progress · `[x]` Completed and verified · `[!]` Blocked / external config

---

## Phase 1 & 2 — Discovery, Baseline & Planning
- [x] **Initial Audit & Baseline Measurement** (`docs/optimization/01-initial-audit.md`)
- [x] **Prioritized Implementation Roadmap** (`docs/optimization/02-implementation-roadmap.md`)

## Phase A — P0 Critical Security & Production Stability
- [x] **Task A1:** Fix `AnalyticsController` MySQL column bug, 80-query N+1, and CSV formula injection
- [x] **Task A2:** Fix JSON-LD `<script>` breakout XSS and harden `SecurityHeadersMiddleware`
- [x] **Task A3:** Guard unpublished articles in OG banner endpoint & harden `PollApiController` race/cookie

## Phase B — P1 Database Indexing & Query Optimization
- [x] **Task B1:** Add composite performance indexes migration
- [x] **Task B2:** Eliminate `SELECT *` (`body_html`) on list/card queries (`scopeCardColumns`) + atomic view upsert
- [x] **Task B3:** Consolidate admin dashboard, article index, and layout composer aggregate queries

## Phase C — P1 Laravel Backend & Caching Optimization
- [x] **Task C1:** Eliminate per-request `Schema::hasTable()` queries & cache category page 1–3
- [x] **Task C2:** Add HTTP `Cache-Control` headers on public read APIs & `/api/v1/health` endpoint

## Phase D — P1/P2 Vue.js Frontend, Bundle & Core Web Vitals
- [x] **Task D1:** Remove unused `axios` from critical public & admin JS bundles
- [x] **Task D2:** Harden Vue islands (`AbortController`, skeletons, retry, optimistic poll UI, rAF scroll)

## Phase E — P2 Server Delivery & Final Verification
- [x] **Task E1:** Add `mod_brotli` / `mod_deflate` compression rules to `public/.htaccess`
- [x] **Task E2:** Full test suite, production cache verification, before/after benchmark & final report (`docs/optimization/03-final-optimization-report.md`)

## Wave 2 — Live MySQL Migration, Cold-Cache Batching, Card `srcset`, Admin Hardening & CI
- [x] **Task W1:** Run `php artisan migrate --force` on live MariaDB `newspaper_db` and verify live query timings
- [x] **Task W2:** Batch cold-cache homepage category queries with `ROW_NUMBER() OVER (PARTITION BY category_id ...)` (`81 → 44` cold queries)
- [x] **Task W3:** Add responsive `srcset`/`sizes` to `article-card-vertical.blade.php` and `article-card-compact.blade.php`
- [x] **Task W4:** Cache `MediaController::buildStats()` (`CacheKeys::ADMIN_MEDIA_STATS`) + add `AbortController` to `AdminDashboard.vue` & `AdminMediaManager.vue`
- [x] **Task W5:** Add GitHub Actions CI workflow (`.github/workflows/ci.yml`)

---

## Completed Task Log

### Task A1 — Fix `AnalyticsController` MySQL Crash, 80-Query N+1 & CSV Formula Injection
- **Problem:** `AnalyticsController::buildPayload()` queried non-existent `impressions`/`clicks` columns (fatal MySQL 500), executed 80 queries via category/author loops, and exported unsanitized CSV cells (CWE-1236).
- **Implementation:** Fixed column names to `impressions_count`/`clicks_count`, replaced KPI/category/author loops with 3 single-pass `GROUP BY` aggregates, added `csvSafe()` neutralization.
- **Files:** `app/Http/Controllers/Admin/AnalyticsController.php`
- **Verification:** `AdminNewsroomSuiteTest`, `OptimizationAndSecurityTest`, baseline query profiler (`80 → 11` queries, `21.50 ms → 11.18 ms`).
- **Result:** Passed; verified real non-zero ad KPIs and CSV formula escaping.

### Task A2 — Fix JSON-LD `<script>` Breakout XSS & Harden Security Headers
- **Problem:** JSON-LD output lacked `JSON_HEX_TAG`; `SecurityHeadersMiddleware` lacked HSTS, COOP, and `X-Permitted-Cross-Domain-Policies`.
- **Implementation:** Added `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` in `resources/views/layouts/app.blade.php`; added conditional HSTS (when HTTPS), `X-Permitted-Cross-Domain-Policies: none`, and `Cross-Origin-Opener-Policy: same-origin-allow-popups`.
- **Files:** `resources/views/layouts/app.blade.php`, `app/Http/Middleware/SecurityHeadersMiddleware.php`
- **Verification:** `SecurityAndHardeningTest`, `OptimizationAndSecurityTest`.
- **Result:** Passed; `</script>` is safely escaped as `\u003C/script\u003E`.

### Task A3 — Guard Unpublished OG Banners & Harden Poll Voting Race/Cookie
- **Problem:** `/img/og-banner/{article}` exposed draft/scheduled articles to guests; `PollApiController::vote()` had concurrent duplicate-key race risk and `httpOnly: false`.
- **Implementation:** Enforced published check (or active authenticated staff) in `ImageController::ogBanner()`; caught `UniqueConstraintViolationException` cleanly returning `409`; set `httpOnly: true` on `bm_poll_{id}`.
- **Files:** `app/Http/Controllers/Public/ImageController.php`, `app/Http/Controllers/Api/V1/PollApiController.php`
- **Verification:** `ImagePipelineTest`, `PhotoGalleryAndPollTest`, `OptimizationAndSecurityTest`.
- **Result:** Passed.

### Task B1 — Composite Performance Indexes Migration
- **Problem:** Missing composite indexes for author feeds, view-count sorting, admin draft/recent queues, active ad priority, and daily view range scans.
- **Implementation:** Created reversible migration `database/migrations/2026_12_31_000020_add_performance_indexes.php` adding 5 composite indexes.
- **Files:** `database/migrations/2026_12_31_000020_add_performance_indexes.php`
- **Verification:** `DatabaseSchemaTest` + full `RefreshDatabase` test runs.
- **Result:** Passed.

### Task B2 & B3 — Eliminate `SELECT *` (`body_html`), Atomic View Upsert & Admin Query Consolidation
- **Problem:** `HOME_PAYLOAD` serialized cache was 888 KB; admin dashboard executed 35 queries and article index 17 queries.
- **Implementation:** Added `Article::scopeCardColumns()` across all public/admin list queries; replaced 2-query daily view increment with atomic `upsert()`; consolidated `COUNT(*)` queries into single conditional aggregates; cached admin sidebar counts (`CacheKeys::ADMIN_NAV_COUNTS`, 30s, observer-invalidated).
- **Files:** `app/Models/Article.php`, `app/Services/HomePageService.php`, `app/Services/ArticleService.php`, `app/Http/Controllers/Public/{Category,Archive,Author,Topic}Controller.php`, `app/Http/Controllers/Admin/{Dashboard,Article}Controller.php`, `app/Providers/AppServiceProvider.php`, `app/Support/CacheKeys.php`, `app/Observers/ArticleObserver.php`
- **Verification:** Baseline profiler (`HOME_PAYLOAD`: `888,113 → 559,318` bytes; `/admin`: `35 → 22` queries; `/admin/articles`: `17 → 10` queries).
- **Result:** Passed.

### Task C1 & C2 — Eliminate Per-Request `Schema::hasTable()`, Cache Category Pages 1–3, API `Cache-Control` & `/api/v1/health`
- **Problem:** Warm-cache `/` ran 9 `Schema::hasTable()` queries and warm article ran 4; category pages were uncached; read APIs lacked `Cache-Control`; no structured DB+cache health check existed.
- **Implementation:** Removed per-request `Schema::hasTable()` from hot paths (with safe `Throwable` fallback); cached category pages 1–3 via existing `CacheKeys::categoryPage`; added `Cache-Control` headers to public GET APIs and added `GET /api/v1/health`.
- **Files:** `app/Http/Controllers/Public/{Home,Category}Controller.php`, `app/View/Composers/PublicLayoutComposer.php`, `app/Services/SeoSchemaService.php`, `app/Http/Controllers/Api/V1/{News,District,Prayer}ApiController.php`, `routes/api.php`
- **Verification:** Warm `/` = **0 queries**, warm article = **0 queries**, warm category = **0 queries**; `OptimizationAndSecurityTest`.
- **Result:** Passed.

### Task D1 & D2 — Remove Unused `axios` & Harden Vue 3 Islands
- **Problem:** `axios` (~65 kB raw / ~23.5 kB gzip with dependencies) was bundled into every page despite 0 usages; Vue islands lacked `AbortController`, matched skeletons, error/retry states, optimistic poll UI, and rAF scroll throttling.
- **Implementation:** Removed `import './bootstrap'` from `app.js` and `admin.js`; added `AbortController`, in-memory search cache, skeletons, and retry states to `SearchWidget`, `LatestPopularWidget`, `BangladeshMap`; added optimistic vote UI with rollback to `PollWidget`; throttled scroll progress with `requestAnimationFrame` in `ArticleToolbar`.
- **Files:** `resources/js/{app,admin}.js`, `resources/js/islands/{SearchWidget,LatestPopularWidget,BangladeshMap,PollWidget,ArticleToolbar}.vue`
- **Verification:** `npm run build` (`runtime-dom.esm-bundler.js`: `147.28 kB → 82.40 kB`, gzip `55.99 kB → 32.48 kB`).
- **Result:** Passed.

### Task E1 — Server Compression Rules in `public/.htaccess`
- **Problem:** `public/.htaccess` lacked `mod_brotli` and `mod_deflate` text compression directives.
- **Implementation:** Added `<IfModule mod_brotli.c>`, `<IfModule mod_deflate.c>`, and `Header append Vary Accept-Encoding`.
- **Files:** `public/.htaccess`
- **Verification:** Valid Apache/LiteSpeed conditional syntax; full test suite.
- **Result:** Passed.
