# Bangla News Portal (Dhaka Mail–Inspired)

A modern, SEO-first Bangla news portal and editorial CMS inspired by `dhakamail.com`, designed specifically to run smoothly on **cPanel / LiteSpeed shared hosting** (zero Node.js runtime in production) and **Windows XAMPP** locally.

## Technology Stack

- **Backend & SSR:** Laravel (PHP 8.2+) with Blade Server-Side Rendering
- **Frontend Styling:** Tailwind CSS (light & dark mode, self-hosted `SolaimanLipi` font)
- **Interactivity:** Vue 3 SFCs mounted as lazy-loaded islands (bundled by Vite)
- **Database:** MySQL / MariaDB (`utf8mb4_unicode_ci`)
- **Images & OG Banners:** `intervention/image` (PHP GD) with static file caching in `public/cache/img/`
- **Caching & CDN:** Laravel `file` / `database` cache (optional `redis`) + Cloudflare free tier

## Documentation

Start with **[AGENTS.md](AGENTS.md)** if you are an AI coding agent or new contributor.

- [System Architecture](docs/ARCHITECTURE.md) — high-level diagram, request lifecycles, directory blueprint, caching matrix, security baseline, cPanel deployment topology
- [Database Schema](docs/DATABASE_SCHEMA.md) — ER diagram, all 13 tables, indexes, seeders
- [Backend Specification](docs/BACKEND_SPEC.md) — routes, JSON API v1 contracts, services, RBAC matrix, observers, scheduler
- [Frontend Specification](docs/FRONTEND_SPEC.md) — design tokens, typography, Blade SSR pages, Vue 3 islands, admin UI, Core Web Vitals
- [Implementation Roadmap](docs/ROADMAP.md) — 8-phase execution checklist (`Phase 0` → `Phase 7`)
- Architecture Decision Records:
  - [ADR-001: Laravel Blade SSR with Vue 3 Interactive Islands](docs/decisions/0001-laravel-blade-ssr-with-vue-islands.md)
  - [ADR-002: MySQL Schema, Canonical URLs & Daily View Tracking](docs/decisions/0002-mysql-schema-and-url-routing.md)
  - [ADR-003: Internal PHP GD Image Resizing & OG Banner Service](docs/decisions/0003-php-gd-image-and-og-banner-service.md)
  - [ADR-004: Multi-Layer Caching & Shared Hosting Deployment](docs/decisions/0004-caching-and-shared-hosting-deployment.md)

## Current Status

**Phase:** Phase 1 Complete (Laravel 12.78.0, Vue 3, Tailwind CSS v4, Vite, `intervention/image` v3, `htmlpurifier`, MariaDB `newspaper_db` with all 13 domain tables + `ft_articles_search` FULLTEXT index, 12 Eloquent models, and 7 Bangla demo seeders verified).
Next step: execute **[Phase 2 in docs/ROADMAP.md](docs/ROADMAP.md#phase-2-backend-core-services-image-pipeline-seo--public-apis)** to build backend core services, PHP GD image/OG pipeline, SEO schema service, observers, and `/api/v1/*` endpoints.

## Quick Start (After Phase 0 Bootstrap)

```powershell
# 1. Start XAMPP MySQL, then create database `newspaper_db` (utf8mb4_unicode_ci)
# 2. Configure .env, then run:
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link

# 3. Local development (two terminals):
php artisan serve
npm run dev
```

## Common Commands

| Command | Purpose |
| :--- | :--- |
| `php artisan serve` | Start local Laravel dev server (`http://127.0.0.1:8000`) |
| `npm run dev` | Start Vite dev server for Vue 3 & Tailwind HMR |
| `npm run build` | Compile production static assets to `public/build/` |
| `php artisan test` | Run automated PHPUnit/Pest test suite |
| `php artisan migrate:fresh --seed` | Rebuild DB schema and load Bangla demo data |
| `php artisan schedule:run` | Execute scheduled tasks (auto-publish, maintenance) |
| `php artisan config:cache; php artisan route:cache; php artisan view:cache` | Warm Laravel caches for production |

## Shared Hosting Deployment Summary

1. Build assets locally (`npm run build`).
2. Keep the Laravel core outside `public_html` (e.g., `/home/{user}/newspaper_app/`) and expose only `public/` inside `public_html/`.
3. Add one cPanel cron job running every minute: `php artisan schedule:run`.
4. Put the domain behind Cloudflare free CDN for TLS, Brotli, and static asset caching.

Full details are documented in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md#7-shared-hosting--xampp-deployment-topology).
