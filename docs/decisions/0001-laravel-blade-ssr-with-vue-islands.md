# ADR-001: Laravel Blade SSR with Vue 3 Interactive Islands

## Status
Accepted

## Date
2026-12-29

## Context
We are building a modern Bangla news portal inspired by `dhakamail.com` (multi-column editorial homepage, category blocks, dark/light mode, breaking news ticker, live search with voice input, prayer times countdown, interactive Bangladesh district map, article font scaling, OpenGraph social share cards, and a full editorial CMS).

Key constraints and requirements:
- **Production target:** Standard cPanel / LiteSpeed **shared hosting** (PHP 8.2+ and MySQL/MariaDB). Persistent Node.js server processes are unavailable or unstable under shared hosting RAM and Entry Process limits.
- **Local development:** Windows XAMPP (`PHP 8.2.12`, `Composer 2.9.5`, `Node v24.14.0`, `npm 11.9.0`, `MySQL`).
- **SEO & social sharing:** Full HTML must be rendered server-side for Google News indexing, `NewsArticle` JSON-LD structured data, and reliable Facebook/WhatsApp/Messenger OpenGraph previews.
- **Frontend preference:** The owner prefers **Vue 3** over React for interactive UI components and admin workflows.

## Decision
Use **Laravel (PHP 8.2+) with Blade Server-Side Rendering (SSR)** for all public HTML pages, **Tailwind CSS** for styling, and **Vue 3 Single-File Components (SFCs) mounted as interactive islands** bundled by Vite into static assets under `public/build/`.

- Zero Node.js runtime is required on the production server; assets are compiled locally or in CI via `npm run build` and uploaded as static `.js`/`.css` files.
- Crawlable content, layout chrome, headlines, article bodies, OpenGraph `<meta>` tags, and JSON-LD schemas are rendered directly by Blade.
- Stateful UI widgets (`ThemeToggle`, `NavDrawer`, `SearchWidget`, `BreakingTicker`, `LatestPopularWidget`, `PrayerTimeWidget`, `ArticleToolbar`, `BangladeshMap`, `BanglaConverter`, `BackToTop`) and rich editorial admin tools (`ArticleEditor`, `MediaLibraryModal`, `LeadOrderManager`, `TagSelector`) are implemented in Vue 3.

## Alternatives Considered

### Next.js (App Router / RSC)
- **Pros:** Matches `dhakamail.com`'s exact frontend stack; excellent SSR, streaming, and built-in image optimization.
- **Cons:** Requires a persistent Node.js server process (`next start`) in production. Shared hosting routinely kills or throttles Node processes due to RAM/Entry Process limits, and deployment is fragile without a VPS.
- **Rejected:** Incompatible with the shared hosting constraint.

### Nuxt 3 SSR
- **Pros:** Uses Vue 3 with full SSR parity to Next.js.
- **Cons:** Identical shared hosting constraint—requires a long-running Nitro/Node.js server process (unless split across external platforms like Cloudflare Pages + separate API subdomain, which adds deployment and CORS complexity).
- **Rejected:** Owner prefers running everything cleanly on a single shared hosting account.

### Full Vue 3 SPA + Laravel Blade SEO Wrapper
- **Pros:** Entire frontend authored as a Vue 3 SPA with Vite; static bundle requires no Node.js in production.
- **Cons:** Weakens Google News HTML-first indexing (article text is absent from the initial HTML response); duplicates routing and meta-tag logic between Laravel and Vue Router; slows First Contentful Paint on low-end mobile devices common among Bangla news readers.
- **Rejected:** Blade SSR delivers stronger SEO, faster initial paint, and simpler architecture.

### WordPress + Custom Theme
- **Pros:** Built-in PHP CMS with shared hosting support.
- **Cons:** Plugin bloat, weak multi-role Bangla newsroom workflows (lead positions 1–8, scheduled publishing, custom district mapping, dynamic OG banner compositing), and harder long-term maintenance for AI coding agents.
- **Rejected:** Custom Laravel CMS provides cleaner data modeling, predictable security, and tailored editorial tooling.

## Consequences
- **Positive:** 100% SSR HTML, OpenGraph metadata, and JSON-LD schemas out of the box without running Node.js in production.
- **Positive:** Fast initial paint and clean separation between SEO-critical markup (Blade) and interactive state (Vue 3 islands).
- **Positive:** Familiar XAMPP workflow locally and drop-in deployment to any PHP 8.2+ cPanel host.
- **Trade-off:** Developers and agents must respect the boundary between Blade templates and Vue islands (see [FRONTEND_SPEC.md](../FRONTEND_SPEC.md)) instead of building client-side page routers.
- **Trade-off:** Static assets (`public/build/`) must be rebuilt (`npm run build`) before deploying frontend changes to shared hosting.
