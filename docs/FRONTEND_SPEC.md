# Frontend Specification

This document defines the visual design system, Blade SSR templates, Vue 3 interactive islands, admin UI components, accessibility requirements, and Core Web Vitals targets.

For why we chose Blade SSR + Vue 3 islands over Next.js/Nuxt/SPA, see [ADR-001](decisions/0001-laravel-blade-ssr-with-vue-islands.md).

---

## 1. Visual Design System (Dhaka Mail–Inspired Editorial System)

### 1.1 Color Palette & CSS Custom Properties (`resources/css/app.css`)
Expose semantic CSS variables mapped into Tailwind CSS so light and dark modes stay consistent everywhere.

| Token | Light Mode | Dark Mode | Usage |
| :--- | :--- | :--- | :--- |
| `--bg-surface` | `#FFFFFF` | `#12151B` | Primary page background |
| `--bg-card` | `#FFFFFF` | `#1B2028` | Elevated card & modal surfaces |
| `--bg-muted` | `#F4F5F7` | `#232834` | Footer, topic pills, subtle blocks |
| `--special-cream` | `#FFF8EC` | `#242018` | Right-column special highlight box (`বিশেষ আয়োজন`) |
| `--nav-charcoal` | `#23272F` | `#0F1116` | Primary navigation bar, active `সর্বশেষ` tab |
| `--brand-crimson` | `#D31C23` | `#E12D35` | Brand accent, underlines, `শিরোনাম` badge, `জনপ্রিয়` tab, #1 rank |
| `--brand-crimson-hover` | `#B1161C` | `#C82028` | Hover states on primary buttons |
| `--text-primary` | `#111827` | `#F3F4F6` | Headlines and body copy |
| `--text-secondary` | `#4B5563` | `#9CA3AF` | Excerpts, timestamps, captions |
| `--border-subtle` | `#E5E7EB` | `#2A303C` | Dividers, card hairlines, inputs |

### 1.2 Typography
- **Primary Bangla Font:** Self-hosted **`SolaimanLipi`** at `public/fonts/solaimanlipi.woff2`.
  - Preload in `<head>`:
    ```html
    <link rel="preload" href="{{ asset('fonts/solaimanlipi.woff2') }}" as="font" type="font/woff2" crossorigin>
    ```
  - Font stack: `'SolaimanLipi', 'Noto Serif Bengali', Arial, sans-serif`.
  - `@font-face` uses `font-display: swap`.
- **Headline Scale:** Lead hero `26px–32px` (`leading-[1.32]`), section cards `16px–20px` (`leading-[1.4]`), article detail `<h1>` `28px–36px` (`leading-[1.3]`).
- **Article Body Scaling:** Uses CSS variable `--article-font-size` (`16px`–`24px`, default `19px`, line-height `1.75`) adjusted by the `অ+` / `অ-` buttons in `ArticleToolbar.vue`.

### 1.3 Zero-FOUC Dark Mode Toggle
Place this tiny inline script inside `<head>` **before** stylesheets finish painting:
```html
<script>
  (function () {
    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (saved === 'dark' || (!saved && prefersDark)) {
      document.documentElement.classList.add('dark');
    }
  })();
</script>
```
Configure Tailwind for class-based dark mode (`darkMode: 'class'`).

---

## 2. Blade SSR vs. Vue 3 Interactive Islands Boundary

