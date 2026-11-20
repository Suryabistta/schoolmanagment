# School Website + CMS — Technical Plan (Phase 0)

Stack: Laravel 13 · PHP 8.4 · MySQL 8 (utf8mb4) · Blade · Tailwind CSS · Alpine.js · Vite.
Scope: public website + custom CMS only. No student, parent, or teacher portals and no ERP.

---

## A. Repository Inspection

| Item | Finding |
|---|---|
| Project directory | Empty. This is a new project with no existing code to keep. |
| Local PHP | **8.5.4**, while production is 8.4. Code must stay 8.4-compatible: no 8.5-only syntax such as the pipe operator `|>`. Add `"php": "^8.4"` to composer, and set `config.platform.php = 8.4.0` so locked dependencies also install on 8.4. |
| Composer | 2.9.5 ✔ |
| Node | 22.x ✔ (needed for local builds only; production does not use Node) |
| MySQL | 8.4 ✔ |
| Git | Not initialised yet. Run `git init` before Phase 1. |

Compatibility risks:
- **PHP CLI vs web PHP on cPanel** may differ. The deployment doc includes a check script.
- **Image processing**: use `intervention/image` v3 with the **GD** driver, because Imagick is often missing on shared hosts. WebP needs GD built with WebP support, so check `gd_info()['WebP Support']` and fall back to JPEG when it is missing.
- **Queues**: there is no worker, so set `QUEUE_CONNECTION=sync`. Mail is sent in the request, wrapped in try/catch so an SMTP failure never loses an inquiry.
- **Cache/session**: use the `database` driver (file cache is the fallback).

## B. Architecture

### Layers
```
Request → Middleware (web, auth, role, throttle) → Controller (thin)
        → FormRequest (validation) → Policy (authorization)
        → Service (business logic: uploads, inquiries, settings, SEO)
        → Eloquent Model → MySQL
        → Blade view (components) ← View Composers (settings, nav)
```

### Folder structure (additions to default Laravel)
```
app/
  Console/Commands/      CreateAdminCommand (school:create-admin), SitemapGenerate
  Enums/                 Role, PublishStatus, InquiryStatus, NoticeCategory…
  Http/
    Controllers/
      Site/              Home, Page, Academic, Admission, Team, Facility, News,
                         Notice, Event, Gallery, Achievement, Contact, Sitemap
      Admin/             Dashboard, Settings, HomepageSection, Page, AcademicProgram,
                         Teacher, Facility, News, NewsCategory, Notice, Event,
                         GalleryAlbum, GalleryImage, Achievement, Testimonial,
                         AdmissionInquiry, ContactInquiry, Seo, User, AuditLog
      Auth/              Login, ForgotPassword, ResetPassword
    Middleware/          EnsureRole, EnsureUserIsActive, SecurityHeaders
    Requests/Admin/*     one FormRequest per store/update
    Requests/Site/*      AdmissionInquiryRequest, ContactRequest
  Models/                (see C)
  Models/Concerns/       HasSlug, Publishable, HasSeo, Orderable
  Policies/              one per content model + UserPolicy, SettingPolicy
  Services/              MediaService (upload, thumbnail, WebP), SettingsService (cached),
                         InquiryService (ref no. + mail), SeoService, NepaliDateService,
                         AuditLogger
  View/Components/       site/* and admin/* Blade components
  View/Composers/        SiteLayoutComposer (settings, nav, socials)
resources/views/
  layouts/site.blade.php, layouts/admin.blade.php
  components/site/*, components/admin/* (form inputs, table, modal, image-upload, alert)
  site/*, admin/*, auth/*, mail/*
routes/web.php (public), routes/admin.php (/admin, auth middleware)
```

### Routes
**Public**
```
GET  /                          home
GET  /about                     about (sections: intro, mission-vision, principal, leadership, policies)
GET  /about/{slug}              CMS page
GET  /academics                 overview + programs
GET  /academics/{slug}          program / academic page
GET  /admissions                info + form
POST /admissions/inquiry        throttle:5,1 + honeypot
GET  /admissions/thank-you/{ref}
GET  /our-team
GET  /facilities, /facilities/{slug}
GET  /news, /news/{slug}        ?q=&category=
GET  /notices, /notices/{slug}, /notices/{slug}/download
GET  /events, /events/{slug}    ?view=upcoming|past
GET  /gallery, /gallery/{slug}
GET  /achievements
GET  /contact, POST /contact    throttle + honeypot
GET  /page/{slug}               generic pages (privacy policy etc.)
GET  /sitemap.xml, /robots.txt
```
**Admin** (prefix `/admin`, name `admin.`, middleware `auth, active`)
```
GET/POST /admin/login, POST /admin/logout, forgot/reset password  (throttle on login)
GET /admin                                        dashboard
Route::resource for: pages, homepage-sections, academic-programs, teachers, facilities,
  news, news-categories, notices, events, gallery (albums) + nested images, achievements,
  testimonials
PATCH  {resource}/{id}/toggle-publish, POST {resource}/reorder
GET    news/{id}/preview
GET/PATCH admission-inquiries, contact-inquiries (index, show, update status, delete)
GET/PUT settings, seo                             role:super_admin for security/branding
resource users                                    role:super_admin
GET audit-logs                                    role:super_admin
```

