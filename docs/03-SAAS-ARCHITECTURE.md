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

- **Support access** ("Open admin as support" in the console): a one-time, 2-minute link signs the platform owner in to the school's admin as its first active school admin. The session is read-only (only page views; saving anything is refused), ends by itself after 30 minutes, and every activity-log entry written meanwhile names the platform user (`audit_logs.support_user_id`, shown as "via platform support (name)" to the school and in the console), including the start and the end.
- **Two-factor sign-in** (TOTP authenticator app, with 8 single-use recovery codes): required for platform users, optional for school users (My account).
- The same email address can belong to different schools: `unique(school_id, email)`.
- A login is tied to the school being visited: signing in at school A's admin never authenticates you at school B.
- Permissions are module-aware. A user can do X only if their role allows it **and** the module is enabled for the school.

## 4. Module system

### Data
```
modules          (key PK, name, group, is_core, depends_on json)       — defined in code, synced on deploy
plans            (id, name, price_npr, billing_cycle, modules json)
schools          (id, name, subdomain unique, status[active|suspended|trial], plan_id, trial_ends_at, …)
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
| `messaging` | Bulk SMS (Sparrow SMS / Aakash SMS) and in-app messages | — |
| `portal` | Parent and student logins (app and web) | students |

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
- **Backups:** nightly MySQL dumps and `storage/` sent to off-site object storage (Backblaze B2 or S3), kept for 30 days, encrypted with `BACKUP_ENCRYPTION_KEY` before they leave the server (production never copies an unencrypted backup offsite; restore with `php artisan backup:decrypt`, see 02-SETUP). Per-school export on request.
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
  - `config/modules.php` and `ModuleManager`, which applies the plan, then per-school overrides, then dependencies.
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