| Responsibility | Owner | Rationale |
| :--- | :--- | :--- |
| `<head>` SEO, OpenGraph, JSON-LD | **Blade SSR** | Social crawlers & Googlebot do not reliably execute JS |
| Header chrome, brand logo, nav bar, dropdowns | **Blade SSR** (progressive hover/focus) | Zero CLS, instant crawlable links |
| Homepage hero, category grids, cards, multimedia, footer | **Blade SSR** | Instant First Contentful Paint & Google News indexing |
| Article headline, byline, image, caption, body HTML, tags, related list | **Blade SSR** | 100% HTML-first SEO |
| Dark/light theme toggle | **Vue Island** (`ThemeToggle`) | Persists `localStorage.theme` and syncs UI icon |
| Mobile slide-out menu drawer | **Vue Island** (`NavDrawer`) | Focus trap, ESC close, accordion submenus |
| Live search suggestions & voice search | **Vue Island** (`SearchWidget`) | Debounced fetch + Web Speech API (`bn-BD`) |
| Fixed bottom breaking ticker | **Vue Island** (`BreakingTicker`) | Pause-on-hover marquee + 60s background refresh |
| `সর্বশেষ / জনপ্রিয়` tabbed widget | **Vue Island** (`LatestPopularWidget`) | Instant tab switching + lazy fetch (hydrated with SSR props!) |
| Prayer time live countdown & district picker | **Vue Island** (`PrayerTimeWidget`) | Real-time ticking countdown |
| Article `অ+`/`অ-`, print, share, copy link, view ping | **Vue Island** (`ArticleToolbar`) | Interactive reader state + 3s dwell tracking |
| Interactive Bangladesh 64-district map | **Vue Island** (`BangladeshMap`) | SVG region click/hover + dynamic news list |
| Bijoy ANSI ↔ Unicode Bangla converter | **Vue Island** (`BanglaConverter`) | Pure client-side text transformation |
| Scroll back-to-top button | **Vue Island** (`BackToTop`) | Smooth scroll visibility threshold |
| Admin editor, media picker, drag-drop leads | **Vue 3 Admin App** (`resources/js/admin.js`) | Rich CMS interactivity behind auth |

### 2.1 Island Hydration Contract (`resources/js/app.js`)
Blade emits a semantic container with JSON-encoded SSR props:
```blade
<div
  data-island="LatestPopularWidget"
  data-props='@json(["latest" => $latest, "popular" => $popular])'
>
  {{-- Optional lightweight SSR fallback markup --}}
</div>
```
`resources/js/app.js` scans `document.querySelectorAll('[data-island]')`, dynamically imports the matching Vue 3 SFC from a registry map (code-split by Vite), parses `data-props`, and mounts it with `createApp(Component, props).mount(el)`.

---

## 3. Blade Layouts, Components & Pages (`resources/views/`)

### 3.1 Master Layout (`layouts/app.blade.php`)
- **Desktop Header (`lg:h-[136px]`):**
  - Left: `মেনু` button (opens `NavDrawer`), pill search box with voice-search icon (`SearchWidget`), Bangla date line (`মঙ্গলবার, ২৯ ডিসেম্বর, ২০২৬, ঢাকা`).
  - Center: Brand wordmark/logo (crimson + dark charcoal, subtle architectural emblem background optional).
  - Right: Social icons (YouTube, Facebook, X, LinkedIn), `ThemeToggle`, `ক্যালেন্ডার` link (`/calendar`).
- **Compact Sticky Mobile Header (`< lg`):** Left `মেনু`, centered logo, right search trigger (`sticky top-0 z-[2001]`).
- **Primary Navigation Bar (`<nav>`):** Dark charcoal (`--nav-charcoal`) horizontal bar with Home icon + top nav categories (`show_in_nav=1`) + dropdown menus (`সারাদেশ`, `স্পোর্টস`, `অন্যান্য` containing utility links `/calendar`, `/archive`, `/converter`).
- **Trending Topics Bar:** RSS icon + `আলোচিত · খবর` badge + rounded pill links (`/topic/{slug}`).
- **Main Container:** `max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6`.
- **Footer (`bg-muted`):** 3-column desktop grid:
  1. Brand logo, Acting/Executive Editor credits, social icons.
  2. Office address, phone, email (`যোগাযোগ`).
  3. Useful links (`Privacy Policy`, `About Us`, `Contact Us`, `Team`, `Career`).
- **Fixed Overlays:** `BreakingTicker` (bottom viewport bar with crimson `শিরোনাম` label) + `BackToTop` button.

### 3.2 Homepage Blueprint (`pages/home.blade.php`)
Follows Dhaka Mail's visual rhythm from top to bottom:
1. Top leaderboard ad slot (`<x-ad-slot key="header_leaderboard" />`).
2. Trending topics pill bar (`আলোচিত খবর`).
3. **3-Column Lead/Hero Section (`grid lg:grid-cols-12 gap-5`):**
   - **Left (`lg:col-span-3`):** 5 compact horizontal story cards (`lead_position` 4–8).
   - **Center (`lg:col-span-6`):** 1 large featured overlay hero card (`lead_position` 1, `fetchpriority="high"`) with dark bottom gradient and white headline, plus 2 medium vertical cards underneath (`lead_position` 2–3).
   - **Right (`lg:col-span-3`):** Cream-highlighted (`--special-cream`) scrollable special box (`বিশেষ আয়োজন`) + 2 compact horizontal cards below.
