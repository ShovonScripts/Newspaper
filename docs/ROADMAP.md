# Implementation Roadmap

An 8-phase execution checklist designed for incremental implementation by humans or AI agents.
Read [AGENTS.md](../AGENTS.md) and the linked specs before starting any phase. Update phase status markers (`[ ]` → `[~]` In Progress → `[x]` Done) as work lands.

---

## Phase 0: Bootstrap & Environment Setup
- **Status:** `[x] Done`
- **Prerequisites:** PHP 8.2+, Composer, Node/npm, and XAMPP MySQL available locally (already verified).
- **Important:** Because `c:\xampp\htdocs\ProDo\Newspaper` already contains `AGENTS.md`, `README.md`, and `docs/`, do **not** run `composer create-project` directly into it. Scaffold into a temp folder and merge cleanly:

  ```powershell
  # Run from c:\xampp\htdocs\ProDo\
  composer create-project laravel/laravel Newspaper_tmp
  robocopy Newspaper_tmp Newspaper /E /XD .git /XF README.md
  Remove-Item -Recurse -Force Newspaper_tmp
  Set-Location Newspaper
  composer require intervention/image ezyang/htmlpurifier
  npm install vue @vitejs/plugin-vue tailwindcss @tailwindcss/vite
  ```

- **Tasks:**
  1. Create MySQL database `newspaper_db` (`CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`).
  2. Configure `.env` (`DB_DATABASE=newspaper_db`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=sync`, `APP_TIMEZONE=UTC`).
  3. Create `config/news.php` with image preset whitelist, branding defaults, and prayer time settings.
  4. Place licensed `solaimanlipi.woff2` into `public/fonts/solaimanlipi.woff2`, brand SVG logo into `public/images/logo.svg`, OG bottom strip PNG into `public/images/og-banner-strip.png`, and default placeholder image into `public/images/placeholder-16x9.jpg`.
  5. Configure `vite.config.js` with `laravel-vite-plugin`, `@vitejs/plugin-vue`, and Tailwind CSS entry points (`resources/css/app.css`, `resources/js/app.js`, `resources/js/admin.js`).
  6. Add `public/cache/img/` to `.gitignore` and place `.htaccess` disabling PHP execution inside `public/cache/`.
  7. Run `php artisan storage:link`.
- **Verification:**
  - `php artisan --version` succeeds.
  - `php artisan migrate` creates default Laravel tables in `newspaper_db`.
  - `npm run build` produces `public/build/manifest.json` cleanly with zero errors.

---

## Phase 1: Database, Models & Seeders
- **Status:** `[x] Done`
- **Prerequisites:** Phase 0.
- **Specs:** [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md)
- **Tasks:**
  1. Create migrations for all 13 tables (`users` extension, `categories`, `divisions`, `districts`, `media`, `articles`, `tags`, `article_tag`, `videos`, `ad_slots`, `pages`, `site_settings`, `article_views_daily`) with exact indexes, `FULLTEXT`, and `utf8mb4_unicode_ci`.
  2. Create Eloquent models under `app/Models/` with relationships, casts, query scopes (`published()`, `breaking()`, `leads()`), and canonical URL accessors (`$article->url`).
  3. Implement all 7 seeders (`DivisionDistrictSeeder`, `CategorySeeder`, `UserSeeder`, `PageSeeder`, `AdSlotSeeder`, `SiteSettingSeeder`, `DemoContentSeeder` with 35+ realistic Bangla articles and generated demo images).
- **Verification:**
  - `php artisan migrate:fresh --seed` succeeds cleanly.
  - Row counts check: `divisions=8`, `districts=64`, `articles>=35`, `pages=5`, `users=4`.

---

## Phase 2: Backend Core Services, Image Pipeline, SEO & Public APIs
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phase 1.
- **Specs:** [BACKEND_SPEC.md](BACKEND_SPEC.md), [ARCHITECTURE.md](ARCHITECTURE.md)
- **Parallelizable Tracks:**
  - **Track A (Support & Services):** `CacheKeys`, `BanglaHelper`, `HtmlSanitizer`, `ImageOptimizationService`, `PrayerTimeService`, `SeoSchemaService`, `FeedService`.
  - **Track B (Data Services & Observers):** `HomePageService`, `ArticleService`, all 5 observers registered in `AppServiceProvider`, `SecurityHeadersMiddleware`, `RoleMiddleware`.
- **Tasks:**
  1. Build all classes above matching [BACKEND_SPEC.md](BACKEND_SPEC.md).
  2. Implement `routes/api.php` (`/api/v1/*`) controllers with Form Request validation, exact JSON response shapes, and rate limiting.
  3. Implement `Public\ImageController` (`/img/resize/{preset}/{path}` & `/img/og-banner/{article}`) writing cached files to `public/cache/img/`.
  4. Configure `routes/console.php` minute scheduler for promoting `scheduled` articles.
- **Verification:**
  - Write and pass Pest/PHPUnit tests covering `BanglaHelper`, `HtmlSanitizer`, `ImageOptimizationService` (preset whitelist + path traversal rejection), `PrayerTimeService`, `ArticleService::recordView` deduplication, and all `/api/v1/*` JSON contracts.
  - Run `php artisan test`.

---

## Phase 3: Public Frontend — Design System, Layout, Homepage & Core Vue Islands
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phase 2.
- **Specs:** [FRONTEND_SPEC.md](FRONTEND_SPEC.md)
- **Parallelizable Tracks:**
  - **Track A (Blade Shell & Homepage):** `resources/css/app.css`, `layouts/app.blade.php` (zero-FOUC dark script, font preload, SEO/JSON-LD slot), `header`, `navbar`, `trending-bar`, `footer`, `ad-slot`, `article-card-*`, `section-*`, `pages/home.blade.php`, `Public\HomeController`.
  - **Track B (Core Vue 3 Islands):** `resources/js/app.js` island loader + `ThemeToggle.vue`, `NavDrawer.vue`, `SearchWidget.vue`, `BreakingTicker.vue`, `LatestPopularWidget.vue`, `PrayerTimeWidget.vue`, `BackToTop.vue`.
- **Tasks:**
  1. Implement light/dark CSS variables and Tailwind theme tokens.
  2. Build responsive 3-part desktop header + sticky compact mobile header.
  3. Build 3-column Lead/Hero section, dynamic category blocks, `মেইল মাল্টিমিডিয়া` + `নামাজের সময়সূচি` band, and 3-column footer.
  4. Ensure homepage loads with zero layout shift and hydrates SSR props cleanly into `LatestPopularWidget` and `BreakingTicker`.
- **Verification:**
  - `npm run build` succeeds.
  - Load `/` in desktop (`1440×900`) and mobile (`390×844`) viewports in both light and dark modes; verify Bangla font renders, ticker scrolls & pauses on hover, `সর্বশেষ / জনপ্রিয়` tabs switch, search suggestions appear, and console has zero errors.

---

## Phase 4: Public Frontend — Article Detail, Listing Pages, Search, Archive & Feeds
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phase 3.
- **Specs:** [BACKEND_SPEC.md](BACKEND_SPEC.md), [FRONTEND_SPEC.md](FRONTEND_SPEC.md)
- **Tasks:**
  1. Implement `ArticleController`, `CategoryController`, `TopicController`, `SearchController`, `ArchiveController`, `AuthorController`, and `FeedController` (RSS, sitemap index, Google News sitemap).
  2. Double-check `routes/web.php` ordering: static routes **before** wildcard `/{category}`!
  3. Build `ArticleToolbar.vue` (`অ+`/`অ-`, print, share, copy link, 3s dwell view ping).
  4. Build `pages/article.blade.php`, `pages/category.blade.php`, `pages/topic.blade.php`, `pages/latest.blade.php`, `pages/search.blade.php`, `pages/archive.blade.php`, `pages/author.blade.php`, and `@media print` styles.
  5. Verify canonical 301 redirect when visiting `/{wrong-category}/{id}`.
- **Verification:**
  - Feature tests for article canonical redirect, 404 on draft/non-existent IDs, category/topic/search/archive pagination, valid XML on `/rss/rss.xml` and `/news-sitemap.xml`.
  - Inspect rendered `<meta property="og:image">` and `application/ld+json` (`NewsArticle` + `BreadcrumbList`) on an article page.
  - Confirm `/img/og-banner/{id}` returns a valid `1200×625` JPEG and creates a static file under `public/cache/img/`.

---

## Phase 5: Special Utility Pages
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phase 3.
- **Specs:** [FRONTEND_SPEC.md](FRONTEND_SPEC.md), [BACKEND_SPEC.md](BACKEND_SPEC.md)
- **Tasks:**
  1. Build `BangladeshMap.vue` (SVG map with 8 divisions & 64 districts matching `districts.svg_id`) and `pages/country-map.blade.php`.
  2. Build expanded `pages/namaz-time.blade.php` with 64-district selector & 7-day table.
  3. Build `pages/calendar.blade.php` (Gregorian + Bongabdo + Hijri month grid).
  4. Build `BanglaConverter.vue` (Bijoy ANSI ↔ Unicode) and `pages/converter.blade.php`.
  5. Build `pages/static-page.blade.php` for `/page/{slug}`.
- **Verification:**
  - Click districts on `/country-map` and verify live news list updates.
  - Switch districts on `/namaz-time` and verify prayer times & countdown update.
  - Round-trip test Bangla text conversion on `/converter`.
  - Verify all 5 seeded footer pages return `200 OK`.

---

## Phase 6: Editorial Admin Panel & RBAC
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phase 2 (can run in parallel with Phases 4–5 if staffed separately).
- **Specs:** [BACKEND_SPEC.md](BACKEND_SPEC.md#4-rbac-permission-matrix), [FRONTEND_SPEC.md](FRONTEND_SPEC.md#5-admin-panel-ui-blueprint-resourcesviewsadmin--resourcesjsadmin)
- **Tasks:**
  1. Implement `routes/admin.php`, `AuthController` (throttled login/logout), `DashboardController`, and `ArticlePolicy` / `UserPolicy`.
  2. Build `layouts/admin.blade.php` and Vue 3 admin app (`resources/js/admin.js`): `ArticleEditor.vue`, `MediaLibraryModal.vue`, `LeadOrderManager.vue`, `TagSelector.vue`.
  3. Implement CRUD screens for Articles, Leads (1–8), Categories, Tags/Trending, Media Library, Videos, Ad Slots, Pages, Users & Roles, Site Settings, and System Cache Clear.
  4. Ensure every mutation clears the appropriate cache keys via observers or controllers.
- **Verification:**
  - RBAC tests verifying `reporter` cannot publish/delete or access `/admin/users`, `editor` cannot edit `script`-type ad slots or settings, and `super_admin` has full access.
  - End-to-end check: publish an article with a lead slot, confirm it immediately appears on `/` without manual cache clearing.

---

## Phase 7: Testing, Security Audit, Performance & Shared Hosting Release Bundle
- **Status:** `[ ] Not Started`
- **Prerequisites:** Phases 4, 5, and 6.
- **Specs:** [ARCHITECTURE.md](ARCHITECTURE.md#6-security--hardening-baseline)
- **Tasks:**
  1. Run full automated suite (`php artisan test`) and verify 0 failures.
  2. Verify XSS sanitization (`<script>` stripped from `body_html`), CSRF active on all state-changing routes, upload MIME rejection for disguised `.php` files, and image resize path traversal blocked.
  3. Check Core Web Vitals targets (LCP hero `fetchpriority="high"`, explicit image dimensions, lazy-loaded offscreen images, no unused JS islands loaded on homepage).
  4. Prepare `DEPLOYMENT.md` checklist / release packaging script excluding `node_modules/`, `.git/`, local `.env`, `storage/logs/`, and user uploads, and verify `config:cache`, `route:cache`, `view:cache` succeed locally with zero warnings.
- **Verification:**
  - `php artisan test` passes.
  - `npm run build` succeeds.
  - `php artisan config:cache; php artisan route:cache; php artisan view:cache; php artisan optimize:clear` succeeds cleanly.
