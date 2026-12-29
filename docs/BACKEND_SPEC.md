# Backend Specification

This document specifies all Laravel routes, JSON API v1 contracts, service layer interfaces, RBAC permissions, observers, and scheduled tasks. Database tables are defined in [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md).

---

## 1. Route Registry

> **Critical Route Ordering Gotcha (`routes/web.php`):**
> Static utility routes (`/latest-news`, `/country-map`, `/namaz-time`, `/calendar`, `/archive`, `/converter`, `/search`, `/topic/*`, `/author/*`, `/page/*`, `/rss/*`, `/sitemap.xml`, `/news-sitemap.xml`, `/img/*`) and `/admin/*` **must be registered BEFORE** the wildcard category routes (`/{category}`, `/{category}/{id}`, `/{category}/{subcategory}/{id}`). Also constrain `{id}` with `->whereNumber('id')` and `{category}`/`{subcategory}` with `->where('category', '[a-z0-9-]+')`.

### 1.1 Public SSR & Utility Routes (`routes/web.php`)

| Method | URI | Controller@Method | Notes / Cache |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `Public\HomeController@index` | Cached data via `home:payload:v1` |
| `GET` | `/latest-news` | `Public\CategoryController@latest` | Paginated (24/page), newest first |
| `GET` | `/country-map` | `Public\UtilityController@countryMap` | Passes 8 divisions & 64 districts JSON |
| `GET` | `/namaz-time` | `Public\UtilityController@namazTime` | Default district `dhaka` or `?district=` |
| `GET` | `/calendar` | `Public\UtilityController@calendar` | Gregorian + Bongabdo + Hijri month grid |
| `GET` | `/photo` | `Public\PhotoGalleryController@index` | Paginated `ছবিঘর` albums (`?category=`) |
| `GET` | `/photo/{id}` | `Public\PhotoGalleryController@show` | Album detail + `PhotoLightbox` + deduped view hit |
| `GET` | `/poll` | `Public\PollController@index` | Active & closed `অনলাইন জরিপ` archive |
| `GET` | `/ad/click/{ad}` | `Public\AdTrackingController@click` | Increments `clicks_count` via Query Builder & redirects `302` |
| `GET` | `/archive` | `Public\ArchiveController@index` | Filter by `?date=YYYY-MM-DD&category=` |
| `GET` | `/converter` | `Public\UtilityController@converter` | Client-side Bijoy ANSI ↔ Unicode page |
| `GET` | `/search` | `Public\SearchController@index` | `?q=...`, FULLTEXT + `LIKE` fallback |
| `GET` | `/topic/{slug}` | `Public\TopicController@show` | URL-decoded tag slug, paginated |
| `GET` | `/author/{slug}` | `Public\AuthorController@show` | Author bio + paginated articles |
| `GET` | `/page/{slug}` | `Public\PageController@show` | Static CMS page (`privacy-policy`, etc.) |
| `GET` | `/rss/rss.xml` | `Public\FeedController@rss` | `Content-Type: application/xml`, cached 10m |
| `GET` | `/sitemap.xml` | `Public\FeedController@sitemap` | Main sitemap index |
| `GET` | `/news-sitemap.xml` | `Public\FeedController@newsSitemap` | Google News sitemap (last 48h articles) |
| `GET` | `/img/resize/{preset}/{path}` | `Public\ImageController@resize` | `path` regex `.*`; whitelisted presets only |
| `GET` | `/img/og-banner/{article}` | `Public\ImageController@ogBanner` | `whereNumber('article')`; writes JPEG to `public/cache/img/` |
| `GET` | `/{category}/{subcategory}/{id}` | `Public\ArticleController@showSub` | Canonical subcategory article detail |
| `GET` | `/{category}/{id}` | `Public\ArticleController@show` | Canonical article detail (301 redirects if URL category mismatches article's primary category) |
| `GET` | `/{category}/{subcategory}` | `Public\CategoryController@showSub` | Subcategory listing (24/page) |
| `GET` | `/{category}` | `Public\CategoryController@show` | Top-level category listing (24/page) |

---

### 1.2 Public JSON API v1 (`routes/api.php`, prefix `/api/v1`)

| Method | URI | Controller@Method | Throttle |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/news/breaking` | `Api\V1\NewsApiController@breaking` | `60,1` |
| `GET` | `/api/v1/news/latest` | `Api\V1\NewsApiController@latest` | `60,1` |
| `GET` | `/api/v1/news/popular` | `Api\V1\NewsApiController@popular` | `60,1` |
| `GET` | `/api/v1/search/suggest` | `Api\V1\SearchApiController@suggest` | `30,1` |
| `GET` | `/api/v1/districts/{slug}/news` | `Api\V1\DistrictApiController@news` | `60,1` |
| `GET` | `/api/v1/prayer-times` | `Api\V1\PrayerApiController@show` | `60,1` |
| `POST` | `/api/v1/articles/{id}/view` | `Api\V1\ViewTrackingController@store` | `10,1` |
| `POST` | `/api/v1/polls/{poll}/vote` | `Api\V1\PollApiController@vote` | `15,1` |
| `POST` | `/api/v1/ads/{ad}/impression` | `Api\V1\AdApiController@impression` | `60,1` |

---

### 1.3 Admin Panel Routes (`routes/admin.php`, prefix `/admin`, name `admin.`)

Guest routes:
- `GET /admin/login` → `Admin\AuthController@showLogin`
- `POST /admin/login` → `Admin\AuthController@login` (`throttle:5,1`)

Authenticated routes (`middleware: ['auth', 'active_user']`):
- `POST /admin/logout` → `Admin\AuthController@logout`
- `GET /admin` → `Admin\DashboardController@index` (KPIs, 7-day traffic chart, category breakdown, draft/scheduled queue, system info)
- `GET/PUT /admin/profile` & `PUT /admin/profile/password` → `Admin\ProfileController`
- `GET /admin/articles/search-inline` → Inline `"আরও পড়ুন"` JSON search
- `GET /admin/articles/leads` & `PUT /admin/articles/leads` → Lead order manager (positions 1–8, `editor+`)
- `GET/PUT /admin/articles/breaking` & `PUT /admin/articles/special` → Breaking ticker & Special Box manager (`editor+`)
- `POST /admin/articles/bulk`, `POST /admin/articles/{article}/toggle`, `POST /admin/articles/{article}/duplicate`, `POST /admin/articles/{id}/restore` (`editor+`)
- `DELETE /admin/articles/{id}/force` (`super_admin` permanent delete from Trash)
- `GET /admin/articles/{article}/preview` → Unpublished draft/scheduled article preview
- `resource /admin/articles` → `Admin\ArticleController` (create, edit, publish, archive, soft delete)
- `resource /admin/categories` + `POST /admin/categories/{category}/toggle` (`editor+`)
- `resource /admin/tags` + `POST /admin/tags/{tag}/toggle-trending` (`editor+`)
- `GET/POST/PUT/DELETE /admin/media` → `Admin\MediaController` (JSON support + metadata edit)
- `resource /admin/videos` + `POST /admin/videos/{video}/toggle` (`editor+`)
- `resource /admin/galleries` + `POST /admin/galleries/{gallery}/toggle` (`editor+`)
- `resource /admin/polls` + `POST /admin/polls/{poll}/toggle` (`editor+`)
- `resource /admin/ads` + `POST /admin/ads/{ad}/toggle` + `POST /admin/ads/{ad}/reset-stats` (`super_admin` only for `type=script`)
- `resource /admin/pages` + `POST /admin/pages/{page}/toggle` (`editor+`)
- `resource /admin/users` + `POST /admin/users/{user}/toggle` (`super_admin` only)
- `GET/PUT /admin/settings` & `POST /admin/settings/brand-assets` → `Admin\SettingController` (`super_admin` only)
- `GET /admin/activity-logs` → `Admin\ActivityLogController@index` (`super_admin` only)
- `POST /admin/cache/clear` → `Admin\CacheController@clear` (`editor+`)
- `POST /admin/system/run-scheduler` (`editor+`) & `POST /admin/system/clear-image-cache` (`super_admin` only)

---

## 2. Exact JSON API v1 Contracts

### Standard Error Envelope
All non-2xx API responses return:
```json
{
  "message": "Human-readable summary",
  "errors": {
    "q": ["Search query must be at least 2 characters."]
  }
}
```

### Article Summary Card Object (Reused across news endpoints)
```json
{
  "id": 352770,
  "title": "বাংলাদেশকে আর কখনো তাঁবেদার রাষ্ট্র হতে দেওয়া হবে না: প্রধানমন্ত্রী",
  "excerpt": "সংক্ষিপ্ত সারসংক্ষেপ...",
  "category": {
    "name_bn": "জাতীয়",
    "slug": "national"
  },
  "url": "/national/352770",
  "image_thumb": "/img/resize/thumb_sm/media/images/2026-12/sample.jpg",
  "image_card": "/img/resize/card_md/media/images/2026-12/sample.jpg",
  "published_at": "2026-12-29T05:40:00Z",
  "published_at_bn": "২৯ ডিসেম্বর ২০২৬, ১১:৪০ এএম",
  "relative_time_bn": "১৫ মিনিট আগে"
}
```

### `GET /api/v1/news/breaking`
Returns up to 10 active breaking headlines (`is_breaking=1`, `status=published`, `published_at <= now()`).
```json
{
  "items": [
    {
      "id": 352770,
      "title": "প্রধান শিরোনাম এখানে",
      "url": "/national/352770",
      "published_at": "2026-12-29T05:40:00Z"
    }
  ],
  "updated_at": "2026-12-29T06:00:00Z"
}
```

### `GET /api/v1/news/latest?limit=5`
- Query params: `limit` (int, `1..20`, default `5`).
- Response: `{ "items": [ArticleSummary...] }`.

### `GET /api/v1/news/popular?window=24h&limit=5`
- Query params: `window` (`24h` | `7d`, default `24h`), `limit` (int, `1..20`, default `5`).
- Response: `{ "window": "24h", "items": [ArticleSummary + { "views": 1420 }] }`.

### `GET /api/v1/search/suggest?q={query}`
- Query params: `q` (string, min 2 chars, max 100 chars). Returns `422` if shorter than 2 chars.
- Response: `{ "query": "নির্বাচন", "items": [ArticleSummary (max 6)...], "search_url": "/search?q=%E0%A6%A8%E0%A6%BF..." }`.

### `GET /api/v1/districts/{slug}/news?page=1`
- Returns `404` if district slug does not exist.
- Response:
```json
{
  "district": { "name_bn": "চট্টগ্রাম", "slug": "chattogram", "division_bn": "চট্টগ্রাম" },
  "items": [],
  "pagination": { "current_page": 1, "last_page": 4, "total": 42 }
}
```

### `GET /api/v1/prayer-times?district=dhaka&date=2026-12-29`
- Query params: `district` (slug, default `dhaka`), `date` (`YYYY-MM-DD`, default today in `Asia/Dhaka`).
- Response:
```json
{
  "district": { "name_bn": "ঢাকা", "slug": "dhaka" },
  "date": "2026-12-29",
  "date_bn": "মঙ্গলবার - ২৯ ডিসেম্বর ২০২৬",
  "hijri_bn": "২০ রজব ১৪৪৮",
  "next_prayer": { "key": "dhuhr", "name_bn": "জোহর", "starts_at": "2026-12-29T06:00:00Z" },
  "times": [
    { "key": "fajr", "name_bn": "ফজর", "time_bn": "০৫:২০ এএম", "time_24": "05:20" },
    { "key": "sunrise", "name_bn": "সূর্যোদয়", "time_bn": "০৬:৪০ এএম", "time_24": "06:40" },
    { "key": "dhuhr", "name_bn": "জোহর", "time_bn": "১২:০০ পিএম", "time_24": "12:00" },
    { "key": "asr", "name_bn": "আসর", "time_bn": "০৩:৪৫ পিএম", "time_24": "15:45" },
    { "key": "maghrib", "name_bn": "মাগরিব", "time_bn": "০৫:২১ পিএম", "time_24": "17:21" },
    { "key": "isha", "name_bn": "ইশা", "time_bn": "০৬:৪০ পিএম", "time_24": "18:40" }
  ]
}
```

### `POST /api/v1/articles/{id}/view`
- Validates published article exists (`404` otherwise).
- Deduplicates using cache key `viewed:{id}:{sha256(ip)}` with TTL `10m` so refreshes do not inflate counts.
- Performs atomic upsert on `article_views_daily (article_id, view_date)` and lightweight `DB::table('articles')->where('id', $id)->increment('view_count')` (bypasses Eloquent observers so article caches are NOT busted!).
- Response: `204 No Content`.

---

## 3. Service Layer Contracts (`app/Services/` & `app/Support/`)

| Class | Key Public Methods | Responsibility |
| :--- | :--- | :--- |
| `App\Services\HomePageService` | `getPayload(): array`, `getNavCategories(): array`, `getTrendingTags(): Collection` | Builds cached homepage structure: lead slots (1–8, filling missing slots with latest published), special box, active category blocks grouped by `home_layout`, multimedia videos, latest/popular 5-item lists. |
| `App\Services\ArticleService` | `findPublishedOrFail(int $id): Article`, `getCategoryFeed(Category $cat, int $perPage = 24)`, `getRelated(Article $article, int $limit = 15)`, `search(string $q, int $perPage = 20)`, `recordView(int $id, string $ip): void` | Canonical article queries, `FULLTEXT` search with `LIKE` fallback for short queries, related category stories, view deduplication & upsert. |
| `App\Services\SeoSchemaService` | `forHome(): array`, `forCategory(Category $cat): array`, `forArticle(Article $article): array` | Returns `<title>`, meta description, canonical URL, OpenGraph (`og:locale=bn_BD`, `og:image=1200×625`), Twitter Card, and JSON-LD arrays (`NewsMediaOrganization`, `WebSite` with `SearchAction`, `NewsArticle`, `BreadcrumbList`). |
| `App\Services\ImageOptimizationService` | `resize(string $preset, string $relativePath): string`, `generateOgBanner(Article $article): string`, `preGeneratePresets(Media $media): void`, `purgeForPath(string $relativePath): void` | Uses `intervention/image` GD driver. Strict preset whitelist (`thumb_sm`, `card_md`, `lead_lg`, `hero_xl`, `og_banner`). Prevents path traversal. Writes static outputs to `public/cache/img/`. |
| `App\Services\PrayerTimeService` | `getDailyTimes(District $district, Carbon $date): array` | Computes accurate Bangladesh prayer times (Karachi / Islamic Foundation method, Hanafi Asr configurable in `config/news.php`) using district `lat`/`lng`. Cached 24h per district/date. |
| `App\Services\FeedService` | `buildRss(): string`, `buildSitemapIndex(): string`, `buildNewsSitemap(): string` | Generates valid RSS 2.0 XML (`/rss/rss.xml`), sitemap index, and Google News sitemap (`news:news` tags for last 48h articles). |
| `App\Support\BanglaHelper` | `toBnDigits(string\|int $val): string`, `toEnDigits(string $val): string`, `formatDateBn(Carbon $utc): string`, `formatDateTimeBn(Carbon $utc): string`, `formatBongabdo(Carbon $utc): string`, `formatHijriBn(Carbon $utc): string`, `relativeTimeBn(Carbon $utc): string` | Single source of truth for Bengali numerals, `Asia/Dhaka` timezone conversion, Gregorian/Bongabdo/Hijri dates, and relative times (`১৫ মিনিট আগে`). |
| `App\Support\HtmlSanitizer` | `clean(string $dirtyHtml): string` | Strict HTML allowlist sanitization (via `ezyang/htmlpurifier` or equivalent) for `body_html` and `pages.body_html`. Whitelists only YouTube/safe `<iframe>` embeds. |
| `App\Support\CacheKeys` | Constant builders for every key in [ARCHITECTURE.md](ARCHITECTURE.md#5-caching--invalidation-matrix) | Eliminates typo-prone cache keys across services and observers. |

### Image Preset Whitelist (`config/news.php`)
```php
'image_presets' => [
    'thumb_sm' => ['width' => 160, 'height' => 90,  'format' => 'webp', 'quality' => 75],
    'card_md'  => ['width' => 400, 'height' => 225, 'format' => 'webp', 'quality' => 78],
    'lead_lg'  => ['width' => 640, 'height' => 360, 'format' => 'webp', 'quality' => 80],
    'hero_xl'  => ['width' => 960, 'height' => 540, 'format' => 'webp', 'quality' => 82],
],
'og_banner' => ['width' => 1200, 'height' => 625, 'format' => 'jpg', 'quality' => 85],
```

---

## 4. RBAC Permission Matrix

| Capability | `super_admin` | `editor` | `sub_editor` | `reporter` |
| :--- | :---: | :---: | :---: | :---: |
| Create / edit **own** draft articles | Yes | Yes | Yes | Yes |
| Edit **any** article | Yes | Yes | Yes | No |
| Publish / schedule / archive articles | Yes | Yes | No | No |
| Manage Lead (1–8), Breaking & Special flags | Yes | Yes | No | No |
| Delete (soft) articles | Yes | Yes | No | No |
| Manage Media library (upload / select) | Yes | Yes | Yes | Yes |
| Delete Media files | Yes | Yes | No | No |
| Manage Categories, Tags, Videos, Pages | Yes | Yes | No | No |
| Manage Ad Slots (`image_banner`) | Yes | Yes | No | No |
| Manage Ad Slots (`script` HTML/JS) | Yes | No | No | No |
| Manage Users & Roles / Site Settings | Yes | No | No | No |
| Clear System Cache | Yes | Yes | No | No |

---

## 5. Observers & Scheduled Tasks

### Observers (`app/Providers/AppServiceProvider.php`)
- **`ArticleObserver`** (`saved`, `deleted`, `restored`):
  - Forget `home:payload:v1`, `breaking:latest:v1`, `widget:latest:v1`, `feed:rss:v1`, `feed:sitemap:news:v1`, `article:{id}:v1`.
  - Forget first 3 pages of the article's category/subcategory listings.
  - If `featured_image_id` changed, delete `public/cache/img/og-banner/{id}.jpg`.
  - **Note:** Never fire `ArticleObserver` when incrementing view counts (use Query Builder `increment()` inside `ArticleService::recordView`).
- **`CategoryObserver`**: Forget `nav:categories:v1` and `home:payload:v1`.
- **`TagObserver`**: Forget `home:trending_tags:v1`.
- **`AdSlotObserver`**: Forget `ads:active:v1`.
- **`SiteSettingObserver`**: Forget `site:settings:v1`.

### Scheduled Tasks (`routes/console.php`)
Triggered every minute by the single cPanel cron entry (`php artisan schedule:run`):
1. **Auto-publish scheduled articles** (`everyMinute()`): promotes `articles` where `status = 'scheduled' AND published_at <= now()` to `status = 'published'` and clears homepage/breaking/feed caches when at least one row changes.
2. **Prune expired view-dedup locks** (automatic via Laravel cache GC / `cache:prune-stale-tags` if needed).
3. **Log health / optional sitemap regeneration** (`dailyAt('02:00')`).
