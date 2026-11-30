# SaaS Platform Architecture (supersedes parts of 01-PLANNING.md)

**Product:** a multi-school platform. Each school gets a website with a CMS. Further modules (a school management system, and a mobile app on top of the API) can be switched on per school by the platform owner.

**Status:** approved. Phase 2.5 (tenancy and modules) is implemented; see §10.

**What this changes in 01-PLANNING.md:**
- The cPanel deployment target (§E) is **replaced by a VPS**.
- The "single school" assumption is **replaced by multi-tenancy**.
- The original "no school management system" scope rule is **lifted**. The school management system becomes optional, later modules.

---

## 1. Decisions taken

| # | Decision | Choice |
|---|---|---|
| D1 | Tenancy model | One database; every school-owned row has `school_id`; queries are scoped automatically |
| D2 | School addresses | **Both**: `{school}.platform-domain.com` subdomain **and** an optional custom domain such as `school.edu.np` |
| D3 | Hosting | VPS (Ubuntu, Nginx, PHP 8.4-FPM, MySQL 8, Supervisor queue worker, cron) managed with Forge or Ploi. Redis is optional, not required |
| D4 | Module control | The platform owner enables or disables modules per school; plans are bundles of modules |
| D5 | Build order | Tenancy and modules (Phase 2.5) come **before** the admin CMS (Phase 3) |
| D6 | Mobile app | One Flutter app for all schools, using the public API; push notifications through Firebase Cloud Messaging |

## 2. Tenancy

### Finding the school for each request
```
Request host
 ├─ admin.platform.com            → Platform console (platform owner only, no school)
 ├─ {slug}.platform.com           → school found by school.subdomain
 ├─ custom domain (school.edu.np) → school found by school_domains.domain (verified)
 └─ api.platform.com/v1 + header X-School: {slug}   (mobile app)
       or {school host}/api/v1                       (same as the website)
```
- `IdentifyTenant` middleware: looks up the host, caches the result for 10 minutes, then binds `CurrentSchool` in the container.
  - An unknown host returns a neutral 404 page.
  - A suspended school returns a "temporarily unavailable" page.
  - A closed school (offboarded, see §11) returns a "closed" page (410; the API answers 503 with `school_status: closed`).
- **Primary domain and SEO:** if a school has a verified custom domain, its subdomain URLs **301-redirect** to that domain. Canonical URLs, the sitemap and Open Graph tags always use the primary domain, which avoids duplicate URLs.

### Enforcing isolation (the most important security property)
- `BelongsToSchool` trait:
  - adds a global scope `where school_id = current`;
  - fills `school_id` automatically on create;
  - **throws an exception** if no school is set (fail closed).
- Route model binding resolves only inside the current school, so another school's ID or slug returns 404.
- Uniqueness becomes per school: slugs `unique(school_id, slug)`, settings `unique(school_id, key)`.
- Files are stored under `schools/{school_id}/…`, and paths are never accepted from user input.
- Cache keys are prefixed with `school:{id}:`.
- Rate limits are counted per school and per IP.
- Queued jobs carry `school_id` and restore it before they run.
- **Automated tests:** for every module, a cross-tenant suite checks that school A cannot read, update, delete or download school B's records, by ID, by slug, through the API or through file URLs.

### Custom domains
1. The school admin enters the domain. The platform shows the CNAME target, or the A record for an apex domain such as `school.edu.np`.
2. A verification job checks DNS, then the domain is marked `verified_at`.
3. SSL: Caddy on-demand TLS, or Forge/Ploi with Let's Encrypt per domain. Certificates are only issued for domains that pass an `ask` check confirming they are verified in `school_domains`.
4. Subdomains use one wildcard certificate (`*.platform.com`, via DNS challenge).

## 3. Users and roles