4. **Category Blocks** rendered dynamically by `home_order` using Blade partial matching `home_layout`:
   - `asymmetric_grid` (e.g., `জাতীয়`): 1 large featured card with excerpt on left + 2×2 grid on right + optional 2-col compact row below.
   - `four_col_row` (e.g., `রাজনীতি`, `বিনোদন`, `স্পোর্টস`): 4-column card strip.
   - `two_col_sidebar` (e.g., `সারাদেশ`): 2-column story grid alongside `LatestPopularWidget` (`সর্বশেষ` / `জনপ্রিয়` tabs with `১`–`৫` circles, #1 in crimson).
   - `list_compact`: Compact multi-column text+thumb list.
5. **Multimedia + Prayer Times Band:** `মেইল মাল্টিমিডিয়া` (YouTube thumbnail cards with play overlay) alongside `PrayerTimeWidget` (`নামাজের সময়সূচি` with Hijri date, live countdown, and 5 prayer windows).
6. Mid-page ad slots (`<x-ad-slot key="home_mid_1" />`, `<x-ad-slot key="home_mid_2" />`) inserted between major sections.

### 3.3 Article Detail Page (`pages/article.blade.php`)
- **2-Column Layout (`lg:grid-cols-12 gap-8`):**
  - **Main (`lg:col-span-8`):**
    - Optional kicker/eyebrow + `<h1>` headline (`story-title`).
    - Byline (`reporter_name` linked to `/author/{slug}` if staff linked) + Bangla published timestamp (`প্রকাশিত: ...`).
    - `ArticleToolbar` island (`শেয়ার করুন:` Facebook, WhatsApp, Messenger, Telegram, LinkedIn, Copy Link; `অ+` / `অ-`; Print button).
    - 16:9 `<figure>` (`lead_lg` image preset) + `<figcaption>`.
    - `<article>` body (`body_html`) styled with `--article-font-size`, paragraph spacing, crisp inline links, blockquote borders, and inline ad slot (`<x-ad-slot key="article_inline_1" />`).
    - Reporter initials (e.g., `বিইউ/এসআই`).
    - Follow box (`আপডেট পেতে ফলো করুন` — Google News, WhatsApp, Messenger channel links from `site_settings`).
    - Clickable topic tag pills (`/topic/{slug}`).
  - **Sidebar (`lg:col-span-4`):**
    - `300×250` ad slot (`<x-ad-slot key="article_sidebar_300x250" />`).
    - Scrollable `"এই ক্যাটাগরির আরও খবর"` list (15 compact cards).
    - `LatestPopularWidget` (`সর্বশেষ / জনপ্রিয়`) + `"সব খবর"` link (`/latest-news`).

### 3.4 Secondary & Utility Pages
- `pages/category.blade.php`: Category lead card + 3-column grid + pagination.
- `pages/topic.blade.php`, `pages/latest.blade.php`, `pages/search.blade.php`: Uniform story grid + pagination + search box.
- `pages/archive.blade.php`: Date picker + category dropdown + matching news grid.
- `pages/author.blade.php`: Author avatar, name, designation, bio, and paginated articles.
- `pages/country-map.blade.php`: Hosts `BangladeshMap` island alongside live district news feed.
- `pages/namaz-time.blade.php`: Hosts expanded `PrayerTimeWidget` with 64-district selector & 7-day table.
- `pages/calendar.blade.php`: Gregorian + Bongabdo + Hijri month calendar grid.
- `pages/converter.blade.php`: Hosts `BanglaConverter` island (Unicode ↔ Bijoy ANSI).
- `pages/static-page.blade.php`: Clean readable article layout for footer pages.

---

## 4. Vue 3 Islands Registry (`resources/js/islands/`)

| Component | `data-props` Schema | API Endpoints | Key Behaviors |
| :--- | :--- | :--- | :--- |
| `ThemeToggle.vue` | `{}` | None | Toggles `html.dark`, persists `localStorage.theme`, updates `aria-label`. |
| `NavDrawer.vue` | `{ categories: Array, pages: Array, social: Object }` | None | Slide-out drawer mirroring all nav categories, expandable submenus, theme toggle, info links; closes on backdrop click / `Escape`. |
| `SearchWidget.vue` | `{ placeholder?: string, initialQuery?: string }` | `GET /api/v1/search/suggest?q=` | Debounced (300ms) suggestion dropdown; Web Speech API (`bn-BD`) microphone button hidden automatically if browser lacks support; Enter submits to `/search?q=`. |
| `BreakingTicker.vue` | `{ items: Array }` | `GET /api/v1/news/breaking` (every 60s) | Fixed bottom crimson `শিরোনাম` bar; smooth CSS marquee pausing on hover/focus; respects `prefers-reduced-motion`. |
| `LatestPopularWidget.vue` | `{ latest: Array, popular: Array }` | `GET /api/v1/news/popular?window=24h` (optional refresh) | Zero-spinner initial render from SSR props; `সর্বশেষ` (charcoal active) / `জনপ্রিয়` (crimson active) tabs; Bangla rank badges `১`–`৫` (#1 crimson circle). |
| `PrayerTimeWidget.vue` | `{ initial: Object, districts?: Array, compact?: boolean }` | `GET /api/v1/prayer-times?district=` | Live `HH:MM:SS` countdown to next prayer in Bangla digits; optional district selector on `/namaz-time`. |
| `ArticleToolbar.vue` | `{ articleId: number, title: string, url: string }` | `POST /api/v1/articles/{id}/view` | `অ+`/`অ-` scales `--article-font-size` (`16–24px`, saved in `localStorage`); `window.print()`; share links + copy-to-clipboard toast; fires view ping once after 3s dwell. |
| `BangladeshMap.vue` | `{ divisions: Array, districts: Array, initialSlug?: string }` | `GET /api/v1/districts/{slug}/news` | Interactive SVG map of Bangladesh; hover highlights district tooltip; click loads district news cards + pagination. |
| `BanglaConverter.vue` | `{}` | None | Two-pane Bijoy ANSI ↔ Unicode text converter with Copy and Clear buttons. |
| `BackToTop.vue` | `{}` | None | Appears after scrolling `> 400px`; smooth scroll to top. |

---

## 5. Admin Panel UI Blueprint (`resources/views/admin/` + `resources/js/admin/`)

Clean sidebar dashboard layout (`layouts/admin.blade.php`) built with Tailwind + Vue 3 SFCs:

- **Dashboard:** Today's published count, draft/scheduled queue, 24h views, quick "New Article" CTA, top 5 trending stories.
- **`ArticleEditor.vue`:** Structured form (headline, kicker, excerpt, category/subcategory, district, reporter, status, schedule datetime picker, flags `is_lead` + `lead_position` / `is_breaking` / `is_special`, rich-text editor with toolbar + inline "আরও পড়ুন" article link inserter, live Google/Facebook OG card preview).
- **`MediaLibraryModal.vue`:** Upload drag-and-drop (image preview, caption/alt input), paginated library search, click-to-select returning `media.id` and preview URL.
- **`LeadOrderManager.vue`:** Drag-and-drop slots `1` through `8` matching the homepage 3-column hero layout visually.
- **`TagSelector.vue`:** Async autocomplete multi-select creating new tags inline when permitted.

---

## 6. Accessibility & Core Web Vitals Checklist

- **LCP (`< 2.5s`):** Center hero image uses `fetchpriority="high"` and `loading="eager"`; all below-the-fold images use `loading="lazy" decoding="async"`.
- **CLS (`< 0.1`):** Every `<img>` declares explicit `width`, `height`, or Tailwind `aspect-[16/9]`. Ad slots reserve minimum height where possible. `LatestPopularWidget` hydrates from SSR props (no loading flash).
- **INP (`< 200ms`):** Vue islands are lazy-imported per page so unused islands (e.g., `BangladeshMap`, `BanglaConverter`) are never downloaded on the homepage or article page.
- **Keyboard & A11y:** Skip-to-content link, semantic `<header>`, `<nav>`, `<main>`, `<article>`, `<footer>`, visible focus rings, `aria-expanded` on dropdowns/drawer, `WCAG AA` contrast in both light and dark modes, `prefers-reduced-motion: reduce` stops breaking ticker marquee.
- **Print Stylesheet:** `@media print` hides header, nav, ads, sidebar, ticker, and share toolbar, printing clean headline + image + caption + body + source URL.
