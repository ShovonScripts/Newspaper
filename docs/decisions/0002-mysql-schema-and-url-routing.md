# ADR-002: MySQL Schema Design, Canonical URLs, and Daily View Tracking

## Status
Accepted

## Date
2026-12-29

## Context
A high-traffic Bangla news portal needs:
- Full Unicode fidelity for Bengali script (`বাংলা`), diacritics, emojis, and mixed English terms.
- Stable, shareable article URLs modeled after `dhakamail.com` (`/{category}/{id}`, `/{category}/{subcategory}/{id}`, `/topic/{slug}`).
- Accurate "Popular" (`জনপ্রিয়`) news rankings over rolling 24-hour and 7-day windows without locking the `articles` table on every page view.
- Full-text search across Bangla headlines, excerpts, and article bodies.
- Compatibility with standard cPanel MySQL/MariaDB and local XAMPP MySQL.

## Decision
1. Use **MySQL/MariaDB (InnoDB)** with **`utf8mb4`** charset and **`utf8mb4_unicode_ci`** collation on every table. Store all timestamps in UTC in the database and format them in `Asia/Dhaka` (`+06:00`) at presentation time.
2. Adopt **canonical numeric-ID article URLs**:
   - Top-level category article: `/{category}/{id}` (e.g., `/national/352770`)
   - Subcategory article: `/{category}/{subcategory}/{id}` (e.g., `/sports/tennis/352536`)
   - Category listing: `/{category}` and `/{category}/{subcategory}`
   - Topic/tag listing: `/topic/{slug}`
   - `id` is the auto-incrementing primary key on `articles`. The `slug` column is retained for internal readability/SEO metadata only, never required for routing.
3. Track article popularity in a dedicated **`article_views_daily`** table keyed by `UNIQUE(article_id, view_date)` using atomic upserts (`INSERT ... ON DUPLICATE KEY UPDATE views = views + 1`), alongside a denormalized lifetime `articles.view_count` column synced periodically or on lightweight non-blocking updates.
4. Add a `FULLTEXT` index on `articles(title, excerpt, body_html)` for search, with a `LIKE` fallback when search queries are shorter than `innodb_ft_min_token_size`.

## Alternatives Considered

### Bangla-Slug-Only Article URLs (`/national/প্রধানমন্ত্রীর-বক্তব্য`)
- **Pros:** Contains Bangla keywords in the raw URL path.
- **Cons:** Percent-encodes into long unreadable strings when copied/shared on Facebook, WhatsApp, and X; breaks inbound links if an editor corrects a typo in the headline after publishing unless a redirect history table is maintained.
- **Rejected:** Numeric IDs guarantee permanent short URLs and match `dhakamail.com`.

### Updating `articles.view_count` Directly on Every SSR Page Hit
- **Pros:** Single table, simpler query.
- **Cons:** Causes row-level write lock contention on viral articles; triggers Eloquent observers if done carelessly (busting caches on every read); cannot compute 24-hour or 7-day trending ("জনপ্রিয়") windows accurately.
- **Rejected:** Dedicated `article_views_daily` table solves time-window ranking and isolates hot writes.

### External Search Engine (Elasticsearch / Meilisearch)
- **Pros:** Superior Bangla tokenization, fuzzy matching, and instant facets.
- **Cons:** Requires separate daemon services unavailable on standard shared hosting.
- **Rejected:** MySQL `FULLTEXT` + indexed `LIKE` fallback covers shared hosting requirements cleanly. Can be revisited via an ADR if traffic moves to a VPS.

## Consequences
- **Positive:** Headline edits never break shared links or Google News indexed URLs.
- **Positive:** Rolling 24h/7d "জনপ্রিয়" queries hit a compact indexed table (`article_views_daily`) and are cached in Laravel.
- **Positive:** View tracking runs via a rate-limited `POST /api/v1/articles/{id}/view` endpoint fired after 3 seconds of reader dwell, filtering out simple bots and keeping SSR GET requests read-only and cacheable.
- **Trade-off:** Static routes (`/latest-news`, `/namaz-time`, `/country-map`, `/calendar`, `/archive`, `/converter`, `/search`, `/admin`, etc.) **must** be registered before the wildcard `/{category}` route in `routes/web.php`.
- **Trade-off:** On MySQL with default `innodb_ft_min_token_size = 3`, very short Bangla/English words require the `LIKE` fallback implemented in `ArticleService`.
