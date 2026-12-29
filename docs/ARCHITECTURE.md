# System Architecture

This document defines the complete architecture for the **Dhaka Mail–inspired Bangla News Portal** built with **Laravel (Blade SSR) + Tailwind CSS + Vue 3 (Interactive Islands) + MySQL**. It is engineered to run identically on **local Windows XAMPP** and **cPanel / LiteSpeed shared hosting** with **zero Node.js runtime in production**.

For the reasoning behind major technical choices, read the ADRs in [docs/decisions/](decisions/0001-laravel-blade-ssr-with-vue-islands.md).

---

## 1. System Overview & Design Goals

| Goal | Target / Implementation |
| :--- | :--- |
| **Visual & Editorial Parity** | `dhakamail.com`-inspired layout: 3-column desktop lead section, category block variants, trending topic pills, fixed bottom breaking ticker (`শিরোনাম`), `সর্বশেষ / জনপ্রিয়` ranked tabs, `মেইল মাল্টিমিডিয়া`, prayer times countdown (`নামাজের সময়সূচি`), interactive district map, converter, dark/light mode, and article utility bar (`অ+`/`অ-`, print, share). |
| **Bangla Typography** | Self-hosted `SolaimanLipi` (`public/fonts/solaimanlipi.woff2`) with preloading and `font-display: swap`. |
| **Performance** | Cached homepage TTFB `< 500ms` (with Cloudflare CDN `< 150ms` edge hit for static assets); zero PHP boot for repeat hits on resized images, fonts, and Vite bundles. |
| **SEO & Social Sharing** | Full server-rendered HTML, OpenGraph (`bn_BD`, `1200×625` branded banner image), Twitter `summary_large_image`, JSON-LD (`NewsMediaOrganization`, `WebSite`, `NewsArticle`, `BreadcrumbList`), RSS 2.0, XML Sitemap, and Google News Sitemap. |
| **Hosting Compatibility** | PHP 8.2+ (with `gd`, `mbstring`, `intl`, `pdo_mysql`, `exif`, `fileinfo`, `zip`, `curl`) and MySQL/MariaDB. No Redis daemon or Node.js process required in production. |

### Verified Local Development Environment
- **Workspace:** `c:\xampp\htdocs\ProDo\Newspaper`
- **PHP:** `8.2.12` (XAMPP, `C:\xampp\php\php.exe`) with `gd`, `intl`, `mbstring`, `pdo_mysql`, `pdo_sqlite`, `exif`, `fileinfo`, `curl`, `zip`
- **Composer:** `2.9.5`
- **Node / npm:** `v24.14.0` / `11.9.0` (build-time only for Vite)
- **MySQL:** `C:\xampp\mysql\bin\mysql.exe`

---

## 2. High-Level Architecture Diagram

```mermaid
flowchart TD
    User["Reader / Editor Browser"] --> CF["Cloudflare Free CDN (DNS, TLS, Brotli, Edge Cache)"]
    CF --> Web["Apache / LiteSpeed (Shared Hosting / XAMPP)"]

    Web --> Static["Static Files (No PHP): public/build, public/fonts, public/cache/img"]
    Web --> Laravel["Laravel 11/12 App (PHP 8.2+)"]

    Laravel --> SSR["Public Blade SSR Controllers"]
    Laravel --> API["JSON API v1 Controllers (/api/v1)"]
    Laravel --> Img["Image & OG Banner Service (GD)"]
    Laravel --> Admin["Admin CMS Controllers (/admin)"]

    SSR --> Services["Domain Services (HomePage, Article, SeoSchema, PrayerTime, Feed)"]
    API --> Services
    Admin --> Observers["Observers (Cache Invalidation & Cleanup)"]

    Services --> Cache["Laravel Cache (file / database / optional redis)"]
    Services --> DB[("MySQL / MariaDB (utf8mb4_unicode_ci)")]
    Img --> Storage["Local Storage (storage/app/public/media)"]
    Img --> StaticImg["Writes to public/cache/img"]
    Admin --> Storage
    Observers --> Cache
    Observers --> StaticImg
```

---

## 3. Request Lifecycles

### 3.1 Public SSR Page (`GET /`, `GET /{category}`, `GET /{category}/{id}`)
1. Request passes through Cloudflare → Apache/LiteSpeed → `public/index.php`.
2. Laravel matches route (static utility routes are matched **before** wildcard `/{category}`).
3. Controller calls domain service (`HomePageService` or `ArticleService`), which reads pre-assembled data from Laravel Cache (falling back to MySQL on cache miss).
4. `SeoSchemaService` builds OpenGraph tags, canonical URL, and JSON-LD payloads.
5. Blade renders complete semantic HTML with inline zero-FOUC dark-mode script, preloaded `SolaimanLipi` font, and `<div data-island="..." data-props="...">` placeholders containing SSR initial JSON data.
6. Browser paints full readable HTML immediately; Vite-bundled Vue 3 islands hydrate asynchronously in parallel without blocking content.

