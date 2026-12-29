# ADR-003: Internal PHP GD Image Resizing and OG Banner Service

## Status
Accepted

## Date
2026-12-29

## Context
`dhakamail.com` relies on a dedicated image microservice (`imgrz.dhakamail.com`) to:
1. Serve resized, compressed thumbnails tailored to each card size (`w=640&h=360&q=75`, etc.).
2. Generate 1200×625 OpenGraph (`og:image`) share cards with a branded bottom banner/logo overlay for Facebook, WhatsApp, and X.

On cPanel shared hosting, we cannot run a separate Node.js or Go image-processing microservice, and the `imagick` PHP extension is frequently missing or disabled. Our verified local XAMPP environment (`PHP 8.2.12`) has the **`gd`** extension enabled (`gd`, `exif`, `fileinfo`), which is also universally enabled on cPanel shared hosting.

## Decision
Implement an internal image pipeline using **`intervention/image` (v3) with the GD driver** exposed through two routes:
- `GET /img/resize/{preset}/{path}` — resizes/crops source images from `storage/app/public/` into **strictly whitelisted presets** (`thumb_sm`, `card_md`, `lead_lg`, `hero_xl`), converting to WebP (with JPEG fallback if needed).
- `GET /img/og-banner/{article}` — composites the article's featured image onto a `1200×625` canvas with the configured site brand footer banner and saves the output as JPEG for maximum social crawler compatibility.

Generated derivatives are written directly to **`public/cache/img/`** mirroring the request path so Apache/LiteSpeed serves all repeat requests as plain static files without booting Laravel/PHP.

### Whitelisted Presets
| Preset | Dimensions | Fit Mode | Format | Quality |
| :--- | :--- | :--- | :--- | :--- |
| `thumb_sm` | `160×90` | Cover/crop (center) | WebP | 75 |
| `card_md` | `400×225` | Cover/crop (center) | WebP | 78 |
| `lead_lg` | `640×360` | Cover/crop (center) | WebP | 80 |
| `hero_xl` | `960×540` | Cover/crop (center) | WebP | 82 |
| `og_banner` | `1200×625` | Cover + bottom brand strip | JPEG | 85 |

## Alternatives Considered

### Separate Node.js / Sharp or Go Image Microservice
- **Pros:** Very fast native image manipulation; isolated memory usage.
- **Cons:** Requires extra hosting infrastructure and ops beyond shared hosting.
- **Rejected:** Violates the single shared-hosting goal.

### Arbitrary Query-Parameter Resizing (`/img/resize?w=X&h=Y&img=...`)
- **Pros:** Flexible ad-hoc dimensions.
- **Cons:** Trivial Denial-of-Service (DoS) and disk-exhaustion vector—attackers can request thousands of unique `w`/`h` combinations to spike CPU and fill hosting disk quota.
- **Rejected:** Strict preset allowlist eliminates unbounded derivative generation.

### Imagick-Only Driver
- **Pros:** Slightly richer color profile and font shaping support.
- **Cons:** Not installed in the local XAMPP PHP 8.2.12 environment and frequently unavailable on budget cPanel hosts.
- **Rejected:** GD is universally available and sufficient for cropping, resizing, WebP/JPEG encoding, and PNG banner compositing.

## Consequences
- **Positive:** Near-CDN static delivery speed on repeat hits once Apache/LiteSpeed serves files from `public/cache/img/`.
- **Positive:** Branded social share cards automatically match `dhakamail.com`'s OG banner aesthetic using a pre-rendered PNG brand strip (avoiding fragile GD Bangla text shaping dependencies).
- **Positive:** Protected against path traversal (`..` rejected, resolved realpath checked against `storage/app/public/media/`) and resize-flood attacks (only 4 resize presets allowed).
- **Trade-off:** First hit on an uncached image executes PHP GD inside Laravel's request lifecycle. Pre-generating `thumb_sm`, `card_md`, and `lead_lg` on upload (or via a lightweight post-upload call) keeps public reader hits fast.
- **Trade-off:** When an article's featured image is replaced or media is deleted, `ImageOptimizationService::purgeForPath($path)` must delete matching cached files under `public/cache/img/`.
