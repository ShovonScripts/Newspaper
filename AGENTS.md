# AGENTS.md — Operating Guide for Coding Agents

Read this file first before writing code in this repository. It defines the project architecture, non-negotiable rules, documentation index, and workflow protocol.

---

## 1. Project Summary

A **Dhaka Mail–inspired modern Bangla news portal** engineered to run identically on **Windows XAMPP** (local dev) and **cPanel / LiteSpeed shared hosting** (production, **zero Node.js runtime**).

- **Stack:** Laravel (PHP 8.2+) **Blade SSR** + **Tailwind CSS** + **Vue 3 Interactive Islands** (bundled via Vite) + **MySQL/MariaDB** (`utf8mb4_unicode_ci`).
- **Image Pipeline:** Internal `intervention/image` (GD driver) with whitelisted presets and branded `1200×625` OG banners cached statically in `public/cache/img/`.
- **Caching:** Laravel `file` / `database` cache (optional `redis`) + Cloudflare free CDN.
- **Verified Local Environment:** PHP `8.2.12` (`gd`, `intl`, `mbstring`, `pdo_mysql`, `exif`, `fileinfo`, `curl`, `zip`), Composer `2.9.5`, Node `v24.14.0`, npm `11.9.0`, MySQL at `C:\xampp\mysql\bin\mysql.exe`.

---

## 2. Documentation Index (Read Before Touching X)

| Before working on... | Read |
| :--- | :--- |
| Overall layout, directories, caching, security, cPanel deployment | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |
| Migrations, Eloquent models, relationships, indexes, seeders | [docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md) |
| Routes, `/api/v1/*` JSON contracts, services, RBAC, observers, cron | [docs/BACKEND_SPEC.md](docs/BACKEND_SPEC.md) |
| Design tokens, Blade templates, Vue 3 islands, dark mode, admin UI | [docs/FRONTEND_SPEC.md](docs/FRONTEND_SPEC.md) |
| Next task to execute, phase status, verification steps | [docs/ROADMAP.md](docs/ROADMAP.md) |
| Why Blade+Vue islands (not Next.js/Nuxt/SPA) | [docs/decisions/0001-laravel-blade-ssr-with-vue-islands.md](docs/decisions/0001-laravel-blade-ssr-with-vue-islands.md) |
| Why numeric article IDs & `article_views_daily` | [docs/decisions/0002-mysql-schema-and-url-routing.md](docs/decisions/0002-mysql-schema-and-url-routing.md) |
| Why PHP GD image service & strict preset whitelist | [docs/decisions/0003-php-gd-image-and-og-banner-service.md](docs/decisions/0003-php-gd-image-and-og-banner-service.md) |
| Why no mandatory Redis & cPanel deployment layout | [docs/decisions/0004-caching-and-shared-hosting-deployment.md](docs/decisions/0004-caching-and-shared-hosting-deployment.md) |

---

## 3. Non-Negotiable Architectural Invariants

1. **No Node.js runtime in production.** Never introduce Next.js, Nuxt SSR, Inertia SSR daemon, or any persistent Node process. Vite runs only at build time (`npm run build`) to output static assets into `public/build/`.
2. **Keep public pages Blade SSR.** Do not rewrite the public site into a client-side Vue SPA. Use Vue 3 exclusively for registered interactive islands (`[data-island]`) and rich admin widgets.
3. **Never use `Cache::tags()`.** Production may use `file` or `database` cache drivers. Always use key builders in `App\Support\CacheKeys` and explicit `Cache::forget(...)` calls in observers.
4. **Static routes MUST precede wildcard `/{category}`** in `routes/web.php`. Always constrain `{id}` with `->whereNumber('id')`.
5. **No arbitrary image resize parameters.** Only accept whitelisted presets (`thumb_sm`, `card_md`, `lead_lg`, `hero_xl`, `og_banner`) and validate resolved paths against `storage_path('app/public/media')`.
6. **Sanitize all rich HTML.** Pass `articles.body_html` and `pages.body_html` through `App\Support\HtmlSanitizer` before saving. Restrict `script`-type `ad_slots` strictly to `super_admin`.
7. **Do not fire Eloquent observers on view hits.** Increment `article_views_daily` and `articles.view_count` via Query Builder/DB upsert so article caches are not busted on every reader hit.
8. **Use `utf8mb4_unicode_ci` everywhere and UTC in DB.** Format reader-facing Bangla numerals, dates, Bongabdo, Hijri, and relative times exclusively through `App\Support\BanglaHelper` (`Asia/Dhaka`).
9. **Protect existing docs on Phase 0 bootstrap.** When installing Laravel into this non-empty directory, scaffold into a temp folder and merge without overwriting `AGENTS.md`, `README.md`, or `docs/`.

---

## 4. Workflow Protocol for Future Agents

1. Check [docs/ROADMAP.md](docs/ROADMAP.md) and pick the next `[ ] Not Started` (or `[~] In Progress`) phase.
2. Read the spec docs referenced by that phase in the table above.
3. Implement strictly within the documented contracts. If you must change an architectural decision, add a new ADR in `docs/decisions/` (never delete or rewrite old ADRs) and update the relevant spec doc.
4. Update the phase status in [docs/ROADMAP.md](docs/ROADMAP.md) when complete.
5. Run required verification before finishing:
   - **Backend changes:** `php artisan test`
   - **Frontend changes:** `npm run build`
   - **UI/layout changes:** Visually inspect desktop and mobile viewports (light & dark mode)
   - **Production readiness:** `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` (then `php artisan optimize:clear` during local dev if needed).
6. **Shell note:** This workspace runs **Windows PowerShell 5.1** — chain commands with `;` rather than `&&`.