### Roles and authorization
- `users.role` is an enum column: `super_admin` or `editor`. A separate roles table is unnecessary for two fixed roles, but the enum leaves room to add a table later if needed.
- `EnsureRole` middleware protects route groups. Policies authorize every controller action through `authorize()` / `Gate`.
- Editors cannot access users, website settings (branding/SMTP/security), or audit logs.

## C. Database

### ERD (relations)
```
users 1─* news_articles (author_id)        users 1─* audit_logs
news_categories 1─* news_articles
notice_categories 1─* notices
gallery_albums 1─* gallery_images           gallery_albums *─1 events (optional event_id)
facilities 1─* facility_images
academic_programs (standalone)              pages (standalone, type: about/policy/academic/generic)
seo_meta (polymorphic: seoable_type/id) — per-record SEO for any model
settings (key/value)                        social_links, homepage_sections, statistics
teacher_profiles, achievements, testimonials, hero_slides
admission_inquiries, contact_inquiries (standalone; status enum)
```

### Tables (key columns; all have id, timestamps)
| Table | Columns | Indexes / notes |
|---|---|---|
| users | name, email, password, role, is_active, last_login_at, remember_token | unique email |
| password_reset_tokens, sessions, cache, cache_locks, jobs | Laravel defaults | database driver |
| settings | key, value (text), group | unique key, cached forever and cleared on save |
| social_links | platform, url, icon, sort_order, is_active | |
| pages | title, slug, type, excerpt, content (longtext), image, status, sort_order, softDeletes | unique slug, idx(type,status) |
| homepage_sections | key, title, subtitle, content, image, data (json), is_active, sort_order | unique key |
| hero_slides | heading, description, image, btn1_label/url, btn2_label/url, sort_order, is_active | |
| statistics | label, value, suffix, icon, sort_order, is_active | |
| academic_programs | name, slug, grade_range, summary, description, curriculum, image, icon, sort_order, status, softDeletes | unique slug |
| teacher_profiles | name, slug, photo, designation, group (leadership/teaching/admin), qualification, experience, bio, sort_order, is_active, softDeletes | idx(group,is_active,sort_order) |
| facilities / facility_images | title, slug, summary, description, image, sort_order, status / facility_id FK cascade, path, caption, sort_order | unique slug |
| news_categories | name, slug | unique slug |
| news_articles | category_id FK null, author_id FK null, title, slug, excerpt, content, featured_image, is_featured, status (draft/published), published_at, softDeletes | unique slug, idx(status,published_at) |
| notice_categories | name, slug (seeded with the 7 categories from the brief) | |
| notices | category_id FK, title, slug, description, attachment, is_pinned, status, published_at, expires_at, softDeletes | idx(status,published_at,expires_at) |
| events | title, slug, description, image, location, starts_at, ends_at, status, softDeletes | idx(status,starts_at) |
| gallery_categories | name, slug (seeded with the 8 categories from the brief) | |
| gallery_albums | category_id FK, event_id FK null, title, slug, description, cover_image_id null, event_date, status, sort_order, softDeletes | |
| gallery_images | album_id FK cascade, type (image/video), path, thumb_path, video_url, caption, alt, sort_order | idx(album_id,sort_order) |
| achievements | title, slug, category, description, image, achieved_on, sort_order, status | idx(status,achieved_on) |
| testimonials | name, relationship, photo, body, sort_order, status | |
| admission_inquiries | reference (unique, e.g. ADM-2083-000123), guardian_name, student_name, phone, email, applying_grade, previous_school, message, status, admin_notes, ip, user_agent | idx(status,created_at) |
| contact_inquiries | reference, name, email, phone, subject, message, status, admin_notes, ip | idx(status,created_at) |
| seo_meta | seoable_type/id (morph, null for global route-level), route_key null, title, description, keywords, og_image, canonical, noindex | unique(seoable_type,seoable_id), unique route_key |
| audit_logs | user_id FK null, action, auditable_type/id, changes (json), ip | idx(auditable) |