### 3.2 Vue 3 Island API Call (`/api/v1/...`)
1. Interactive islands (e.g., `SearchWidget`, `LatestPopularWidget`, `BreakingTicker`, `PrayerTimeWidget`, `BangladeshMap`, `ArticleToolbar`) call lightweight cached JSON endpoints under `/api/v1/`.
2. `POST /api/v1/articles/{id}/view` fires once after 3 seconds of reader dwell to increment `article_views_daily` without slowing down or locking SSR GET responses.

### 3.3 Image Resize & OG Banner Flow
1. **First request:** Browser or Facebook crawler requests `/img/resize/lead_lg/media/images/2026-12/sample.jpg` (or `/img/og-banner/352770`). File does not exist in `public/cache/img/` yet, so Apache `.htaccess` forwards to Laravel.
2. `ImageOptimizationService` validates the preset allowlist and path safety, loads source from `storage/app/public/`, resizes/composites via `intervention/image` (GD), writes the output file to `public/cache/img/...`, and streams it back with `Cache-Control: public, max-age=31536000, immutable`.
3. **All subsequent requests:** Apache/LiteSpeed sees the physical file inside `public/cache/img/` and serves it directly without starting PHP.

### 3.4 Editorial Publish & Cache Invalidation Flow
1. Editor saves/publishes an article via `/admin/articles`.
2. Form Request validates input; HTML sanitizer cleans `body_html` against a strict allowlist.
3. Database transaction saves article, syncs tags, and updates lead slot assignments.
4. `ArticleObserver` clears affected cache keys immediately (`home:payload:v1`, `breaking:latest:v1`, `widget:latest:v1`, `category:{slug}:*`, `article:{id}:v1`) and purges cached OG banner if featured image changed.
5. Scheduled articles (`status = scheduled`, `published_at <= now()`) are promoted automatically every minute by `php artisan schedule:run`.

---

## 4. Complete Repository Directory Blueprint

