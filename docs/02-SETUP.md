# Local Development Setup

## Requirements
PHP 8.4+, Composer 2, Node 20+, and MySQL 8 (SQLite also works for quick local runs).

> The project is locked to PHP 8.4 in composer.json, through `config.platform.php = 8.4.0`, so dependencies always stay installable on the production server. Don't use PHP 8.5-only syntax, even if PHP 8.5 is installed locally.

## First run
```bash
composer install
npm install
cp .env.example .env        # then edit the values below (a live server starts from .env.production.example)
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
| `QUEUE_CONNECTION` | `database` (needs the queue worker below; with `sync`, SMS broadcasts and alerts would run inside the web request again) |
| `MAIL_*` | SMTP details (needed for password reset and form notifications) |

> `.env.example` still has Laravel's default database (`sqlite`). Update it to match the table above.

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

Additional `.env` keys: `CENTRAL_DOMAIN` (e.g. `yourplatform.com`), `CONSOLE_SUBDOMAIN` (default `admin`), `TENANCY_CNAME_TARGET`, `TENANCY_SERVER_IP`, and `TRUSTED_PROXIES` only when a proxy such as Cloudflare sits in front (see the security review notes below). Also set `APP_NAME` to the platform's name; it appears in the console header.

**Production `.env`:** copy `.env.production.example` (every key the app reads, with production-safe values) and replace each `CHANGE_ME`. In production the app **refuses to start** when `APP_DEBUG=true` or `APP_KEY` is empty (`AppServiceProvider`); `key:generate`, `config:clear` and `config:cache` still run so the mistake can be fixed on the server.

## Queue worker and scheduler (required on the server)
SMS broadcasts, absence alerts (push and SMS), app notifications for newly published notices, news and events, announcements from the admin's App notifications page, class notices sent from the app, parent–teacher message and leave-decision pushes, and the invitation, password-reset and email-changed emails are all sent by a **queue worker**, not inside the web request. Without a running worker they stay "Queued" in the SMS log and the app-notification history, and nobody is told. Queued emails go out in the recipient's own language (My account → Language). Every job carries its school's id and sets that school itself (`App\Jobs\Concerns\RunsForSchool`).

1. `.env`: `QUEUE_CONNECTION=database` (the `jobs` and `failed_jobs` tables come with the migrations). Optional: `SMS_DAILY_BROADCAST_LIMIT` (default `5000`), the most broadcast SMS one school may queue per day; automatic alerts don't count. `SMS_DAILY_SENDER_LIMIT` (default `300`), the most of those one class teacher may send per day.
2. Supervisor, e.g. `/etc/supervisor/conf.d/school-worker.conf`:
   ```ini
   [program:school-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=php /var/www/school/artisan queue:work database --sleep=3 --tries=3 --timeout=75 --max-time=3600
   directory=/var/www/school
   user=www-data
   numprocs=1
   autostart=true
   autorestart=true
   stopasgroup=true
   killasgroup=true
   stopwaitsecs=90
   redirect_stderr=true
   stdout_logfile=/var/www/school/storage/logs/worker.log
   ```
   Then `sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start "school-worker:*"`.
   - `--timeout=75` must stay below the queue's `retry_after` (90 seconds, `DB_QUEUE_RETRY_AFTER`), so a slow job is never handed to a second worker. The SMS and absence-alert jobs stop starting new messages after 45 seconds and pass the rest to a follow-up job, so they fit.
   - `--tries=3`: the jobs set the same tries plus a backoff. A job that still fails goes to `failed_jobs` (`php artisan queue:failed`, `php artisan queue:retry all`); an SMS job that gives up marks its messages "Failed" in the SMS log.
   - Raise `numprocs` to 2 or 3 if big broadcasts should go out faster. Each SMS is claimed before it is sent, so two workers never send the same message.
   - **Whole-school data exports** (Website settings → Your school's data, and the console) can run for many minutes, so they have their own queue: set `DATA_EXPORT_QUEUE_CONNECTION=exports` and add a second program (its `--timeout` must stay below the `exports` connection's `retry_after`, 3900 seconds, `DATA_EXPORT_QUEUE_RETRY_AFTER`):
     ```ini
     [program:school-exports]
     command=php /var/www/school/artisan queue:work exports --queue=exports --sleep=10 --tries=2 --timeout=3600 --max-time=7200
     directory=/var/www/school
     user=www-data
     numprocs=1
     autostart=true
     autorestart=true
     stopasgroup=true
     killasgroup=true
     stopwaitsecs=3610
     redirect_stderr=true
     stdout_logfile=/var/www/school/storage/logs/exports-worker.log
     ```
     Without it (`DATA_EXPORT_QUEUE_CONNECTION` empty) exports run on the default worker, which is fine for small schools but holds up SMS and alerts while a big export is built. An export needs free disk space of about twice the school's uploads while it is made (the ZIP, plus a decrypted copy during a download).
3. **On every deploy**, after `php artisan migrate --force`, run `php artisan queue:restart`. Workers finish their current job and Supervisor starts them again on the new code. Without it they keep running the old code.
4. **Cron (required):** `* * * * * cd /var/www/school && php artisan schedule:run >> /dev/null 2>&1`. It runs scheduled push for notices that go live later, fee reminders, trial checks, backups, online-payment reconciliation, the daily clean-up of expired app sign-in tokens (`sanctum:prune-expired`) and, every five minutes, the end of platform support sessions whose browser was closed (`support:end-expired`), plus the data-lifecycle commands below. `php artisan schedule:list` shows them all.

## Data lifecycle (exports, closing schools, erasure)
See docs/03-SAAS-ARCHITECTURE.md §11 and docs/05-SCHOOL-MANAGEMENT.md (Privacy requests). Settings live in `config/privacy.php`.

| Command | When | What |
|---|---|---|
| `data:prune-exports` | daily 03:30 | Deletes whole-school export archives `DATA_EXPORT_KEEP_DAYS` (7) days after they are ready, marks stuck exports failed, clears `storage/app/private/exports/tmp` |
| `schools:purge-closed` | daily 04:00 | Permanently deletes schools closed in the console whose grace period (`SCHOOL_CLOSE_GRACE_DAYS`, 30, or the number chosen when closing) is over. `--dry-run` shows what would be deleted; `--school=subdomain --dry-run` previews one school even before its date. A school is never purged early, and reopening it in the console cancels the purge |
| `students:purge-deleted` | daily 04:30 | Off until `DELETED_STUDENT_RETENTION_DAYS` is set: erases the personal data of students deleted (removed) longer ago than that. `--days=N` for one run, `--dry-run` to count |

- Exports are encrypted with `BACKUP_ENCRYPTION_KEY` when it is set (the same key as backups); without it they are stored as plain ZIPs on the private disk.
- A purge cannot be undone except from a backup made before it. Nightly backups still hold the school's rows for `BACKUP_KEEP` days after a purge; restoring one school out of a whole-database backup is a manual job.

## Backups (encrypted)
`backup:database` (01:30) and `backup:files` (02:00) run from the scheduler and write to `storage/app/backups`, plus an offsite copy on `BACKUP_DISK` (e.g. `s3`); `BACKUP_KEEP` (default 14) of each kind are kept.

- Every backup is encrypted (libsodium secretstream, streamed in chunks) with `BACKUP_ENCRYPTION_KEY`: generate it once with `openssl rand -base64 32` and **keep a copy off the server** (password manager). Without the key no backup can be restored; changing it does not re-encrypt older backups, so keep old keys until those backups are pruned.
- In production, without the key a backup is still written locally but unencrypted, it is **not** copied offsite, and the command exits with an error (shows in the scheduler log). Unencrypted files are never copied offsite in production.
- Restore: copy the `.enc` file to `storage/app/backups` (or pass a path), set the same key in `.env`, then `php artisan backup:decrypt db-20261127-013000.sql.gz.enc` → `db-….sql.gz` (gunzip and import it) or `files-….tar.gz` (`tar -xzf` into `storage/app`).

SMS gateway tokens (Sparrow, Aakash) are stored encrypted with `APP_KEY`, like the eSewa and Khalti secrets: keep `APP_KEY` the same across deploys, or schools must enter their tokens again. The migration `encrypt_sms_gateway_tokens_in_settings` encrypts tokens saved in plain text by earlier versions.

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
| Private uploads | Student photos, parent–teacher chat photos and homework files are stored on the private disk (`storage/app/private`, never served directly; the local disk has `serve => false`). The admin panel loads them through signed-in routes (`admin/students/{id}/photo`, …) that check the same gates as the page; the app and the ID-card check page get host-bound signed links that expire within an hour (`media/*`); PDFs embed the photo as a data URI. **After upgrading, run `php artisan media:make-private` once** (add `--dry-run` to preview) to move files uploaded earlier off the public disk; their stored paths stay the same. Website media (news, gallery, staff photos) stays public |
| Security headers | `SecurityHeaders`: CSP `base-uri 'self'; object-src 'none'; frame-ancestors 'self'`; HSTS adds `includeSubDomains` only on the platform's own domain, never on a school's custom domain |

### Security review notes (for deployment)
- `APP_DEBUG=false`, `APP_ENV=production` (the app refuses to start otherwise, or with an empty `APP_KEY`). Session cookies are `Secure` automatically in production.
- **Leave `SESSION_DOMAIN` empty.** Host-only cookies are what stop one school's login session from being sent to another school's subdomain.
- nginx: never execute PHP under `/storage` (uploads). Serve `/build` and `/storage` with long cache headers (`expires 30d`); assets in `/build` are fingerprinted.
- **Proxies (`TRUSTED_PROXIES`).** Leave it empty while nginx faces visitors directly. If Cloudflare or a load balancer is put in front, every request then comes from the proxy's IP, so the rate limits (sign-in, public forms, API) would treat all visitors as one. Set `TRUSTED_PROXIES` to the proxy's IPs or CIDR ranges, comma-separated (for Cloudflare, every range on cloudflare.com/ips, IPv4 and IPv6), then `php artisan config:cache`. The app then takes the visitor's IP from `X-Forwarded-For` and HTTPS from `X-Forwarded-Proto`, but only on requests that come from those addresses. `X-Forwarded-Host` and `X-Forwarded-Port` are never believed, because the host decides which school is served (`bootstrap/app.php`). `*` trusts whatever address connects: use it only when the firewall lets nothing but the proxy reach the server **and** the proxy replaces `X-Forwarded-For` rather than appending to it (Cloudflare appends, so list its ranges instead), otherwise visitors can choose their own IP.
- Image uploads are limited to 16 megapixels and 8000 pixels on the longest side (`MediaService::MAX_IMAGE_PIXELS`, checked from the file header before GD decodes it), because a few-KB file can declare enormous dimensions. GD needs about 4 bytes per pixel, twice that while a phone photo is rotated upright, so set PHP-FPM's `memory_limit` to at least `256M`.
- The CSP allows inline and eval'd scripts because Alpine needs them. A stricter script policy needs the Alpine CSP build (planned).
- Checked: rich text is purified on save; the only raw Blade output is purified HTML and JSON-LD (encoded with `JSON_HEX_TAG`); raw SQL is static; every admin route has a policy or gate; uploads are type-checked and images are re-encoded.

## Public API (Phase 4.5)
The full reference is in [04-API.md](04-API.md). The **Public API & mobile app** module is now available in the console. Plans created before this phase don't include it: switch it on per school in the console, or add `api` to the plan's modules. Locally, HVS has it on, so try http://hvs.localhost:8000/api/v1/home and http://admin.localhost:8000/api/v1/schools.

## Push notifications
| Concern | Location |
|---|---|
| Sending | `App\Services\Push\PushService` (topics `school-{id}-{channel}`; every attempt saved in `push_messages`; never throws) and `FcmClient` (FCM HTTP v1, service-account JWT signed with openssl, no SDK) |
| Automatic alerts | `App\Listeners\SendPushNotification` on `ContentPublished` (auto-discovered) queues `App\Jobs\AnnouncePublishedContent` for the worker. Each notice, article or event is announced **once** (unique index). Switches: `push_auto_notices` (on), `push_auto_news` (off), `push_auto_events` (on) |
| Scheduled content | `php artisan push:send-scheduled` every 5 minutes announces scheduled news and notices that went live in the last 2 hours. **Needs the cron entry:** `* * * * * cd /path && php artisan schedule:run` |
| Admin | `/admin/app-notifications` (school admins, Push module): send an announcement (10 a day), the automatic switches, history with delivery status |

**Server setup:**
1. In the Firebase console, create one project for the platform and add the Android and iOS apps.
2. Under Project settings → Service accounts, generate a private key and save it as `storage/app/private/firebase.json` (never under `public/`, never committed).
3. Set `FCM_CREDENTIALS=/full/path/storage/app/private/firebase.json`.

Until it's set, messages are saved with the status "Not sent" and the admin page shows a warning. Push requires the API module; switch both on per school in the console.