The brief's `roles`, `academic_pages`, and `media_files` tables are covered by other parts of the design: roles by the `users.role` enum, academic pages by `pages.type='academic'`, and file paths by columns on each model. This avoids duplicate content fields. Publication status is a string-backed enum named `PublishStatus`.

### Migration sequence
1. Laravel defaults: users (+role, is_active), cache, sessions, jobs
2. settings, social_links, audit_logs
3. pages, homepage_sections, hero_slides, statistics, seo_meta
4. academic_programs, teacher_profiles, facilities, facility_images
5. news_categories, news_articles, notice_categories, notices
6. events, gallery_categories, gallery_albums, gallery_images
7. achievements, testimonials
8. admission_inquiries, contact_inquiries

Seeders: `ProductionSeeder` adds categories, default settings, and homepage section keys, and is safe to run on production. `DemoSeeder` adds placeholder content for local development only.

## D. UI/UX

### Sitemap
```
Home
├ About Us ─ Introduction · Mission & Vision · Principal's Message · Leadership · Policies
├ Academics ─ Overview · {Programs} · Calendar · Examinations · SEE prep
├ Admissions ─ Info · Requirements · Process · Documents · Fees · FAQ · Inquiry form
├ Our Team ─ Leadership · Teachers · Administration
├ Facilities ─ {Facility}
├ News & Notices ─ News · {Article} · Notices · {Notice} · Events · {Event}
├ Gallery ─ {Album}
├ Achievements
├ Contact Us
└ Footer: Privacy Policy · Sitemap
```

### Homepage wireframe (desktop; on mobile, columns stack)
```
┌ topbar: ☎ phone · ✉ email · 📍 location · 🕘 hours ··········· social icons ┐
├ [logo] School Name        Home About Academics … Contact   [Apply Now] (sticky)┤
├ HERO full-bleed photo + navy overlay (left aligned)                           │
│   Eyebrow tagline / H1 headline / intro / [Apply Now] [Learn More]            │
├ WELCOME: [principal photo] | intro + message excerpt + [Read More]           │
├ STATS band (navy): 1200+ Students · 60 Teachers · 25 Years · 100+ Awards     │
├ PROGRAMS: 3–4 cards (image, name, grade range, desc, link)                    │
├ WHY CHOOSE US: 6 feature tiles (icon, title, text) 3×2                        │
├ FACILITIES: image cards, horizontal scroll on mobile                          │
├ ACHIEVEMENTS: highlight + 3 cards                                             │
├ NEWS (2/3 width: 3 cards) | NOTICES (1/3: pinned list + PDF icons)           │
├ UPCOMING EVENTS: date-badge list                                              │
├ GALLERY: 6-image mosaic + [View All]                                          │
├ TESTIMONIALS: Alpine carousel                                                 │
├ ADMISSION CTA (gold accent rule on navy)                                      │
├ CONTACT: details | map embed                                                  │
└ FOOTER: 4 columns + copyright bar                                             ┘
```
Each section can be turned on or off from `homepage_sections`.

### Public design system
- Tokens are CSS variables (`--color-primary`, etc.) injected from settings, so branding colours can be changed in the admin. The Tailwind 4 `@theme` maps them to utilities.
- Type: Inter (English) with Noto Sans Devanagari as a fallback in the same font stack, so mixed English and Nepali text renders correctly. Fonts are self-hosted with `@fontsource` to avoid Google Fonts requests on every page. Scale: 14/16/18/20/24/30/36/48/60.
- Radius 12px on cards and 8px on buttons; shadow tokens sm/md; 8-pt spacing; max container 1240px.
- Components: button (primary/secondary/ghost), card, section-heading (eyebrow + title + gold rule), badge, date-badge, pagination, breadcrumb, empty-state, lightbox, form-field.
- Motion: only fade-up on scroll (IntersectionObserver), and it respects `prefers-reduced-motion`.

