# Public API v1 (for the mobile app)

Read-only school content plus the two public forms. No login, no API keys. Everything here is already public on the school's website.

## Finding a school
The shared app starts with a school picker:

```
GET https://admin.{platform-domain}/api/v1/schools?q=everest
```
```json
{"data": [{"code": "everest", "name": "Everest Academy",
           "website_url": "https://everest.edu.np/", "api_url": "https://everest.edu.np/api/v1"}]}
```
It lists up to 50 schools that have the **Public API & mobile app** module switched on. Store `api_url` and use it for every other call. A white-label app for one school hard-codes its `api_url` instead.

The API answers on all of a school's hosts (its subdomain and its custom domains) and never redirects. Links inside responses (`web_url`, image URLs) always use the school's primary domain.

## Conventions
- **Format:** send `Accept: application/json`. Responses are JSON and wrap their content in `data`.
- **Errors:** `{"message": "..."}` with these statuses:
  - `404`: not found, the section is switched off for this school, or the API module is off;
  - `422`: validation failed, with errors listed under `errors.{field}`;
  - `429`: rate limited (check the `Retry-After` header);
  - `503`: the school is suspended.
- **Dates:** every date is an object, so the app never converts to Bikram Sambat itself:
  ```json
  {"iso": "2026-11-17", "ad": "17 Nov 2026", "bs": "1 Mangsir 2083",
   "bs_ne": "०१ मंसिर २०८३", "display": "17 Nov 2026 (1 Mangsir 2083 BS)"}
  ```
  `display` follows the school's AD/BS setting. Event times are full ISO 8601 with the Nepal offset, e.g. `2026-12-01T10:00:00+05:45`.
- **Lists:** paginated with `?page=N&per_page=1..50` (default 15). Responses include `links` and `meta` (`current_page`, `last_page`, `total`).
- **Content:** detail endpoints add `content_html`. It is cleaned on the server, so it's safe to render with an HTML widget, such as `flutter_html` or a WebView.
- **Rate limits:** 120 requests a minute per device IP and school. Form endpoints allow 3 a minute and 30 a day.

## Endpoints (relative to `api_url`)
| Method | Path | Notes |
|---|---|---|
| GET | `/school` | Name (and `name_ne`), logo, colours, contact, social links, `modules` (sections switched on: hide the others in the app) |
| GET | `/home` | Home screen in one call: 5 current notices, 5 news, 3 upcoming events |
| GET | `/notices` | `?category=slug&q=search&archived=1`. Includes `categories` for filter chips. Pinned first |
| GET | `/notices/{slug}` | Adds `content_html`; `attachment_url` for the PDF |
| GET | `/news` | `?category=slug&q=search`. Includes `categories` |
| GET | `/news/{slug}` | Adds `content_html` |
| GET | `/events` | Upcoming events; `?show=past` for past events |
| GET | `/events/{slug}` | Adds `content_html` and linked photo `albums` |
| GET | `/gallery` | Albums, `?category=slug`. Includes `categories` |
| GET | `/gallery/{slug}` | `items`: `type` image/video, `url`, `thumb_url`, `embed_url` (YouTube/Vimeo), `caption` |
| POST | `/admission-inquiries` | `guardian_name`, `student_name`, `phone`, `applying_grade`, `consent: true`, plus optional `email`, `previous_school`, `message`. Returns `201 {"data": {"reference": "ADM-2083-0001", "message": "..."}}` |
| POST | `/contact` | `name`, `subject`, `message` (10+ characters), and `phone` or `email`. Returns `201` with a reference |
| GET | `/notifications` | Sent school-wide app notifications (inbox): `title`, `body`, `link_url`, `image_url`, `type`, `slug`. Needs the Push module |

Phone numbers must be Nepali (mobile 96/97/98 plus 8 digits, or a landline with its area code); `+977`, spaces and dashes are accepted. Forms sent from the app go to the same admin inbox and emails as forms sent from the website.

A section whose module is switched off returns `404`. For example, `/gallery` returns 404 if the school has no Gallery module; read `school.modules` to build the menu.

## Signing in (mobile portal)
Parents and staff never have to say which school: the account decides it. Students pick their school first, because admission numbers repeat across schools (every school has a `2083-0001`).

