# Database Schema Specification

All tables use **MySQL/MariaDB InnoDB** with **`CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`** to store Bengali script, diacritics, emojis, and English content cleanly.

- **Timestamps:** Stored in **UTC**; rendered to readers in `Asia/Dhaka` (`+06:00`) via `App\Support\BanglaHelper`.
- **Soft Deletes:** Enabled on `articles` and `users` (`deleted_at`).
- **Foreign Keys:** Explicit constraints with deliberate `ON DELETE` rules (never accidentally cascade-delete editorial history).

---

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ ARTICLES : writes
    USERS ||--o{ MEDIA : uploads
    CATEGORIES ||--o{ CATEGORIES : parent_of
    CATEGORIES ||--o{ ARTICLES : primary_category
    CATEGORIES ||--o{ ARTICLES : subcategory
    CATEGORIES ||--o{ VIDEOS : categorizes
    DIVISIONS ||--o{ DISTRICTS : contains
    DISTRICTS ||--o{ ARTICLES : locates
    MEDIA ||--o{ ARTICLES : featured_image
    ARTICLES ||--o{ ARTICLE_TAG : tagged_with
    TAGS ||--o{ ARTICLE_TAG : labels
    ARTICLES ||--o{ ARTICLE_VIEWS_DAILY : tracked_daily
```

---

## 2. Table Specifications (13 Tables)

### 2.1 `users`
Editorial staff accounts for `/admin/*` and public author profiles (`/author/{slug}`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `name` | `VARCHAR(120)` | NOT NULL | Display name (English/internal) |
| `name_bn` | `VARCHAR(120)` | NULL | Public Bangla byline name |
| `slug` | `VARCHAR(140)` | NOT NULL, UNIQUE | Used in `/author/{slug}` |
| `email` | `VARCHAR(190)` | NOT NULL, UNIQUE | Login email |
| `password` | `VARCHAR(255)` | NOT NULL | Bcrypt/Argon2 hash |
| `role` | `ENUM('super_admin','editor','sub_editor','reporter')` | NOT NULL DEFAULT `'reporter'` | Indexed |
| `designation_bn` | `VARCHAR(120)` | NULL | e.g., `জ্যেষ্ঠ প্রতিবেদক` |
| `bio` | `TEXT` | NULL | Author profile bio |
| `avatar_path` | `VARCHAR(255)` | NULL | Relative path under `storage/app/public/` |
| `is_active` | `TINYINT(1)` | NOT NULL DEFAULT `1` | Inactive users cannot log in |
| `remember_token` | `VARCHAR(100)` | NULL | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |
| `deleted_at` | `TIMESTAMP` | NULL | Soft delete |

---

### 2.2 `categories`
Primary navigation items, subcategories (e.g., `স্পোর্টস → ক্রিকেট`), and homepage section configuration.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `parent_id` | `BIGINT UNSIGNED` | NULL, FK → `categories.id` (`SET NULL`) | NULL = top-level category |
| `name_bn` | `VARCHAR(100)` | NOT NULL | e.g., `জাতীয়`, `রাজনীতি` |
| `slug` | `VARCHAR(100)` | NOT NULL, UNIQUE | URL segment (`national`, `sports`, `cricket`) |
| `show_in_nav` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Show in primary charcoal navbar |
| `nav_order` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `0` | Ascending order in navbar |
| `home_layout` | `ENUM('asymmetric_grid','four_col_row','two_col_sidebar','list_compact','none')` | NOT NULL DEFAULT `'none'` | Controls homepage section block template |
| `home_order` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `0` | Ascending order on homepage |
| `home_limit` | `TINYINT UNSIGNED` | NOT NULL DEFAULT `6` | Articles loaded in homepage block |
| `is_active` | `TINYINT(1)` | NOT NULL DEFAULT `1` | Indexed with `(show_in_nav, nav_order)` & `(home_layout, home_order)` |
| `meta_title` | `VARCHAR(180)` | NULL | SEO override |
| `meta_description` | `VARCHAR(300)` | NULL | SEO override |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.3 `divisions`
8 administrative divisions of Bangladesh.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `name_bn` | `VARCHAR(80)` | NOT NULL | e.g., `ঢাকা` |
| `name_en` | `VARCHAR(80)` | NOT NULL | e.g., `Dhaka` |
| `slug` | `VARCHAR(80)` | NOT NULL, UNIQUE | e.g., `dhaka` |
| `sort_order` | `TINYINT UNSIGNED` | NOT NULL DEFAULT `0` | |

---

### 2.4 `districts`
64 districts of Bangladesh for `/country-map` filtering and district-specific prayer times (`/namaz-time`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `division_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `divisions.id` (`RESTRICT`) | Indexed |
| `name_bn` | `VARCHAR(80)` | NOT NULL | e.g., `চট্টগ্রাম` |
| `name_en` | `VARCHAR(80)` | NOT NULL | e.g., `Chattogram` |
| `slug` | `VARCHAR(80)` | NOT NULL, UNIQUE | e.g., `chattogram` |
| `svg_id` | `VARCHAR(60)` | NOT NULL, UNIQUE | Matches `<path id="...">` in `BangladeshMap.vue` |
| `lat` | `DECIMAL(9,6)` | NOT NULL | Latitude for prayer-time calculation |
| `lng` | `DECIMAL(9,6)` | NOT NULL | Longitude for prayer-time calculation |

---

### 2.5 `media`
Uploaded original image library managed inside `/admin/media`.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `disk` | `VARCHAR(30)` | NOT NULL DEFAULT `'public'` | Laravel filesystem disk |
| `path` | `VARCHAR(255)` | NOT NULL, UNIQUE | e.g., `media/images/2026-12/a1b2c3.jpg` |
| `original_name` | `VARCHAR(255)` | NOT NULL | Sanitized upload filename |
| `mime_type` | `VARCHAR(80)` | NOT NULL | Verified via `finfo` |
| `size_bytes` | `INT UNSIGNED` | NOT NULL | File size in bytes |
| `width` | `SMALLINT UNSIGNED` | NULL | Pixel width |
| `height` | `SMALLINT UNSIGNED` | NULL | Pixel height |
| `alt_text` | `VARCHAR(255)` | NULL | Default alt attribute |
| `caption` | `VARCHAR(350)` | NULL | Default Bangla caption |
| `uploaded_by` | `BIGINT UNSIGNED` | NULL, FK → `users.id` (`SET NULL`) | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.6 `articles`
Core editorial content table. The numeric `id` is the permanent identifier used in canonical URLs (`/{category}/{id}`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Permanent URL ID |
| `category_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `categories.id` (`RESTRICT`) | Primary top-level category |
| `subcategory_id` | `BIGINT UNSIGNED` | NULL, FK → `categories.id` (`SET NULL`) | Optional child category |
| `author_id` | `BIGINT UNSIGNED` | NULL, FK → `users.id` (`SET NULL`) | Linked staff profile |
| `district_id` | `BIGINT UNSIGNED` | NULL, FK → `districts.id` (`SET NULL`) | Used by `/country-map` |
| `featured_image_id` | `BIGINT UNSIGNED` | NULL, FK → `media.id` (`SET NULL`) | Main 16:9 lead image |
| `kicker` | `VARCHAR(120)` | NULL | Optional short eyebrow/sub-headline |
| `title` | `VARCHAR(300)` | NOT NULL | Main Bangla headline (`<h1>`) |
| `slug` | `VARCHAR(320)` | NOT NULL | Internal/SEO slug (not required for routing) |
| `excerpt` | `TEXT` | NULL | Short summary for cards, RSS, and `og:description` |
| `body_html` | `LONGTEXT` | NOT NULL | Sanitized HTML body |
| `image_caption` | `VARCHAR(350)` | NULL | Override caption for this article |
| `reporter_name` | `VARCHAR(120)` | NULL | e.g., `জ্যেষ্ঠ প্রতিবেদক` |
| `reporter_initials` | `VARCHAR(30)` | NULL | e.g., `বিইউ/এসআই` shown at article end |
| `status` | `ENUM('draft','scheduled','published','archived')` | NOT NULL DEFAULT `'draft'` | Editorial workflow state |
| `is_lead` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Featured in homepage hero section |
| `lead_position` | `TINYINT UNSIGNED` | NULL | `1` = center big hero; `2–3` = below hero; `4–8` = left column |
| `is_breaking` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Appears in bottom `শিরোনাম` ticker |
| `is_special` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Appears in homepage right cream box |
| `special_group` | `VARCHAR(100)` | NULL | e.g., `সালতামামি ২০২৬` |
| `view_count` | `INT UNSIGNED` | NOT NULL DEFAULT `0` | Lifetime total (incremented asynchronously/batch) |
| `published_at` | `TIMESTAMP` | NULL | UTC publish time (or future schedule time) |
| `meta_title` | `VARCHAR(180)` | NULL | SEO `<title>` override |
| `meta_description` | `VARCHAR(300)` | NULL | Meta description override |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |
| `deleted_at` | `TIMESTAMP` | NULL | Soft delete |

**Indexes on `articles`:**
- `INDEX idx_articles_pub (status, published_at DESC)` — latest news, homepage, feeds
- `INDEX idx_articles_cat_pub (category_id, status, published_at DESC)` — category pages & blocks
- `INDEX idx_articles_sub_pub (subcategory_id, status, published_at DESC)` — subcategory pages
- `INDEX idx_articles_district_pub (district_id, status, published_at DESC)` — country map
- `INDEX idx_articles_lead (status, is_lead, lead_position)` — hero section
- `INDEX idx_articles_breaking (status, is_breaking, published_at DESC)` — ticker
- `INDEX idx_articles_special (status, is_special, published_at DESC)` — special box
- `FULLTEXT INDEX ft_articles_search (title, excerpt, body_html)` — Bangla/English search

---

### 2.7 `tags`
Topic labels used for article pills and the homepage trending bar (`আলোচিত খবর`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `name_bn` | `VARCHAR(100)` | NOT NULL | e.g., `তারেক রহমান`, `শীত`, `ডেঙ্গু` |
| `slug` | `VARCHAR(140)` | NOT NULL, UNIQUE | URL-safe slug for `/topic/{slug}` |
| `is_trending` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Shown in top `আলোচিত খবর` pill bar |
| `trending_order` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `0` | Ascending order |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.8 `article_tag` (Pivot)
| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `article_id` | `BIGINT UNSIGNED` | PK, FK → `articles.id` (`CASCADE`) | Composite PK `(article_id, tag_id)` |
| `tag_id` | `BIGINT UNSIGNED` | PK, FK → `tags.id` (`CASCADE`) | Indexed on `tag_id` for `/topic/{slug}` |

---

### 2.9 `videos`
YouTube multimedia cards displayed in the homepage `মেইল মাল্টিমিডিয়া` section.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `title` | `VARCHAR(250)` | NOT NULL | Bangla video headline |
| `youtube_id` | `VARCHAR(32)` | NOT NULL | 11-char YouTube ID (e.g., `dQw4w9WgXcQ`) |
| `thumbnail_url` | `VARCHAR(255)` | NULL | Optional custom thumb; falls back to YouTube HQ thumb |
| `category_id` | `BIGINT UNSIGNED` | NULL, FK → `categories.id` (`SET NULL`) | |
| `is_featured` | `TINYINT(1)` | NOT NULL DEFAULT `0` | |
| `status` | `ENUM('draft','published')` | NOT NULL DEFAULT `'published'` | |
| `published_at` | `TIMESTAMP` | NULL | Indexed `(status, published_at DESC)` |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.10 `ad_slots`
Managed ad zones supporting Google AdSense/GPT scripts or direct sponsor image banners.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `slot_key` | `VARCHAR(80)` | NOT NULL, UNIQUE | e.g., `header_leaderboard`, `home_mid_1`, `article_sidebar_300x250`, `article_inline_1` |
| `label` | `VARCHAR(120)` | NOT NULL | Admin human-readable label |
| `type` | `ENUM('script','image_banner')` | NOT NULL DEFAULT `'image_banner'` | |
| `format` | `VARCHAR(40)` | NOT NULL DEFAULT `'leaderboard'` | `leaderboard`, `billboard`, `sidebar_rect`, `inline_banner`, `sticky_bottom`, `popup_modal`, `native_card` |
| `code_html` | `TEXT` | NULL | Trusted AdSense/GPT snippet (`super_admin` only) |
| `image_path` | `VARCHAR(255)` | NULL | Desktop banner image for direct sponsor ads |
| `mobile_image_path` | `VARCHAR(255)` | NULL | Optional responsive mobile creative |
| `sponsor_name` | `VARCHAR(120)` | NULL | Sponsor/brand attribution |
| `headline` | `VARCHAR(220)` | NULL | Native card / popup headline |
| `cta_text` | `VARCHAR(60)` | NULL | Native card / popup CTA label |
| `target_url` | `VARCHAR(500)` | NULL | Click-through URL (routed via `/ad/click/{id}`) |
| `device` | `ENUM('all','desktop','mobile')` | NOT NULL DEFAULT `'all'` | Responsive display rule |
| `category_id` | `BIGINT UNSIGNED` | NULL, FK → `categories.id` (`SET NULL`) | Optional category targeting |
| `priority` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `10` | Sort priority |
| `is_dismissible` | `TINYINT(1)` | NOT NULL DEFAULT `1` | Allow closing sticky/popup ads |
| `starts_at` | `TIMESTAMP` | NULL | Optional schedule start (UTC) |
| `ends_at` | `TIMESTAMP` | NULL | Optional schedule end (UTC) |
| `is_active` | `TINYINT(1)` | NOT NULL DEFAULT `1` | |
| `impressions_count` | `BIGINT UNSIGNED` | NOT NULL DEFAULT `0` | Deduped Query Builder increment |
| `clicks_count` | `BIGINT UNSIGNED` | NOT NULL DEFAULT `0` | Query Builder increment |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.11 `pages`
Static editorial/company pages served at `/page/{slug}`.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `slug` | `VARCHAR(100)` | NOT NULL, UNIQUE | `privacy-policy`, `about-us`, `contact-us`, `team`, `career` |
| `title_bn` | `VARCHAR(180)` | NOT NULL | Page heading |
| `body_html` | `LONGTEXT` | NOT NULL | Sanitized HTML body |
| `meta_description` | `VARCHAR(300)` | NULL | |
| `is_active` | `TINYINT(1)` | NOT NULL DEFAULT `1` | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.12 `site_settings`
Key-value configuration edited from `/admin/settings` and cached as `site:settings:v1`.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `group` | `VARCHAR(60)` | NOT NULL DEFAULT `'general'` | `general`, `social`, `seo`, `editorial`, `analytics` |
| `key` | `VARCHAR(100)` | NOT NULL, UNIQUE | e.g., `site_name_bn`, `editor_acting`, `fb_url`, `special_box_title` |
| `value` | `LONGTEXT` | NULL | Plain text or JSON |
| `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.13 `article_views_daily`
High-write-friendly daily hit counter used to compute 24-hour and 7-day `জনপ্রিয়` rankings (see [ADR-002](decisions/0002-mysql-schema-and-url-routing.md)).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `article_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `articles.id` (`CASCADE`) | |
| `view_date` | `DATE` | NOT NULL | UTC date (`YYYY-MM-DD`) |
| `views` | `INT UNSIGNED` | NOT NULL DEFAULT `0` | Atomic increment |

**Indexes:**
- `UNIQUE KEY uq_article_date (article_id, view_date)`
- `INDEX idx_view_date_views (view_date, views DESC)`

---

### 2.14 `activity_logs`
Editorial & system audit trail displayed to `super_admin` at `/admin/activity-logs`.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `user_id` | `BIGINT UNSIGNED` | NULL, FK → `users.id` (`SET NULL`) | Acting staff user |
| `action` | `VARCHAR(80)` | NOT NULL | Indexed (e.g., `article.created`, `leads.updated`, `settings.updated`) |
| `subject_type` | `VARCHAR(100)` | NULL | Model basename (`Article`, `User`, `Tag`, etc.) |
| `subject_id` | `BIGINT UNSIGNED` | NULL | Indexed with `subject_type` |
| `description` | `VARCHAR(350)` | NOT NULL | Bangla human-readable summary |
| `ip_address` | `VARCHAR(45)` | NULL | Request IP |
| `meta` | `JSON` | NULL | Optional structured metadata |
| `created_at` | `TIMESTAMP` | NULL | Indexed |

---

### 2.15 `photo_galleries`
Photo album headers for `ছবিঘর` (`/photo`, `/photo/{id}`, `/admin/galleries`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `title` | `VARCHAR(250)` | NOT NULL | Bangla album headline |
| `slug` | `VARCHAR(260)` | NOT NULL, UNIQUE | URL-safe unique slug |
| `description` | `TEXT` | NULL | Album intro |
| `category_id` | `BIGINT UNSIGNED` | NULL, FK → `categories.id` (`SET NULL`) | |
| `cover_media_id` | `BIGINT UNSIGNED` | NULL, FK → `media.id` (`SET NULL`) | Auto-defaults to first item |
| `photographer_name` | `VARCHAR(120)` | NULL | |
| `author_id` | `BIGINT UNSIGNED` | NULL, FK → `users.id` (`SET NULL`) | |
| `status` | `ENUM('draft','published')` | NOT NULL DEFAULT `'draft'` | Indexed with `published_at` |
| `is_featured` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Indexed with `status` |
| `published_at` | `TIMESTAMP` | NULL | UTC |
| `view_count` | `BIGINT UNSIGNED` | NOT NULL DEFAULT `0` | Deduped Query Builder increment |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.16 `photo_gallery_items`
Ordered photos inside each `photo_galleries` album.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `photo_gallery_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `photo_galleries.id` (`CASCADE`) | Indexed with `sort_order` |
| `media_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `media.id` (`CASCADE`) | |
| `caption` | `VARCHAR(500)` | NULL | |
| `credit` | `VARCHAR(120)` | NULL | |
| `sort_order` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `0` | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.17 `polls`
Reader opinion polls (`অনলাইন জরিপ`, `/poll`, `/admin/polls`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `question` | `VARCHAR(400)` | NOT NULL | Poll question |
| `description` | `VARCHAR(500)` | NULL | Optional context |
| `image_media_id` | `BIGINT UNSIGNED` | NULL, FK → `media.id` (`SET NULL`) | Optional banner |
| `is_active` | `TINYINT(1)` | NOT NULL DEFAULT `1` | Indexed with `is_featured` |
| `is_featured` | `TINYINT(1)` | NOT NULL DEFAULT `0` | Homepage featured poll |
| `ends_at` | `TIMESTAMP` | NULL | UTC deadline; indexed |
| `total_votes` | `BIGINT UNSIGNED` | NOT NULL DEFAULT `0` | Atomic increment on vote |
| `created_by` | `BIGINT UNSIGNED` | NULL, FK → `users.id` (`SET NULL`) | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.18 `poll_options`
Choices (2–6) belonging to a poll.

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `poll_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `polls.id` (`CASCADE`) | Indexed with `sort_order` |
| `label_bn` | `VARCHAR(160)` | NOT NULL | Option label |
| `sort_order` | `SMALLINT UNSIGNED` | NOT NULL DEFAULT `0` | |
| `votes_count` | `BIGINT UNSIGNED` | NOT NULL DEFAULT `0` | Preserved on edit |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | |

---

### 2.19 `poll_votes`
Hashed duplicate-vote prevention log (`UNIQUE(poll_id, voter_hash)`).

| Column | Type | Null / Default | Notes / Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `poll_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `polls.id` (`CASCADE`) | |
| `poll_option_id` | `BIGINT UNSIGNED` | NOT NULL, FK → `poll_options.id` (`CASCADE`) | |
| `voter_hash` | `CHAR(64)` | NOT NULL | SHA-256 of IP + UA + `app.key` |
| `created_at` | `TIMESTAMP` | NULL | UTC |

*(Plus Laravel's standard `sessions`, `cache`, `cache_locks`, `password_reset_tokens`, and `failed_jobs` tables created by framework defaults when using `database` session/cache drivers.)*

---

## 3. Seed Data Requirements (`database/seeders/`)

Running `php artisan migrate:fresh --seed` must populate a complete, realistic Bangla demo portal immediately:

1. **`DivisionDistrictSeeder`:** All **8 divisions** and **64 districts** of Bangladesh with accurate `name_bn`, `name_en`, `slug`, `svg_id`, `lat`, and `lng`.
2. **`CategorySeeder`:** Primary nav categories matching Dhaka Mail's structure (`national` জাতীয়, `politics` রাজনীতি, `international` আন্তর্জাতিক, `country` সারাদেশ, `economy` অর্থনীতি, `sports` স্পোর্টস with children `cricket`/`football`/`tennis`/`others`, `entertainment` বিনোদন, `lifestyle` লাইফস্টাইল, `islam` ইসলাম, `tech` তথ্য-প্রযুক্তি, `automobile` অটোমোবাইল, `education` শিক্ষা) plus secondary/dropdown categories (`jobs`, `health`, `science`, `opinion`, `literature`, `cockpit`, `migration`, `law`, `special-report`, `women-children`, `weather`, `probash`, `interview`, `offbeat`, `agriculture`, `corporate`). Assign `home_layout` and `home_order` for the featured homepage sections.
3. **`UserSeeder`:** 4 demo staff accounts (one per role: `super_admin`, `editor`, `sub_editor`, `reporter`) using clearly documented local-dev passwords (only seeded outside `production`).
4. **`PageSeeder`:** 5 footer info pages (`privacy-policy`, `about-us`, `contact-us`, `team`, `career`).
5. **`AdSlotSeeder`:** Default slots (`header_leaderboard`, `home_mid_1`, `home_mid_2`, `article_sidebar_300x250`, `article_inline_1`) seeded as clean inactive/house-promo placeholders.
6. **`SiteSettingSeeder`:** Brand name, tagline, editor names, office address, phone, email, social URLs, `special_box_title` (`বিশেষ আয়োজন`), and default meta tags.
7. **`DemoContentSeeder`:** 10 trending tags, 6 YouTube multimedia videos, and **35+ realistic Bangla demo articles** covering leads 1–8, breaking ticker items (6+), special-box items (8+), and every visible homepage category block, plus generated placeholder local images in `storage/app/public/media/demo/` and 7 days of synthetic `article_views_daily` rows so the `জনপ্রিয়` tab renders meaningful rankings immediately.