| Level | Role | Scope | Notes |
|---|---|---|---|
| Platform | Platform owner | All schools | Separate console; `users.school_id = null`; mandatory 2FA (authenticator app, set up at first sign-in) |
| Platform | Platform support (later) | Read-only, all schools | Every access to a school's data is logged |
| School | School admin | One school | Replaces the original Super Admin: users, settings and content for their school |
| School | Content editor | One school | As in the brief: content and inquiries; no users or security settings |
| School (school management system) | Teacher, accountant, parent, student | One school | Added with the school management system modules; parents and students sign in through the app or a portal |

- **Support access** ("Open admin as support" in the console): a one-time, 2-minute link signs the platform owner in to the school's admin as its first active school admin. The session is read-only (only page views; saving anything is refused), ends by itself after 30 minutes, and every activity-log entry written meanwhile names the platform user (`audit_logs.support_user_id`, shown as "via platform support (name)" to the school and in the console), including the start and the end. Each support session also has a row in `support_sessions` (school, school admin, platform user, Laravel session id, start, limit, end and reason). When the browser is simply closed, the scheduled `support:end-expired` (every five minutes) writes the "expired" end entry and destroys the session, so the end is in the log within five minutes of the limit; whichever ends a session first (the button, Sign out, the browser's next request or the command) records the end, once.
- **Two-factor sign-in** (TOTP authenticator app, with 8 single-use recovery codes): required for platform users, optional for school users (My account).
- **Lost authenticator and recovery codes** (above all the platform owner's: nobody can turn theirs off in the console): the only recovery is on the server, with shell access: `php artisan two-factor:reset {email}`. It shows the account, asks for confirmation (`--force` skips the question, for scripts; without `--force` a non-interactive run changes nothing), turns two-factor sign-in off, ends every sign-in (browser sessions, "remember me", app tokens) and writes `two_factor.reset` to the audit log (the school's for a school account, the platform's for a platform user). A platform user must set two-factor up again at their next console sign-in. Check who is asking before running it: anyone who can make you run it can take over the account.
- The same email address can belong to different schools: `unique(school_id, email)`.
- A login is tied to the school being visited: signing in at school A's admin never authenticates you at school B.
- Permissions are module-aware. A user can do X only if their role allows it **and** the module is enabled for the school.

## 4. Module system

### Data
```
modules          (key PK, name, group, is_core, depends_on json)       — defined in code, synced on deploy
plans            (id, name, price_npr, billing_cycle, modules json, all_modules bool)  — all_modules: every module, also ones added later (Premium)
schools          (id, name, subdomain unique, status[active|suspended|trial|closed], plan_id, trial_ends_at, closed_at, closed_by, purge_after, …)
school_domains   (id, school_id, domain unique, is_primary, verified_at)
school_modules   (school_id, module_key, enabled, enabled_at, enabled_by)  — overrides the plan
```

### Enforcement (server-side, three layers)
1. **Routes:** a `module:notices` middleware returns 404 on public pages and API endpoints, and 403 in the admin, when the module is off.
2. **Data:** homepage sections, navigation, the sitemap and dashboard counts ask `ModuleManager::enabled('notices')` before querying.
3. **Interface:** menus and buttons hide disabled modules. This is for convenience only; layers 1 and 2 are the security.

Turning a module off **hides it but keeps its data**, so turning it back on restores everything. Each module checks its dependencies: for example, Exams needs Students, and the module cannot be enabled without them.

### Code layout
```
app/Modules/{Name}/
    Models/  Http/Controllers/{Site,Admin,Api}/  Http/Requests/  Policies/
    Services/  Events/  routes/{site,admin,api}.php  database/migrations/
    views/  ModuleServiceProvider.php
tests/Modules/{Name}/
```
The core platform (tenancy, users, settings, media, SEO, audit log) stays in `app/`.

## 5. Feature review: original brief → modules

✅ = already built. ♻️ = needs rework for tenancy. 🆕 = to build. **Core** = always on.

### Website and CMS (from the original brief)

| Brief § | Feature | Module key | Status | Change needed for SaaS |
|---|---|---|---|---|
| 3, 19 | Branding, logo, colours, settings | **core** `settings` | ✅♻️ | Settings scoped by `school_id`; colours already come from settings, so each school gets its own theme |
| 4, 5.1–5.2, 5.16 | Navigation, top bar, footer | **core** `website` | ✅♻️ | Navigation filtered by enabled modules |
| 5.3–5.15 | Homepage sections | **core** `website` | ✅♻️ | A section only shows when its module is on (e.g. no events section without Events) |
| 6 | About Us, principal, leadership, policies | `pages` (core) | ✅♻️ | Core pages seeded per school when it is created |
| 7 | Academics, programs | `academics` | ✅♻️ | — |
| 8 | Admission information + inquiry form | `admissions` | ✅ info / 🆕 form | Notification email per school; reference numbers per school, e.g. `HVS-ADM-2083-0001` |
| 9 | Our Team | `team` | ✅♻️ | Later linked to staff records in the school management system (optional) |
| 10 | Facilities | `facilities` | ✅♻️ | — |
| 11 | News | `news` | ✅♻️ | — |
| 12 | Notices | `notices` | ✅♻️ | **Shared with the app and the school management system.** Adds audience targeting (public / parents / staff / a grade) once that system exists |
| 13 | Events | `events` | ✅♻️ | Becomes the school calendar if the school management system is enabled |
| 14 | Gallery | `gallery` | ✅♻️ | Per-school storage quota (part of the plan) |
| 15 | Achievements | `achievements` | ✅♻️ | — |
| 16 | Testimonials | `testimonials` | ✅♻️ | — |
| 17 | Contact form | **core** `contact` | ✅ page / 🆕 form | Per school, as for admissions |
| 18 | Custom admin panel | core | 🆕 (Phase 3) | Two consoles: platform and school |
| 18 | Roles: Super Admin / Editor | core | ✅♻️ | Renamed to School admin / Content editor; platform owner added above them |
| 20 | SEO, sitemap, robots, structured data | core `seo` | 🆕 | Per school and domain; the sitemap lists only enabled modules; a subdomain is `noindex` once a custom domain is primary |
| 22 | Media uploads | core `media` | ✅♻️ | Stored under `schools/{id}/`; storage quota checked on upload |
| 23 | Nepali language, BS dates, NPR, phone formats | core | ✅ dates / 🆕 rest | Language and date display per school; NPR formatting needed for fees |
| 24 | Security, audit log | core | ✅♻️ | Audit log entries carry `school_id`; the platform owner sees all of them |
| 25 | Performance and caching | core | ✅♻️ | Cache keys prefixed per school; a queue worker is now available |
| 27 | cPanel deployment | — | ❌ replaced | VPS deployment (§8) |
| 28 | Tests | core | ✅ | Adds the cross-tenant isolation suite |

### New platform features (not in the brief)

| Module | Purpose | Phase |
|---|---|---|
| `platform` (core) | Schools, plans, module switches, domains, usage, suspend/resume | 2.5 |
| `api` | Public API v1 (read) and tokens for integrations | after Phase 4 |
| `push` | Firebase Cloud Messaging push notifications for notices, events and news | with the API |
| `billing` (later) | Plan invoices in NPR; eSewa / Khalti / ConnectIPS | after pilot |

### School management system modules (suggested; to be specified one by one)

| Module | Core features | Depends on |
|---|---|---|
| `students` | Student records, guardians, classes and sections, promotion, ID cards | — |
| `staff` | Staff records, linked to the website's Our Team | — |
| `attendance` | Daily or per-period attendance, absence alerts by push or SMS | students |
| `exams` | Terms, marks entry, grading (letter grades and GPA as in NEB/CDC), mark sheets, result publishing | students |
| `fees` | Fee structure, invoices, payments, receipts, dues reminders, online payment | students |
| `timetable` | Class timetables, teacher allocation | students, staff |
| `homework` | Assignments and submissions in the app | students |
| `library` | Catalogue, issue and return | students |
| `transport` | Routes, stops, student allocation | students |
| `messaging` | "SMS": bulk SMS (Sparrow SMS / Aakash SMS), absence and fee alerts by SMS | — |
| `portal` | Parent and student logins (app and web) | students, api |
| `chat` | Parent–teacher messages (app, and the admin panel's Parent messages) | portal |
| `meetings` | Parent–teacher meetings: meeting days, booking a slot, reminders | portal |
| `permission_slips` | Permission slips: Allow / Decline per child until a due date | portal |

**Data protection for school management system modules:** each school's student data stays within its tenant. Personal fields are encrypted where practical (citizenship numbers, health notes). Consent and retention follow the Individual Privacy Act, 2075 (2018). Exports and every access to student records are logged.

## 6. Database changes for Phase 2.5

1. Create `schools`, `school_domains`, `modules`, `plans`, `school_modules`.
2. Add `school_id` (foreign key, indexed, cascade on delete) to:
   - users (nullable for platform users)
   - settings, social_links, audit_logs
   - pages, homepage_sections, hero_slides, statistics, faqs
   - academic_programs, teacher_profiles, facilities, facility_images
   - news_categories, news_articles, notice_categories, notices
   - events, gallery_categories, gallery_albums, gallery_images
   - achievements, testimonials
3. Replace global unique indexes with per-school ones:
   - `(school_id, slug)` on all slugged tables
   - `(school_id, key)` on settings and homepage_sections
   - `(school_id, email)` on users
4. Composite indexes start with `school_id`, e.g. `(school_id, status, published_at)`.

There's no live data yet, so the existing migrations are edited directly rather than adding follow-up migrations.

## 7. Phase 2.5 (tenancy and modules): scope
- Tenancy core: `CurrentSchool`, `IdentifyTenant`, the `BelongsToSchool` trait, per-school uniqueness, cache and storage prefixes.
- Module registry, `ModuleManager`, the `module:` middleware, navigation and homepage filtering.
- Platform console (minimal): create a school (seeds its defaults and first admin), set its plan, switch modules on or off, suspend it, add and verify domains.
- Rework the Phase 1–2 code and tests for tenancy.
- Cross-tenant isolation tests for every existing model.
- Local development: `*.localhost` subdomains (`hvs.localhost:8000`), since browsers resolve them without editing the hosts file.

After this phase, the rest of the plan resumes: Phase 3 (school admin CMS), Phase 4 (inquiries), the API and push notifications, Phase 5 (SEO and optimisation), then a pilot, then the school management system modules.

## 8. Deployment (replaces 01-PLANNING §E)
- **Server:** VPS with 2 vCPU and 4 GB RAM to start (Hetzner, DigitalOcean or Vultr). Ubuntu 24.04 LTS, Nginx, PHP 8.4-FPM, MySQL 8.
- **Running the app:** Supervisor runs `queue:work`; cron runs `schedule:run` every minute.
- **Domains and SSL:** a wildcard certificate for subdomains; on-demand TLS for custom domains, restricted to verified domains.
- **Backups:** nightly MySQL dumps and `storage/` sent to off-site object storage (Backblaze B2 or S3), kept for 30 days, encrypted with `BACKUP_ENCRYPTION_KEY` before they leave the server (production never copies an unencrypted backup offsite; restore with `php artisan backup:decrypt`, see 02-SETUP). Per-school export on request (§11).
- **Releases:** zero-downtime deploys through Forge, Ploi or Envoyer. `migrate --force` runs once per release, because all schools share the database.
- **Monitoring:** uptime checks, error tracking (Sentry or Flare), disk and queue alerts.

## 9. Open questions (none block Phase 2.5)
1. Platform brand name and main domain.
2. Pricing and plans: which modules go in which plan.
3. Whether school management system modules sit on the same school subdomain (`/portal`) or on a separate `app.` host.
4. Which bulk SMS provider to use for the `messaging` module.

## 10. Phase 2.5: what was built, and differences from the plan above

**Built**
- Tenancy:
  - `app/Tenancy/*`: `CurrentSchool`, a fail-closed `SchoolScope` / `BelongsToSchool` on every school-owned model, and `UserScope`.
  - `HostResolver`, plus the `IdentifyTenant` middleware, which handles 301s to the primary domain and the 503 page for suspended schools.
- Module system:
  - `config/modules.php` and `ModuleManager`, which applies the plan, then per-school overrides, then dependencies. A plan with `all_modules` (Premium) includes every module in the catalogue, also ones added after the plan was made (`Plan::includesModule()`); the console shows "Includes every module" for it. Per-school overrides still win.
  - Route middleware `module:x`; navigation, footer, homepage and cross-links all filter on enabled modules.
- Platform console at `admin.{central_domain}`:
  - overview; list, search, create and edit schools;
  - module switches (plan / on / off);
  - custom domains: add, check DNS or mark verified, make primary, remove.
- `SchoolProvisioner`: a new school gets default settings, categories, homepage sections and draft core pages, plus its first admin.
- Commands: `platform:create-owner`; `schools:sync-defaults` (idempotent; run on deploy).
- `/internal/tls-check`: the "ask" endpoint for on-demand TLS.
- Per-school settings cache, cache keys and upload folders (`schools/{id}/…`); audit entries carry `school_id`.
- Tests: 126 passing, including isolation (listing, slug, settings, sessions, logins, cache, files), host routing, modules and console.

**Differences from §2–§6**
- **No `modules` table.** The catalogue lives in code (`config/modules.php`); only per-school overrides are stored (`school_modules`). This means one source of truth and nothing to sync on deploy.
- **Emails are unique across the whole platform** (not per school), so Laravel's password reset, which is keyed by email, stays correct. Revisit when parents and students arrive; they will probably sign in by phone number.
- **Not yet done:**
  - 2FA for platform owners;
  - automatic DNS re-checks (currently a manual "Check DNS" button);
  - storage quota enforcement (the quota is stored on the plan but not yet checked);
  - console screens for editing plans (plans are seeded, and editable in the database for now).

**Local URLs** (with `php artisan serve` on port 8000)
- Console: http://admin.localhost:8000
- Schools: http://hvs.localhost:8000 (Premium, demo content) and http://everest.localhost:8000 (Basic, trial)

## 11. Data lifecycle: exports, closing a school, privacy requests

Nepal's Individual Privacy Act 2075 applies, and most of the people in a school's data are minors. Three features cover a school's data from "give us everything" to "delete everything". Code: `app/Services/Privacy/*`, settings in `config/privacy.php`.

### Whole-school export ("Export all our data")
- **Who:** the school's admins (Website settings → *Your school's data*, after typing their password again) and platform staff (console → school → *Data export*). A read-only support session can neither ask for nor download one.
- **What:** one ZIP per request, built by the queued job `BuildSchoolDataExport` (runs `SchoolDataExporter::build()` as the school):
  - `tables/{table}.csv`: one CSV per school-owned table. The tables are discovered, not listed: every model using `BelongsToSchool`, plus the school_id tables without such a model (`SchoolTables::ALSO_EXPORTED`: `guardian_student`, `users`, `audit_logs`, `school_domains`, `school_modules`, `school_invoices`). `SchoolTablesTest` fails when a table with a `school_id` column is neither exported nor in `SchoolTables::NOT_EXPORTED` (with a reason), so a new module's table cannot be forgotten. CSVs come from `App\Support\Csv` (UTF-8 BOM, formula-injection safe) and are streamed with `lazyById`, so a big school is never loaded into memory.
  - `files/public/…` and `files/private/…`: everything under `schools/{id}/` on the public and private disks.
  - `manifest.json` (`generated_at`, school, requester, app version (`APP_VERSION`) and schema version (last migration), row counts per table, file counts and bytes, what is left out, and a description of every file) and `README.txt` (the same, in plain text).
- **Never included:** password and PIN hashes, two-factor secrets and recovery codes, remember-me and API tokens (any column matching `SchoolTables::SECRET_COLUMN_PATTERN`), gateway, SMS and mail credentials in `settings` (the `SECRET_KEYS` of `SmsSettings` and `FeeSettings` plus any key matching `SECRET_SETTING_PATTERN`), sessions and `support_sessions`, earlier exports.
- **Storage:** private disk, `exports/{school_id}/{id}-{random}.zip`, encrypted with `BACKUP_ENCRYPTION_KEY` (`BackupEncryptor`, `.zip.enc`) when the key is set, and decrypted on the fly for the download. Bookkeeping in `data_exports` (status pending → running → ready / failed → expired).
- **Download:** only by the person who asked, through a signed link that lasts `privacy.export_link_minutes` (15) and is made fresh each time the page is shown (`signed:relative`, so it works on every host of the school). The requester gets an email (`DataExportReady`, in their language) with a link to the page, never the file. The page refreshes itself while an export is being made. One export per school at a time.
- **Deleted** `DATA_EXPORT_KEEP_DAYS` (7) days after it is ready by `data:prune-exports` (daily 03:30), which also marks stuck exports failed and clears leftovers in `exports/tmp`.
- **Audit:** `school.data_export.requested` and `school.data_export.downloaded`: in the school's activity log when a school admin acts, in the platform log (school_id null) when platform staff do.
- **Big schools:** the job may run `DATA_EXPORT_TIMEOUT` (3600) seconds, longer than the default worker's 75. In production it runs on the `exports` queue connection (`DATA_EXPORT_QUEUE_CONNECTION=exports`, retry_after 3900) with its own worker (02-SETUP). An overlap lock drops a duplicate attempt.

### Closing a school (offboarding)
- **Console → school → Close school:** type the school's name exactly, choose the grace period (default `SCHOOL_CLOSE_GRACE_DAYS` = 30, 1–365) and an optional reason. `SchoolOffboarding::close()`:
  - sets `status = closed`, `closed_at`, `closed_by`, `close_reason`, `purge_after`;
  - the website, admin panel and API stop at once (`IdentifyTenant`: 410 "closed" page, API 503 with `school_status: closed`); the school disappears from the app's school directory; scheduled jobs skip it (`School::isAccessible()` is false);
  - signs everyone out: app tokens of staff, parents and students, staff browser sessions and remember-me tokens;
  - queues a final whole-school export for the person who closed it (kept 7 days like any export; platform staff can make another one during the grace period).
- The edit form cannot set or clear "closed". **Reopen school** (any time before the purge) sets the school active again and cancels the purge; people sign in again.
- **Purge:** `schools:purge-closed` (daily 04:00, `--dry-run` lists what would go, `--school=` limits it to one school and with `--dry-run` previews it even before its date) deletes, for each closed school whose `purge_after` has passed (`SchoolPurger`): every row with its `school_id`, children before parents (`SchoolTables::deletionOrder()`, worked out from the foreign keys, so `restrict` keys such as enrollments → sections never stop it), in chunks; its users with their app tokens, sessions and password-reset rows; domains, module overrides, platform invoices and exports; cached settings, modules, hosts and other `school:{id}:` keys; its folders on both disks; then the school row itself. It is safe to run again after an interruption.
- **What survives:** a `purged_schools` row (former id, name, subdomain, closed_at, closed_by, reason, purged_at, rows deleted per table, files per disk) and a platform audit entry `school.purged` with counts only. Platform audit entries about the school (school_id null) are kept.

