# KLG Autos

Official website and showroom management platform for **KLG Autos** (`klgautos.com`), built with **Laravel 12**, **Inertia.js v2**, **Vue 3**, **Tailwind CSS 4**, **Vite 7**, and **`<model-viewer>`** for interactive 3D car previews.

## Features
- **Public Showroom:** Home (hero slider, featured arrivals, condition strip, 3D showcase teaser, brands strip, testimonials), Inventory (`/cars`) with full filtering/search/sort/pagination, Car Detail (`/cars/{slug}`) with gallery + lazy-loaded 3D viewer, Request a Car (`/request-a-car`), About (CEO/MD block), Services (car sales, viewing, customer support), Contact, FAQ, Legal, and optional Blog (hidden from navigation when empty).
- **Car Request Flow:** Server-side validation, honeypot + rate limiting, status pipeline (`new → contacted → in_progress → closed_won / closed_lost`), multi-recipient notification emails, customer confirmation email, and pre-filled WhatsApp follow-up link.
- **Admin Portal (`/login` → `/dashboard`):**
  - **Cars CRUD:** Multi-image upload (auto-compressed to WebP), drag-to-reorder & primary photo toggle, optional `.glb` 3D model upload.
  - **CSV Bulk Import:** Downloadable template and row-level validation report.
  - **Makes & Models** management.
  - **Car Requests Inbox:** Status tabs, search, internal notes, and CSV export.
  - **Contact Messages Inbox**, **FAQs**, **Testimonials**, and **Blog**.
  - **Tabbed Settings (`/admin/settings`, admin-only, cached):** General/branding, Contact & map, Multi-recipient Notification emails, Social media (blank links hidden), About/CEO, Homepage (Hero Slides + 3D showcase), and SEO defaults.

## Requirements
- PHP `>= 8.2` (with `gd`, `pdo_mysql`, `mbstring`, `fileinfo`)
- Composer
- Node.js & npm
- MySQL / MariaDB

## Local Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan storage:link

# Set DB_DATABASE=klg-autos, DB_USERNAME, DB_PASSWORD (and optional SEED_ADMIN_PASSWORD) in .env
# For local dev, keep APP_URL=http://localhost and MAIL_MAILER=log
php artisan migrate --seed

npm install
npm run build
php artisan serve
```

### Optional Development Sample Cars
To seed 4 clearly marked `[SAMPLE]` cars in **local development only** (never run in production):
```bash
php artisan db:seed --class=SampleInventorySeeder
```
To delete them later:
```bash
php artisan tinker --execute="App\Models\Car::where('is_sample', true)->delete();"
```

## Admin Login
Sign in at `/login` with `admin@klgautos.com` (or username `admin`).
- Default password is `admin123` (override via `SEED_ADMIN_PASSWORD` in `.env` before running `db:seed`, and change it immediately in **Admin → Profile** on production).
- Role-based access: `administrator` and `super administrator` can edit **Settings**; `staff` can manage cars, requests, and messages.

## Adding Cars & 3D Models
- **Photos:** Uploaded in **Admin → Cars** and automatically resized (max 1920px) and converted to WebP in `storage/app/public/cars/`.
- **Bulk CSV:** Go to **Admin → CSV Import**, download the template, fill rows (required: `make, model, year, price, condition`), and upload. Separate multiple features or `image_urls` with `|`.
- **3D Models (`.glb`):** Target under **10 MB** per model. Optimize before uploading:
  ```bash
  npx @gltf-transform/cli optimize input.glb output.glb
  ```
  Upload inside **Admin → Cars** (max 10 MB, validated by extension and `glTF` header) or place under `public/models/` and reference `/models/your-file.glb`. Cars without a `.glb` display the photo gallery only. See [public/models/ATTRIBUTION.md](public/models/ATTRIBUTION.md) for the bundled sample model's license.

## Shared Hosting Deployment (`klgautos.com`)
1. Run `npm run build` locally and upload the project (including `public/build/` and `vendor/`, or run `composer install --no-dev --optimize-autoloader` on the server).
2. Point the domain document root to `public/`.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://klgautos.com`, `QUEUE_CONNECTION=sync` (emails send synchronously without a queue worker), and your SMTP credentials (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`).
4. Run `php artisan storage:link` (or create a symlink from `public/storage` to `storage/app/public` in cPanel).
5. Ensure PHP `upload_max_filesize` and `post_max_size` are at least `16M` for `.glb` uploads.
6. Run `php artisan migrate --force --seed` (without `SampleInventorySeeder`).
7. Update company details, logo, CEO profile, hero slides, and notification emails in **Admin → Settings**.

## Verification
```bash
npm run build
php artisan test
```