**`POST {platform}/api/v1/auth/login`** on the platform host (`admin.{central_domain}`; the app's `PLATFORM_API_URL`):
- body `{"login": "...", "secret": "...", "device": "optional label", "school": "optional school code", "code": "authenticator code"}`
- `school` is the `code` from `GET /schools` (the school's subdomain, any case). **Required** when `login` is an admission number; optional otherwise. When it is sent, only that school's accounts are checked, whatever the login type.
- parents: phone number + 6-digit app PIN (issued by the school on the student page, or in bulk with Import guardians)
- students: admission number + PIN + `school` (PIN issued on the student page, usually grades 9–12)
- staff: email **or their sign-in mobile number** + their web password (school admins, teachers, accountants; editors have no app access). The number is the one the school saved on their account (Users), the same one they can sign in to the website with; staff without an email use it.
- staff with two-factor sign-in on: also `code` (the 6-digit authenticator code, or a recovery code). Without it → `422` on `errors.code` ("Enter the 6-digit code from your authenticator app."); a wrong or already-used code → `422` on `errors.code` and counts towards the lockout. Ask for the code and send the same request again with it. Recovery codes look like `ab3d9-x7k2p` (case and spaces ignored). These responses also carry `reason`: `two_factor_required` or `two_factor_invalid`.
- staff with a temporary password (set by an admin or the console): `422` on `errors.login` ("Set a new password on the school website first, then sign in to the app.") until they change it on the website; also `reason: password_change_required` and `website_url` (the school's sign-in page, where they set the new password)
- How `login` is read: contains `@` → email. A Nepali mobile number (`98…`, `97…`, `96…`), or a landline written with its leading `0` or `+977`, → phone. Anything else is an admission number, including `2083-0001` and other 8–9 digit numbers without a leading `0` (they would otherwise read as a landline).
- A phone is checked against parents (app PIN) **and** active staff whose sign-in number it is (password; mobile numbers only, not landlines). Staff signing in by number follow every staff rule above: the authenticator `code`, the temporary-password refusal, the lockout. A parent who also works at the school and uses the same secret for both gets both accounts.
- `200 {"data": {"accounts": [{"token", "role", "name", "subtitle", "school": {"code", "name", "api_url"}}]}}` — one account per school and role; several means "choose an account". At most 5 accounts are checked per sign-in (parents first, then staff); someone with more sends `school`.
- `422` with `errors.school` ("Choose your school to sign in with an admission number.", translated with `Accept-Language: ne`) when an admission number comes without `school`
- `422` wrong details (one generic message on `errors.login`; also for an unknown `school` code), `429` locked: 5 failures per account+IP (15 min), 15 per account from any IP (1 hour). The account is the normalised phone (`980 1234567` and `+977-9801234567` count as one), the lower-cased email, or school + admission number.

Send `Authorization: Bearer {token}` to that account's own `api_url`; a token is refused (401) on any other school. Tokens last 90 days. Roles: `guardian`, `student`, `teacher`, `admin`, `accountant`. The school's **portal** module must be on (otherwise sign-in fails and portal endpoints return 404). `POST /auth/logout` revokes the token.

### Portal endpoints (signed in, relative to `api_url`)
Parents pass `?student={id}` to choose a child (default: the first); another family's child is a 403. A student is always themselves. Each section also needs its module (404 if off).

| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/me` | all | `role`, `features` (modules the app may show), `weekly_off_days`, `children` with `push_topic` and `section_push_topic` |
| GET | `/portal/overview` | all | today (BS date, `is_day_off`), routine, homework; admin `stats`; staff `staff_push_topic` |
| GET | `/portal/attendance` | family | `?month=2083-08` (BS). Summary counts + `percent`, and each day's status/holiday |
| GET | `/portal/fees` | family | dues (paisa + formatted, `is_overdue`, fines), `advance` + `advance_formatted` (paid ahead, held for later invoices), recent payments with `method` (incl. `qr`), `is_pending`, `is_test` (sandbox receipt, not real money), `excess` (paisa kept as advance) and `pdf_url`, `pay_url` (30-min signed link to the school's eSewa/Khalti page) |
| GET | `/portal/results` | family | published terms only: GPA, grade, rank, subjects (only those the child takes), `withheld` + `missing_electives` (elective not chosen: no GPA, grade `–`), `pdf_url` (report card). See docs/07-EXAMS.md |
| GET | `/portal/transport` · `/portal/library` · `/portal/hostel` · `/portal/outpasses` | family | bus/stop/driver; borrowed books and fines; bed and warden; gate passes |
| GET | `/portal/calendar` | all | `?month=` (BS): holidays, weekly days off, events |
| GET | `/portal/notices` | all | everyone's notices plus those for the child's class/section (staff: their sections) |
| GET | `/portal/notifications` | all | inbox incl. class messages |
| GET/POST | `/portal/leave` | parents, staff | list; request `{from_date, to_date, reason}` (Y-m-d). `POST /portal/leave/{id}/cancel`, `POST /portal/leave/{id}/decision {decision: approve\|reject, note}` (class teacher/admin) |
| GET/POST | `/portal/messages` | parents, teachers | conversations; start `{student, body}` (parent → class teacher) or `{student, guardian, body}` (teacher). `GET/POST /portal/messages/{id}` read/reply |
| GET/PUT | `/portal/roll-call[/{section}]` | teacher, admin | today's sections; register; save `{date, attendance: {enrollment_id: {status}}}` → `alerted` (parents pushed) |
| GET/PUT | `/portal/marks` | teacher, admin | `/portal/marks/options`; sheet `?term&section&subject` (an `elective` lists only the students who take it); save `{term, section, subject, marks: {enrollment_id: {theory, practical, absent}}}` |
| GET/POST | `/homework` | all (scoped) | list (own classes only); `GET /homework/options` + `POST /homework {section_id, subject_id, title, description, due_on}` for staff |
| GET | `/timetable` | all (scoped) | `?section_id=` within the user's own sections |
| GET | `/portal/payslips` | staff | own payslips (last 24), every figure from the payslip itself (as on its PDF), not the salary structure: `basic`, `allowances`, `deductions`, `net`, `gross`, `breakdown` (label → amount, deductions "- रु …"), `lines` (`key`, `label`, `type` earning\|deduction, `amount` paisa, `amount_formatted`), `school_ssf`, `tds_adjusted`, `status`, `paid_bs`, `pdf_url`. Top-level `breakdown`: the latest payslip's lines (older apps show it under every payslip) |
| GET | `/portal/accounts` | accountant, admin | collections today/this month, outstanding, approvals waiting, dues by class, recent receipts |
| GET | `/portal/accounts/defaulters` | accountant, admin | overdue students, biggest due first. `?q=` (name or admission no), `?class=`, `?page=` (50 per page). `total` and `count` cover every match; `students` is this page; `page`, `last_page`, `per_page` |

## Versioning
`/api/v1` changes only by adding things: new fields or endpoints. Breaking changes will go to `/api/v2`, with v1 kept running until old app versions are gone.

## Where it lives in the code
- Routes: `routes/api.php` (per school) and `routes/api-platform.php` (directory).
- Controllers: `app/Http/Controllers/Api/V1`.
- JSON shapes: `app/Http/Resources/V1` (`ApiDate` holds the date format).
- Form requests: `app/Http/Requests/Api`. They reuse the website's rules without its browser-only spam checks.
- Tests: `tests/Feature/Api`.

## Push notifications
Delivery uses Firebase Cloud Messaging **topics**, so the platform stores no device tokens or data about families. `GET /school` returns the topics when the school has the Push notifications module on:
```json
"push": {"topics": {"notices": "school-12-notices", "news": "school-12-news",
                    "events": "school-12-events", "announcements": "school-12-announcements"}}
```
(`push` is `null` when the module is off.)

**In the app:**
- Subscribe to every topic with `FirebaseMessaging.instance.subscribeToTopic(...)`. Users may turn notices, news and events off in the app's settings. Keep `announcements` always on, because schools use it for closures and emergencies.
- Unsubscribe when the user switches school.
- Use the Android notification channel `school_updates`.

**Message `data`** (all values are strings):
- always: `school` (id) and `channel`;
- for content: `type` (notice/news/event), `slug`, `api_url`, `web_url` — use `api_url` to open the right screen;
- for announcements: `type`=announcement, `id`, and `url` when the school added a link (open it on tap). Announcements may carry an image (shown by the OS).

**Private topics** (keyed hashes, only handed to signed-in users by `/me` and `/portal/overview`):
- `school-{id}-student-{id}-{hash}` (`children[].push_topic`): absence alerts, leave decisions, fee reminders for that child (`type` attendance/leave/fees)
- `school-{id}-guardian-{id}-{hash}` (`guardian_push_topic` in `/portal/overview`): new teacher messages for that parent only (`type` message)
- `school-{id}-section-{id}-{hash}` (`children[].section_push_topic`): announcements sent to that class/section
- `school-{id}-user-{id}-{hash}` (`staff_push_topic`): staff — new parent messages

**Private topic names change.** FCM cannot unsubscribe a phone from the server, so when access is taken away the server renames the topic instead (a version inside the hash, `push_topic_version` on students, guardians and staff accounts) and sends to the new name only. A phone that kept the old name (a former guardian, a signed-out phone, a modified app) stops getting the alerts.
- A child's topic is renamed when a guardian is unlinked from the child, when a parent's app PIN is reset or removed (all their children's topics), when the student's own app PIN is reset or removed, and when the student leaves, graduates or transfers. A parent's own topic is renamed when their PIN is reset or removed. Giving someone their first PIN, or editing guardians without removing one, renames nothing.
- A staff member's topic (`staff_push_topic`) is renamed when their account is switched off or given another role (Users), and when their staff record is marked "Left" or deleted. The app gets the new name from `/portal/overview`.
- Section topics are never renamed: they carry only class-wide announcements, and renaming would make the whole class miss them.
- **In the app:** never cache topic names for long. On every `/me` or `/portal/overview` load, subscribe to the topics it returns and unsubscribe from private topics it no longer returns (the app does this after each `/portal/overview` load: `PortalShell` → `AppState.setChildTopics` → `syncPush`). Until the app next loads one of them after a rename, that phone misses the child's alerts.

## PDFs
Receipts and report cards are 30-minute signed web links (`/documents/receipt/{id}`, `/documents/report-card/{enrollment}/{term}`) so the phone's browser can open them without the token. These links, the `/media/...` photo links and the ID card `qr_url` are accepted on every host of the school (subdomain and verified custom domains), so they keep working when the website redirects the subdomain to the school's primary domain; open them as given and follow redirects. A link that is unsigned, edited or expired gets `403`, whether or not the record it names exists (the signature is checked before the record is looked up).

## Not built yet
- **Caching:** ETag / `If-None-Match` support for cheaper refreshes on slow mobile data.
- **Other sections:** facilities, programmes, team and pages are not exposed yet.
