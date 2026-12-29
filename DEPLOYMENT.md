# Shared Hosting (cPanel / LiteSpeed) Deployment Guide

This guide deploys the **Bangla Mail** portal to standard cPanel / LiteSpeed shared hosting with **zero Node.js runtime on the server**.

---

## 1. Server Requirements

- **PHP:** `8.2+` with extensions: `gd` (with WebP support), `intl`, `mbstring`, `pdo_mysql`, `exif`, `fileinfo`, `curl`, `zip`, `openssl`.
- **Database:** MySQL `8.0+` or MariaDB `10.4+` (`utf8mb4_unicode_ci` collation).
- **Cron:** 1 cPanel cron entry.
- **Node.js:** **Not required** on production server (build assets locally with `npm run build`).

---

## 2. Build the Release Package Locally

Run from `c:\xampp\htdocs\ProDo\Newspaper` in PowerShell:

```powershell
# Preview included/excluded files without writing a zip
powershell -ExecutionPolicy Bypass -File scripts/build-release.ps1 -DryRun

# Build production Vite assets and generate dist/bangla-mail-release.zip
powershell -ExecutionPolicy Bypass -File scripts/build-release.ps1
```

The archive excludes `node_modules/`, `.git/`, local `.env`, `storage/logs/*`, `storage/framework/{cache,sessions,views}/*`, `public/cache/img/*`, `storage/app/public/media/*`, and `tests/`.

---

## 3. Upload & Directory Layout on cPanel

### Option A — Subdomain / Addon Domain (Recommended)
If cPanel allows editing the domain's **Document Root**:
1. Extract `bangla-mail-release.zip` into `/home/{cpanel_user}/newspaper_app/`.
2. Point the domain Document Root directly to `/home/{cpanel_user}/newspaper_app/public`.

### Option B — Primary Domain (`public_html`)
Keep Laravel core **outside** `public_html` so `.env`, `vendor/`, and `storage/` are never web-accessible:
1. Extract `bangla-mail-release.zip` into `/home/{cpanel_user}/newspaper_app/`.
2. Copy the contents of `/home/{cpanel_user}/newspaper_app/public/` into `/home/{cpanel_user}/public_html/`.
3. Update `/home/{cpanel_user}/public_html/index.php` bootstrap paths:
   ```php
   if (file_exists($maintenance = __DIR__.'/../newspaper_app/storage/framework/maintenance.php')) {
       require $maintenance;
   }
   require __DIR__.'/../newspaper_app/vendor/autoload.php';
   $app = require_once __DIR__.'/../newspaper_app/bootstrap/app.php';
   ```
4. Update `/home/{cpanel_user}/newspaper_app/bootstrap/app.php` to bind `public_html`:
   ```php
   $app->usePublicPath(dirname(__DIR__).'/../public_html');
   ```

---

## 4. Production `.env` Template

Create `/home/{cpanel_user}/newspaper_app/.env`:

```dotenv
APP_NAME="বাংলা মেইল"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_TIMEZONE=UTC

APP_LOCALE=bn
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_cpanel_db_name
DB_USERNAME=your_cpanel_db_user
DB_PASSWORD=your_strong_password

CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=sync

LOG_CHANNEL=daily
LOG_LEVEL=error
```

---

## 5. First-Time Initialization (cPanel Terminal / SSH)

```bash
cd /home/{cpanel_user}/newspaper_app
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=DivisionDistrictSeeder --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=PageSeeder --force
php artisan db:seed --class=AdSlotSeeder --force
php artisan db:seed --class=SiteSettingSeeder --force
php artisan storage:link
```

> **Note:** `UserSeeder` is intentionally skipped when `APP_ENV=production`. Create your first `super_admin` interactively:

```bash
php artisan tinker
```
```php
App\Models\User::create([
    'name' => 'Site Admin',
    'name_bn' => 'প্রধান সম্পাদক',
    'slug' => 'site-admin',
    'email' => 'admin@yourdomain.com',
    'password' => Illuminate\Support\Facades\Hash::make('CHANGE_THIS_STRONG_PASSWORD'),
    'role' => 'super_admin',
    'designation_bn' => 'সম্পাদক',
    'is_active' => true,
    'email_verified_at' => now(),
]);
```

Warm Laravel production caches:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure writable permissions:
```bash
chmod -R 775 storage bootstrap/cache public/cache
```

---

## 6. Single cPanel Cron Job

In **cPanel → Cron Jobs**, add **one** entry running every minute:

```cron
* * * * * cd /home/{cpanel_user}/newspaper_app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

This automatically promotes `scheduled` articles when `published_at` arrives and clears affected news caches.

---

## 7. Cloudflare Free CDN Configuration

1. Route DNS through Cloudflare (orange cloud enabled).
2. **SSL/TLS:** Set mode to **Full (strict)**.
3. **Speed → Optimization:** Enable **Brotli**.
4. **Caching → Cache Rules:**
   - **Rule 1 (Static Assets):** URI Path starts with `/build/`, `/fonts/`, or `/cache/img/` → **Eligible for cache**, Edge TTL `1 month`.
   - **Rule 2 (Admin Bypass):** URI Path starts with `/admin` → **Bypass cache**.

---

## 8. Post-Deploy Verification & Safe Re-Deploys

- Visit `/`, `/latest-news`, `/country-map`, `/namaz-time`, `/calendar`, `/converter`, `/rss/rss.xml`, `/sitemap.xml`, `/news-sitemap.xml`.
- Log into `/admin/login` and verify creating & uploading a test image creates files under `storage/app/public/media/` and `/img/resize/...` caches statically into `public/cache/img/`.
- Update `public/robots.txt` sitemap URLs with your full `https://yourdomain.com` domain.
- **Re-deploy safety:** Never overwrite or delete production `.env`, `storage/app/public/media/`, or `public/cache/img/`. After uploading code updates, run:
  ```bash
  php artisan migrate --force
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```
