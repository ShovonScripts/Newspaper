# ADR-004: Multi-Layer Caching and cPanel Shared Hosting Deployment

## Status
Accepted

## Date
2026-12-29

## Context
Bangla news portals experience sharp traffic spikes during breaking news events. Standard shared hosting plans enforce tight limits on PHP workers, CPU seconds, Entry Processes, and RAM, and rarely include Redis or Memcached by default.

## Decision
1. **Multi-layer caching without mandatory Redis:**
   - **Edge layer:** Put the production domain behind **Cloudflare (free tier)** for DNS, TLS, DDoS protection, Brotli compression, and long-TTL caching of static assets (`/build/*`, `/fonts/*`, `/cache/img/*`).
   - **Static file layer:** Compiled Vite bundles (`public/build/`), self-hosted fonts (`public/fonts/`), and generated image derivatives (`public/cache/img/`) are served directly by Apache/LiteSpeed without invoking PHP.
   - **Application layer:** Laravel Cache using **`CACHE_STORE=database`** or **`file`** (configurable via `.env`; `redis` supported as an optional drop-in if ever upgraded to a VPS). All cache keys follow a strict versioned naming scheme (e.g., `home:payload:v1`, `article:{id}:v1`) and are invalidated immediately by `ArticleObserver` and admin actions—never relying on `Cache::tags()`, which fails on `file` and `database` drivers.
2. **cPanel shared hosting deployment layout:**
   - Place Laravel application core **outside** `public_html` (e.g., `/home/{user}/newspaper_app/`).
   - Expose only the contents of `public/` inside `/home/{user}/public_html/` (or configure the subdomain/domain document root to `/home/{user}/newspaper_app/public` when cPanel allows).
   - Compile frontend assets locally (or in CI) via `npm run build` and deploy `public/build/` with the release; never require Node.js on the server.
   - Configure **one** cPanel cron job running every minute:
     `* * * * * cd /home/{user}/newspaper_app && php artisan schedule:run >> /dev/null 2>&1`

## Alternatives Considered

### Requiring Redis / Memcached
- **Pros:** In-memory sub-millisecond reads and native cache tagging (`Cache::tags()`).
- **Cons:** Unavailable on most budget cPanel shared hosting accounts.
- **Rejected:** Explicit versioned cache keys work reliably on `file`, `database`, and `redis` alike.

### Full-Page Static HTML Caching (Writing `.html` files for every route)
- **Pros:** Zero PHP execution for cached pages.
- **Cons:** Complex invalidation for rotating breaking news tickers, ad rotation schedules, and authenticated admin previews; stale CSRF tokens if forms appear on pages.
- **Rejected:** Short-to-medium TTL Laravel data caching + Cloudflare edge caching balances freshness, simplicity, and speed.

### Running `npm run build` via SSH on Shared Hosting
- **Pros:** Single `git pull` deploy.
- **Cons:** Shared hosting frequently lacks Node.js or kills Vite/Rollup builds with out-of-memory (OOM) errors.
- **Rejected:** Build locally or in CI and upload `public/build/`.

## Consequences
- **Positive:** Runs cleanly on budget PHP 8.2+ cPanel hosting while staying ready for future VPS/Redis upgrades via `.env` only.
- **Positive:** Zero reliance on `Cache::tags()` prevents runtime crashes when using `file` or `database` cache drivers.
- **Positive:** Keeping Laravel core outside `public_html` prevents accidental web exposure of `.env`, `storage/`, or `vendor/`.
- **Trade-off:** Cache invalidation rules must be maintained explicitly in `ArticleObserver`, `CategoryObserver`, and admin controllers (documented in [ARCHITECTURE.md](../ARCHITECTURE.md#5-caching--invalidation-matrix)).
- **Trade-off:** Because `public/cache/img/` lives inside `public/`, deployments must never wipe `public/cache/img/` or `storage/app/public/media/`.
