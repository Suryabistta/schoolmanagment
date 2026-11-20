# Local Development Setup

## Requirements
PHP 8.4+, Composer 2, Node 20+, and MySQL 8 (SQLite also works for quick local runs).

> The project is locked to PHP 8.4 in composer.json, through `config.platform.php = 8.4.0`, so dependencies always stay installable on the production server. Don't use PHP 8.5-only syntax, even if PHP 8.5 is installed locally.

## First run
```bash
composer install
npm install
cp .env.example .env        # then edit the values below
php artisan key:generate
php artisan migrate --seed  # development seeder: demo settings and two dev accounts
php artisan storage:link
npm run dev                 # or: npm run build
php artisan serve
```

### `.env` values to set
| Key | Value |
|---|---|
| `APP_NAME` | The school name |
| `APP_TIMEZONE` | `Asia/Kathmandu` |
| `DB_CONNECTION` | `mysql` (database created with `utf8mb4` / `utf8mb4_unicode_ci`) |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Your MySQL database and login details |
| `SESSION_DRIVER`, `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` (shared hosting has no queue worker) |
| `MAIL_*` | SMTP details (needed for password reset and form notifications) |

> `.env.example` still has Laravel's defaults (`sqlite`, `QUEUE_CONNECTION=database`). Update it to match the table above.

### Development accounts (created by `DatabaseSeeder`; local only; password `Password123`)
| Where | Email | Role |
|---|---|---|
| http://admin.localhost:8000 | owner@example.com | Platform owner |
| http://hvs.localhost:8000/admin | admin@example.com | School admin (HVS) |
| http://hvs.localhost:8000/admin | editor@example.com | Content editor (HVS) |
| http://everest.localhost:8000/admin | everest@example.com | School admin (Everest) |

Browsers resolve `*.localhost` to your own machine, so no hosts-file changes are needed.

`DatabaseSeeder` refuses to run when `APP_ENV=production`. On production, run:
```bash
php artisan db:seed --class=ProductionSeeder --force   # plans + per-school defaults; never overwrites edits
php artisan platform:create-owner                      # first console account
php artisan schools:sync-defaults                      # on every deploy (idempotent)
```
Schools are then created in the console.

Additional `.env` keys: `CENTRAL_DOMAIN` (e.g. `yourplatform.com`), `CONSOLE_SUBDOMAIN` (default `admin`), `TENANCY_CNAME_TARGET`, `TENANCY_SERVER_IP`. Also set `APP_NAME` to the platform's name; it appears in the console header.

## Tests
```bash
./vendor/bin/pest
```
Tests use an in-memory SQLite database. Run them against MySQL as well before each release.

## Where things live (Phase 1)
| Concern | Location |
|---|---|
| Roles | `app/Enums/Role.php`, `role:` middleware, Gates in `AppServiceProvider` |
| Settings | `app/Services/SettingsService.php` (cached), `setting('key')` helper |
| Uploads | `app/Services/MediaService.php` (re-encodes images to WebP with GD) |
| Audit log | `app/Services/AuditLogger.php` |
| Public / admin navigation | `config/navigation.php` |
| Design tokens | `resources/css/theme.css`; brand colours come from settings via `<x-brand-style>` |
| Admin routes | `routes/admin.php` (prefix `/admin`) |

## Phase 2 additions
| Concern | Location |
|---|---|
| Public controllers | `app/Http/Controllers/Site/*` (one per section; thin, query-only) |
| Publishing rules | `Publishable` trait: `status = published`, and for news/notices `published_at <= now` (scheduling works without cron) |
| Slugs | `HasSlug` trait: generated from the title, unique even against deleted rows |
| Rich text safety | `App\Casts\CleanHtml` purifies HTML **on save**, so views can print it raw (`<x-site.rich-text>`) |
| Dates | `App\Support\NepaliDate` + `<x-site.date>`; AD/BS/both chosen in Website settings |
| Video embeds | `App\Support\VideoEmbed`: YouTube (privacy-enhanced) and Vimeo only |
| Pages with fixed slugs | `introduction`, `principal-message`, `privacy-policy` (constants on `Page`) |
| Seeders | `ProductionSeeder` adds categories, homepage sections and draft core pages. `DemoContentSeeder` adds sample content for **local use only** |

## Phase 3 additions (school admin panel)
| Concern | Location |
|---|---|
| Single write path for content | `App\Services\ContentService`: `save()` (uploads, transaction, audit, `ContentPublished` event), `setStatus()`, `delete()`, `move()` |
| "Content went live" hook | `App\Events\ContentPublished`: the attachment point for push notifications, webhooks and the school management system |
| Who may edit content | `App\Policies\ContentPolicy` (school admins and content editors); users, settings and the activity log are for school admins only |
| School-aware validation | `App\Http\Requests\Admin\Concerns\SchoolRules` (per-school unique slugs, existence checks, image rules, PDF rule that checks the file signature) |
| Admin routes | `routes/admin/*.php`, one file per area, each behind its `module:` middleware |
| Admin UI kit | `resources/views/components/admin/*` (crumbs, page-header, filters, table, sort-link, status-badge, select, checkbox, rich-text, image-field, file-field, move-buttons, delete-button, form-actions, empty) |