> **Current state:** Only `AGENTS.md`, `README.md`, and `docs/` exist before Phase 0 bootstrap. Follow [ROADMAP.md](ROADMAP.md#phase-0-bootstrap--environment-setup) to scaffold Laravel safely without overwriting these docs.

```text
Newspaper/
├── AGENTS.md                           # Operating guide & invariants for AI agents
├── README.md                           # Project overview & quick start
├── docs/
│   ├── ARCHITECTURE.md                 # This file
│   ├── DATABASE_SCHEMA.md              # Tables, columns, indexes, ER diagram, seeders
│   ├── BACKEND_SPEC.md                 # Routes, API contracts, services, RBAC, cron
│   ├── FRONTEND_SPEC.md                # Design system, Blade views, Vue 3 islands
│   ├── ROADMAP.md                      # 8-phase execution checklist
│   └── decisions/
│       ├── 0001-laravel-blade-ssr-with-vue-islands.md
│       ├── 0002-mysql-schema-and-url-routing.md
│       ├── 0003-php-gd-image-and-og-banner-service.md
│       └── 0004-caching-and-shared-hosting-deployment.md
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Public/                 # HomeController, ArticleController, CategoryController,
│   │   │   │                           # TopicController, SearchController, ArchiveController,
│   │   │   │                           # AuthorController, UtilityController, PageController,
│   │   │   │                           # FeedController, ImageController
│   │   │   ├── Api/V1/                 # NewsApiController, SearchApiController,
│   │   │   │                           # DistrictApiController, PrayerApiController,
│   │   │   │                           # ViewTrackingController
│   │   │   └── Admin/                  # AuthController, DashboardController, ArticleController,
│   │   │                               # CategoryController, TagController, MediaController,
│   │   │                               # VideoController, AdSlotController, PageController,
│   │   │                               # UserController, SettingController, CacheController
│   │   ├── Middleware/                 # RoleMiddleware, SecurityHeadersMiddleware
│   │   └── Requests/                   # Form Requests for Public/Admin validation
│   ├── Models/                         # User, Category, Division, District, Article, Tag,
│   │                                   # Media, Video, AdSlot, Page, SiteSetting, ArticleViewDaily
│   ├── Observers/                      # ArticleObserver, CategoryObserver, TagObserver,
│   │                                   # AdSlotObserver, SiteSettingObserver
│   ├── Policies/                       # ArticlePolicy, UserPolicy
│   ├── Services/                       # HomePageService, ArticleService, SeoSchemaService,
│   │                                   # ImageOptimizationService, PrayerTimeService, FeedService
│   └── Support/                        # BanglaHelper, HtmlSanitizer, CacheKeys
├── config/
│   └── news.php                        # Image presets, pagination limits, prayer defaults, branding
├── database/
│   ├── migrations/                     # All 13 schema tables
│   └── seeders/                        # DatabaseSeeder + domain seeders
├── public/
│   ├── fonts/solaimanlipi.woff2        # Self-hosted Bangla webfont
│   ├── images/                         # Logo SVG/PNG, OG banner strip PNG, default placeholder
│   ├── cache/img/                      # Auto-generated static resized images & OG banners (gitignored)
│   └── build/                          # Vite compiled CSS/JS assets (deployed to shared hosting)
├── resources/
│   ├── css/app.css                     # Tailwind directives, CSS variables, article typography
│   ├── js/
│   │   ├── app.js                      # Public Vue 3 island loader ([data-island])
│   │   ├── admin.js                    # Admin Vue 3 entrypoint
│   │   ├── composables/                # useTheme, useBanglaDigits, useFetchJson
│   │   ├── islands/                    # ThemeToggle, NavDrawer, SearchWidget, BreakingTicker,
│   │   │                               # LatestPopularWidget, PrayerTimeWidget, ArticleToolbar,
│   │   │                               # BangladeshMap, BanglaConverter, BackToTop
│   │   └── admin/                      # ArticleEditor, MediaLibraryModal, LeadOrderManager, TagSelector
│   └── views/
│       ├── layouts/                    # app.blade.php, admin.blade.php, error.blade.php
│       ├── components/                 # header, navbar, trending-bar, footer, ad-slot,
│       │                               # article-card-*, section-*, pagination, breadcrumbs
│       ├── pages/                      # home, category, article, latest, topic, search,
│       │                               # archive, author, country-map, namaz-time, calendar,
│       │                               # converter, static-page
│       └── admin/                      # auth/, dashboard, articles/, categories/, tags/,
│                                       # media/, videos/, ads/, pages/, users/, settings/
├── routes/
│   ├── web.php                         # Public SSR, feeds, image routes (static BEFORE wildcard!)
│   ├── api.php                         # /api/v1/* JSON endpoints
│   ├── admin.php                       # /admin/* authenticated CMS routes
│   └── console.php                     # Scheduled commands (auto-publish, sitemap, view sync)
└── storage/app/public/media/           # Original uploaded media (YYYY-MM/uuid.ext)
```

---

## 5. Caching & Invalidation Matrix

> **Rule:** Never use `Cache::tags()`. Use centralized key constants/builders in `App\Support\CacheKeys` so caching works identically on `file`, `database`, and `redis` drivers (see [ADR-004](decisions/0004-caching-and-shared-hosting-deployment.md)).

| Cache Key | TTL | Contents | Invalidated By |
| :--- | :--- | :--- | :--- |
| `site:settings:v1` | `24h` | Key-value map of `site_settings` | `SiteSettingObserver` |
| `nav:categories:v1` | `6h` | Active nav tree + "অন্যান্য" items | `CategoryObserver` |
| `home:payload:v1` | `10m` | Hero/lead 8 items, special box, active category blocks, multimedia videos | `ArticleObserver`, `CategoryObserver`, `VideoObserver` |
| `home:trending_tags:v1` | `30m` | Trending topic pills (`আলোচিত খবর`) | `TagObserver`, `ArticleObserver` |
| `breaking:latest:v1` | `2m` | Active breaking ticker headlines (`is_breaking=1`, limit 10) | `ArticleObserver` |
| `widget:latest:v1` | `5m` | Latest 5 published articles | `ArticleObserver` |
| `widget:popular:24h:v1` | `15m` | Top 5 articles by `article_views_daily` (last 24h) | TTL expiry or admin cache clear |
| `widget:popular:7d:v1` | `30m` | Top 5 articles by `article_views_daily` (last 7d) | TTL expiry or admin cache clear |
| `article:{id}:v1` | `30m` | Full article payload, tags, author, category, related articles | `ArticleObserver` (on matching `id`) |
| `category:{slug}:page:{n}:v1` | `5m` | Paginated category listing | `ArticleObserver` (matching category), `CategoryObserver` |
| `ads:active:v1` | `1h` | Active `ad_slots` grouped by `slot_key` | `AdSlotObserver` |
| `prayer:{district}:{YYYY-MM-DD}` | `24h` | Daily prayer schedule & countdown anchors | TTL expiry |
| `feed:rss:v1` | `10m` | Rendered RSS 2.0 XML | `ArticleObserver` |
| `feed:sitemap:news:v1` | `10m` | Google News XML Sitemap (last 48h) | `ArticleObserver` |

---

## 6. Security & Hardening Baseline

- **Authentication & RBAC:** Session-based Laravel auth for `/admin/*` with `RoleMiddleware` and Eloquent policies (`super_admin`, `editor`, `sub_editor`, `reporter`). Throttle `/admin/login` (`5 attempts/min`).
- **XSS Prevention:** All rich text saved to `articles.body_html` and `pages.body_html` must pass through `App\Support\HtmlSanitizer` (allowlist: `p, h2, h3, h4, ul, ol, li, strong, em, a[href|target|rel], blockquote, figure, figcaption, img[src|alt], table, thead, tbody, tr, th, td, iframe[src]` restricted to YouTube/safe embeds). Blade uses `{{ }}` everywhere except explicitly sanitized `body_html` and trusted `super_admin` ad scripts.
- **CSRF Protection:** Enabled on all web and admin state-changing requests.
- **File Upload Hardening:** Validate real MIME type (`finfo`), allowed extensions (`jpg, jpeg, png, webp`), max file size (`5 MB`), and store randomized UUID filenames inside `storage/app/public/media/YYYY-MM/`. Never execute scripts inside upload/cache directories (include `php_flag engine off` or handler removal in `public/cache/.htaccess` and `storage/app/public/.htaccess` where supported).
- **Image Service Hardening:** Whitelist presets only (`thumb_sm`, `card_md`, `lead_lg`, `hero_xl`), reject `..` path traversal, verify resolved `realpath()` starts with `storage_path('app/public/media')`.
- **API Rate Limiting:**
  - `GET /api/v1/search/suggest`: `30 req/min` per IP
  - `POST /api/v1/articles/{id}/view`: `10 req/min` per IP + session/fingerprint dedup cache key (`viewed:{id}:{ip_hash}`, TTL `10m`)
  - Other read endpoints: `60 req/min` per IP
- **HTTP Security Headers (`SecurityHeadersMiddleware`):**
  - `X-Frame-Options: SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), geolocation=(), microphone=(self)` (`microphone=(self)` is required for Bangla voice search)

---

## 7. Shared Hosting & XAMPP Deployment Topology

### 7.1 Local XAMPP Setup
- Create database `newspaper_db` with `utf8mb4_unicode_ci` collation via phpMyAdmin or `C:\xampp\mysql\bin\mysql.exe`.
- Serve either via `php artisan serve` (`http://127.0.0.1:8000`) or an Apache VirtualHost pointing `DocumentRoot` to `c:\xampp\htdocs\ProDo\Newspaper\public`.
- Keep Vite running (`npm run dev`) only during frontend edits; test production behavior regularly with `npm run build`.

### 7.2 cPanel Shared Hosting Layout
Keep sensitive application code **outside** `public_html`:

```text
/home/{cpanel_user}/
├── newspaper_app/              # Full Laravel project (app, config, routes, storage, vendor, .env)
│   └── public/                 # Empty or symlinked reference only if DocumentRoot cannot change
└── public_html/                # Copy contents of local public/ here (index.php, .htaccess, build/, fonts/, images/, cache/)
```

In `/home/{cpanel_user}/public_html/index.php`, point the two bootstrap paths to `../newspaper_app/`:
```php
require __DIR__.'/../newspaper_app/vendor/autoload.php';
$app = require_once __DIR__.'/../newspaper_app/bootstrap/app.php';
```
And bind the public path in `bootstrap/app.php` (if `public_html` differs from `public/`):
```php
$app->usePublicPath(dirname(__DIR__).'/../public_html');
```

### 7.3 Production `.env` Checklist & Release Steps
1. Build frontend assets **locally**: `npm ci && npm run build`.
2. Package release excluding `node_modules/`, `.git/`, local `.env`, `storage/logs/*`, `public/cache/img/*`, and `storage/app/public/media/*`.
3. Upload/extract into `/home/{cpanel_user}/newspaper_app/` and sync `public/build/` + `public/fonts/` + `public/images/` to `public_html/`.
4. Verify `.env` flags:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yourdomain.com`
   - `APP_TIMEZONE=UTC` (display formatted to `Asia/Dhaka` via `BanglaHelper` / `config/news.php`)
   - `CACHE_STORE=database` (or `file`)
   - `SESSION_DRIVER=database` (or `file`)
   - `QUEUE_CONNECTION=sync` (no queue worker daemon required on shared hosting)
5. Run over SSH (or cPanel Terminal):
   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
6. Add the single cPanel Cron Job (every minute):
   ```cron
   * * * * * cd /home/{cpanel_user}/newspaper_app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
7. Put Cloudflare in front of the domain with SSL **Full (strict)**, Brotli **ON**, and a Cache Rule caching `/build/*`, `/fonts/*`, and `/cache/img/*` for 1 month+.