### Admin wireframe
```
┌ sidebar (collapsible; off-canvas on mobile) ┬ topbar: breadcrumb · user menu ┐
│ Dashboard                                   │ [stat cards ×7]                 │
│ Content ▸ Homepage, Pages, About…           │ Recent admission inquiries table│
│ News · Notices · Events · Gallery …         │ Recent contact messages | Quick │
│ Inquiries (badge counts)                    │ actions: New news / notice / …  │
│ Settings · SEO · Users (super admin only)   │                                 │
└─────────────────────────────────────────────┴─────────────────────────────────┘
```
List pages use a shared `<x-admin.table>` with search, filters, sortable headers, pagination, and an empty state. On mobile, rows become stacked cards. The rich-text editor is **TinyMCE (self-hosted, GPL)** or **Trix**; I recommend Trix because it is light and needs no API key. Its HTML output is passed through `mews/purifier` before saving.

### Responsive strategy
Mobile-first Tailwind with breakpoints sm 640, md 768, lg 1024, xl 1280. Images use `<picture>` with WebP and a fallback, `srcset` with thumb/medium/large sizes, `loading="lazy"` everywhere except the hero, and explicit width and height to prevent layout shift. Pages are checked at 360, 390, 768, 1024, and 1440 px.

## E. Deployment (cPanel)

### Requirements checks
PHP 8.4 with these extensions: ctype, curl, dom, fileinfo, filter, gd (with WebP), mbstring, openssl, pdo_mysql, session, tokenizer, xml, zip, bcmath, intl. A temporary `public/check.php` (removed after use) prints the web PHP version and extensions. `php -v` checks the CLI version. On many cPanel hosts the CLI binary is `/opt/cpanel/ea-php84/root/usr/bin/php`.

### Directory strategy
- **Preferred**: point the domain's document root to `~/school_app/public`.
- **Fallback**: copy `public/*` into `public_html/` and edit `index.php` to point at `__DIR__.'/../school_app/...'`. In `bootstrap/app.php`, set `->usePublicPath(base_path('../public_html'))`. Without SSH, create the storage symlink with a one-off route or cron `ln -s`. Failing that, a `public` disk root in `public_html/storage` removes the need for a symlink.
- `.htaccess` blocks dotfiles and sets cache headers for `/build` and `/storage`.

### MySQL
Create the database and user in the cPanel MySQL wizard and grant ALL on that database. Use charset `utf8mb4` and collation `utf8mb4_unicode_ci`. Set `DB_HOST=localhost`.

### Asset build
Run `npm ci && npm run build` locally, then upload `public/build`. Node never runs on the server.

### Without SSH or Composer
Run `composer install --no-dev -o` locally, zip the project (excluding `node_modules`, `.env`, and `storage/*` contents), and upload it with File Manager. Migrations and the first admin are created through a **one-time, token-protected installer route** that is enabled by `.env INSTALL_TOKEN` and disables itself after it runs. Alternatively, run them as one-off Cron Jobs.

### Cron
Only one cron is needed and it is optional: `* * * * * php artisan schedule:run`, or hourly if the host limits cron frequency. It publishes scheduled news and notices and regenerates the sitemap. Scheduled publishing also works without cron, because queries filter on `published_at <= now()`.

### Checklist
1. Set PHP 8.4 in MultiPHP and check the extensions.
2. Create the database and user.
3. Upload the code, set `.env` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`), and run `key:generate`.
4. Run `migrate --force` and `db:seed --class=ProductionSeeder --force`.
5. Run `storage:link` (or use the fallback above).
6. Run `school:create-admin` (or use the installer route).
7. Run `php artisan optimize`.
8. Enable AutoSSL and the HTTPS redirect in `.htaccess`.
9. Configure SMTP and send a test email from Settings.
10. Set up JetBackup / cPanel backups and a weekly database dump cron.
11. Smoke-test every page, both forms, an upload, and admin login.

## Key library choices
| Need | Package |
|---|---|
| Images | intervention/image ^3 (GD) |
| HTML sanitizing | mews/purifier |
| Bikram Sambat | Not decided yet. A maintained PHP BS converter needs to be confirmed in Phase 1, because the brief forbids hand-written conversion. Its output will be tested against known reference dates. |
| Sitemap | spatie/laravel-sitemap, or a simple custom generator |
| Tests | Pest (or PHPUnit) using SQLite in-memory, with MySQL for the final run |
| Spam | Honeypot field + timestamp check + `throttle` middleware. Optional Cloudflare Turnstile can be enabled in settings. |

## Phase plan
Each phase ends by running the tests, reviewing the code, and updating the docs.
1. Foundation: Laravel install, auth, roles, layouts, design tokens, settings service
2. Public website pages (backed by the demo seeder)
3. CMS CRUD modules
4. Inquiries and mail
5. SEO, sitemap, image optimisation, security review
6. Test hardening and deployment docs