## Phase 4 additions (inquiries)
| Concern | Location |
|---|---|
| Public forms | `/admissions/inquiry` (Admissions module) and `/contact`, both behind the `public-forms` rate limiter (3 a minute, 30 a day per host and IP) |
| Spam protection | `App\Support\SpamGuard`: a honeypot (bots are silently "thanked" and nothing is saved) plus a signed form-start time (under 3 seconds or over 2 hours is rejected). No third-party captcha |
| Phone numbers | `App\Rules\NepalPhone`: mobiles 96/97/98 + 8 digits, landlines 0 + area code; stored as digits without +977 |
| References | `InquiryService`: `ADM-2083-0001` / `MSG-2083-0001`, numbered per school per BS year (unique index + retry) |
| Email | `NewInquiryNotification` goes to the school's "Send form notifications to" setting (falling back to the admissions or public email); `InquiryAcknowledgement` goes to the sender if they gave an email. The inquiry is saved first; a failed email shows a "Try again" banner in the admin |
| Admin | `/admin/admission-inquiries`, `/admin/contact-inquiries`: status tabs, search, notes, resend, delete and CSV export (school admins only; UTF-8 with formula-injection protection) |

Mail is sent within the request for now. On the VPS, switch to queued mail once the Supervisor worker is set up (`QUEUE_CONNECTION=database`).

## Phase 5 additions (SEO and security)
| Concern | Location |
|---|---|
| Head tags | `resources/views/site/partials/seo.blade.php`: title, description, canonical (always the primary domain, filters dropped, `?page=N` kept), Open Graph and Twitter tags, robots, Search Console code. Views set `title`, `meta_description`, `share_image`, `og_type`, `robots` sections |
| Search fields | News, CMS pages and events have an optional search title and description (`<x-admin.seo-fields>`) |
| Structured data | `App\Support\StructuredData`: `School` on the homepage, `NewsArticle`, `Event` (with the +05:45 offset) and `BreadcrumbList` from every page header. Printed with `<x-site.json-ld>` |
| Sitemap | `/sitemap.xml` from `App\Services\SitemapBuilder`: published content of enabled modules only, cached for an hour, cleared by `ContentService` on every save or delete |
| robots.txt | `/robots.txt` per school (blocks `/admin`, thank-you pages and search results, and gives the sitemap URL). The console's robots.txt blocks everything. The static `public/robots.txt` was removed; **nginx must pass `/robots.txt` to PHP** |
| Indexing switch | `SEO_INDEXABLE` (defaults to true only when `APP_ENV=production`). When it's off, every page is `noindex` and robots.txt disallows everything, so staging never shows up in Google |
| Settings | Website settings → Search & sharing: default share image (1200 × 630) and the Google Search Console code |
| Uploads | The public disk URL is host-relative (`/storage/…`), so images load from the domain the visitor is on. Use `public_url()` when an absolute URL is needed |
| Security headers | `SecurityHeaders`: CSP `base-uri 'self'; object-src 'none'; frame-ancestors 'self'`; HSTS adds `includeSubDomains` only on the platform's own domain, never on a school's custom domain |

### Security review notes (for deployment)
- `APP_DEBUG=false`, `APP_ENV=production`. Session cookies are `Secure` automatically in production.
- **Leave `SESSION_DOMAIN` empty.** Host-only cookies are what stop one school's login session from being sent to another school's subdomain.
- nginx: never execute PHP under `/storage` (uploads). Serve `/build` and `/storage` with long cache headers (`expires 30d`); assets in `/build` are fingerprinted.
- The CSP allows inline and eval'd scripts because Alpine needs them. A stricter script policy needs the Alpine CSP build (planned).
- Checked: rich text is purified on save; the only raw Blade output is purified HTML and JSON-LD (encoded with `JSON_HEX_TAG`); raw SQL is static; every admin route has a policy or gate; uploads are type-checked and images are re-encoded.

## Public API (Phase 4.5)
The full reference is in [04-API.md](04-API.md). The **Public API & mobile app** module is now available in the console. Plans created before this phase don't include it: switch it on per school in the console, or add `api` to the plan's modules. Locally, HVS has it on, so try http://hvs.localhost:8000/api/v1/home and http://admin.localhost:8000/api/v1/schools.

## Push notifications
| Concern | Location |
|---|---|
| Sending | `App\Services\Push\PushService` (topics `school-{id}-{channel}`; every attempt saved in `push_messages`; never throws) and `FcmClient` (FCM HTTP v1, service-account JWT signed with openssl, no SDK) |
| Automatic alerts | `App\Listeners\SendPushNotification` on `ContentPublished` (auto-discovered). Each notice, article or event is announced **once** (unique index). Switches: `push_auto_notices` (on), `push_auto_news` (off), `push_auto_events` (on) |
| Scheduled content | `php artisan push:send-scheduled` every 5 minutes announces scheduled news and notices that went live in the last 2 hours. **Needs the cron entry:** `* * * * * cd /path && php artisan schedule:run` |
| Admin | `/admin/app-notifications` (school admins, Push module): send an announcement (10 a day), the automatic switches, history with delivery status |

**Server setup:**
1. In the Firebase console, create one project for the platform and add the Android and iOS apps.
2. Under Project settings → Service accounts, generate a private key and save it as `storage/app/private/firebase.json` (never under `public/`, never committed).
3. Set `FCM_CREDENTIALS=/full/path/storage/app/private/firebase.json`.

Until it's set, messages are saved with the status "Not sent" and the admin page shows a warning. Push requires the API module; switch both on per school in the console.
