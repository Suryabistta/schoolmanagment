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
- staff: email **or their sign-in mobile number** + their web password (school admins, teachers, accountants, content editors). The number is the one the school saved on their account (Users), the same one they can sign in to the website with; staff without an email use it.
- staff with two-factor sign-in on: also `code` (the 6-digit authenticator code, or a recovery code). Without it → `422` on `errors.code` ("Enter the 6-digit code from your authenticator app."); a wrong or already-used code → `422` on `errors.code` and counts towards the lockout. Ask for the code and send the same request again with it. Recovery codes look like `ab3d9-x7k2p` (case and spaces ignored). These responses also carry `reason`: `two_factor_required` or `two_factor_invalid`.
- staff with a temporary password (set by an admin or the console): `422` on `errors.login` ("Set a new password on the school website first, then sign in to the app.") until they change it on the website; also `reason: password_change_required` and `website_url` (the school's sign-in page, where they set the new password)
- How `login` is read: contains `@` → email. A Nepali mobile number (`98…`, `97…`, `96…`), or a landline written with its leading `0` or `+977`, → phone. Anything else is an admission number, including `2083-0001` and other 8–9 digit numbers without a leading `0` (they would otherwise read as a landline).
- A phone is checked against parents (app PIN) **and** active staff whose sign-in number it is (password; mobile numbers only, not landlines). Staff signing in by number follow every staff rule above: the authenticator `code`, the temporary-password refusal, the lockout. A parent who also works at the school and uses the same secret for both gets both accounts.
- `200 {"data": {"accounts": [{"token", "role", "name", "subtitle", "school": {"code", "name", "api_url"}}]}}` — one account per school and role; several means "choose an account". At most 5 accounts are checked per sign-in (parents first, then staff); someone with more sends `school`.
- `422` with `errors.school` ("Choose your school to sign in with an admission number.", translated with `Accept-Language: ne`) when an admission number comes without `school`
- `422` wrong details (one generic message on `errors.login`; also for an unknown `school` code), `429` locked: 5 failures per account+IP (15 min), 15 per account from any IP (1 hour). The account is the normalised phone (`980 1234567` and `+977-9801234567` count as one), the lower-cased email, or school + admission number.

Send `Authorization: Bearer {token}` to that account's own `api_url`; a token is refused (401) on any other school. Tokens last 90 days. Roles: `guardian`, `student`, `teacher`, `admin`, `accountant`, `editor` (content editor: notices and the website's inquiries; no student or staff data). The school's **portal** module must be on (otherwise sign-in fails and portal endpoints return 404). `POST /auth/logout` revokes the token.

### Portal endpoints (signed in, relative to `api_url`)
Parents pass `?student={id}` to choose a child (default: the first); another family's child is a 403. A student is always themselves. Each section also needs its module (404 if off).

**School feature switches.** Inside its modules a school turns some features on or off itself (Admin → Settings → App & features; `App\Services\SchoolFeatures`, settings `feature_*` = `'1'`/`'0'`, changes audited as `settings.features_updated`). A switch counts only while its modules are on. `features` (in `/me` and `/portal/overview`) lists the ones that are on next to the modules, and the app hides the rest. Off = 404 "This school does not use this feature." on the endpoints below; nothing saved is deleted:

| `features` key | Module(s) | Default | Off turns off |
|---|---|---|---|
| `leave` | attendance | on | `POST /portal/leave` and `…/{id}/cancel`. The list and `…/decision` keep working, so requests already waiting are decided; the list's `can_request` is false (also always for students). Leave alerts to staff stop. The web Leave pages stay |
| `homework_submissions` | homework | on | the family's `GET/POST /portal/homework/{id}/submission`. Teachers keep `…/submissions` and `…/seen` for photos already sent; the overview's `recent_homework` gives teachers `submissions` (count) so the app still offers those |
| `staff_checkin` | attendance + staff | **off** (the office opts in: it changes how staff attendance is recorded) | `GET/POST /portal/check-in`, `POST /portal/check-out`. `/portal/admin/staff-attendance` keeps working (it shows the office's marks too) |
| `event_replies` | events | on | all of `/portal/events*`. Replies already given stay on the event's web page (Replies from parents) |
| — (`feature_staff_alerts`) | push | on | every staff alert (`StaffAlerts`: inquiry, deposit, leave); checked again when the queue worker sends |

| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/me` | all | `role`, `features` (modules the app may show; `chat` = parent–teacher messages, `meetings`, `permission_slips` are modules of their own; plus the school's switches `leave`, `homework_submissions`, `staff_checkin`, `event_replies`, above), `weekly_off_days`, `children` with `push_topic` and `section_push_topic` |
| GET | `/portal/overview` | all | today (BS date, `is_day_off`), routine, homework; admin `stats` (none for editors); `unread_messages` (0 without the chat module); staff `staff_push_topic` and `can_send_sms` (messaging module on and the `send-sms` gate: admins, class teachers); parents and students: `today_attendance`, `attendance_month` (this BS month: `month`, `days`, counts, `percent`), `fees_due`, `next_exam` |
| GET | `/portal/attendance` | family | `?month=2083-08` (BS). Summary counts + `percent`, and each day's status/holiday |
| GET | `/portal/fees` | family | dues (paisa + formatted, `is_overdue`, fines), `advance` + `advance_formatted` (paid ahead, held for later invoices), recent payments with `method` (incl. `qr`), `is_pending`, `is_test` (sandbox receipt, not real money), `excess` (paisa kept as advance) and `pdf_url`, `pay_url` (30-min signed link to the school's eSewa/Khalti page) |
| GET | `/portal/results` | family | published terms only: GPA, grade, rank, subjects (only those the child takes), `withheld` + `missing_electives` (elective not chosen: no GPA, grade `–`), `pdf_url` (report card). See docs/07-EXAMS.md |
| GET | `/portal/transport` · `/portal/library` · `/portal/hostel` · `/portal/outpasses` | family | bus/stop/driver; borrowed books and fines; bed and warden; gate passes |
| GET | `/portal/calendar` | all | `?month=` (BS): holidays, weekly days off, events |
| GET | `/portal/notices` | all | everyone's notices plus those for the child's class/section (staff: their sections) |
| GET | `/portal/notifications` | all | inbox incl. class messages |
| GET/POST | `/portal/leave` | parents, staff | list (`mine`, `to_review`, `can_request`); request `{from_date, to_date, reason}` (Y-m-d; `leave` switch). `POST /portal/leave/{id}/cancel`, `POST /portal/leave/{id}/decision {decision: approve\|reject, note}` (class teacher/admin) |
| GET/POST | `/portal/messages` | parents, teachers (chat module) | conversations; start `{student, body}` (parent → class teacher) or `{student, guardian, body}` (teacher). `GET/POST /portal/messages/{id}` read/reply; `GET /portal/messages/contacts` (teachers: their students' parents). Off with the chat module (404s, no message pushes, chat photo links 404) |
| GET/PUT | `/portal/roll-call[/{section}]` | teacher, admin | today's sections; register; save `{date, attendance: {enrollment_id: {status}}}` → `alerted` (parents pushed) |
| GET/PUT | `/portal/marks` | teacher, admin | `/portal/marks/options`; sheet `?term&section&subject` (an `elective` lists only the students who take it); save `{term, section, subject, marks: {enrollment_id: {theory, practical, absent}}}` |
| GET/POST | `/homework` | all (scoped) | list (own classes only; family: `submission_status` not_submitted\|submitted\|seen and `teacher_comment`); `GET /homework/options` + `POST /homework {section_id, subject_id, title, description, due_on}` for staff |
| GET/POST | `/portal/homework/{id}/submission` | family (the child's own class; `homework_submissions` switch) | photos of finished homework: `status`, `can_submit` (until the teacher has seen it), `max_photos`, `submission` (`photos` signed links, `note`, `submitted_bs`, `submitted_by` guardian\|student, `is_late`, `seen`, `seen_bs`, `seen_by`, `teacher_comment`). `POST` multipart `photos[]` (1–3 JPG/PNG/WebP, ≤ 5 MB each) + `note` (≤ 500): 201 new, 200 replaced, 422 once seen. Photos are re-encoded and kept on the private disk |
| GET/POST | `/portal/homework/{id}/submissions` · `/portal/homework-submissions/{id}/seen` | teacher (sections the Roster gives them), admin | `counts` (`class_size`, `submitted`, `seen`, `not_submitted`), `submissions` by roll (with `student`), `not_submitted` students. `POST …/seen {comment}` (≤ 500) marks it seen (audited as `homework.submission_seen`) |
| GET/POST | `/portal/check-in` · `/portal/check-out` | staff with a linked staff record (attendance + staff modules, `staff_checkin` switch) | today's `status`, `check_in`/`check_out` (HH:MM, server time; no location), `holiday`, `by_office` (the office marked the day; its mark wins), `can_check_in`, `can_check_out`, `linked`, `day_starts_at`, `late_after` (settings: start time + grace minutes). `POST` checks in (201; present, or late after `late_after`; again = 200, unchanged) or out; 422 on a holiday/day off, when the office has marked the day, or when not linked |
| GET | `/timetable` | all (scoped) | `?section_id=` within the user's own sections |
| GET | `/portal/payslips` | staff | own payslips (last 24), every figure from the payslip itself (as on its PDF), not the salary structure: `basic`, `allowances`, `deductions`, `net`, `gross`, `breakdown` (label → amount, deductions "- रु …"), `lines` (`key`, `label`, `type` earning\|deduction, `amount` paisa, `amount_formatted`), `school_ssf`, `tds_adjusted`, `status`, `paid_bs`, `pdf_url`. Top-level `breakdown`: the latest payslip's lines (older apps show it under every payslip) |
| GET | `/portal/accounts` | accountant, admin | collections today/this month, outstanding, approvals waiting, dues by class, recent receipts |
| GET | `/portal/accounts/defaulters` | accountant, admin | overdue students, biggest due first. `?q=` (name or admission no), `?class=`, `?page=` (50 per page). `total` and `count` cover every match; `students` is this page; `page`, `last_page`, `per_page` |
| GET | `/portal/accounts/collect/{student}` | accountant, admin | what the student owes if paid today, for collection: `student` (`name`, `class`, `admission_no`), `total_due`, `fines` (late fines in it), `advance` (paisa + `_formatted`), `dues` (oldest first: `period`, `due`, `fine`, `is_overdue`, `is_library_fine`), `pending` (receipts waiting for approval: money already handed in), `methods` (`value` cash\|qr\|bank\|cheque, `label`, `needs_reference`, `needs_approval` for this user), `cash_handed_over` (this user's cash for today is handed over: no more cash; never for school admins), `can_waive_fine` (school admins) |
| POST | `/portal/accounts/collect/{student}` | accountant, admin | record money received today through the web counter's rules: `{request_id (UUID made by the app), amount ("1500.50"), method, reference (all but cash), tendered (cash), keep_advance, waive_fine (admins)}`. `201` the receipt: `id`, `receipt_no`, `amount`, `method_label`, `approval` (`pending` for a bank deposit/cheque/QR an admin must approve, per fee settings), `paid_bs`, `change`, `advance_kept`, `student`, `pdf_url` (30-min signed PDF). The same `request_id` again answers `200` with that receipt (`replayed: true`), never a second one; `409` if it was another collector's or student's. `422` errors: `amount`, `reference`, `tendered`, `method` (cash day handed over), `keep_advance` (amount above the dues not confirmed) |
| GET | `/portal/admin/home` | admin | the web dashboard's figures: `students`, `attendance` (today, `trend`), `fees` and `dues` (formatted rupees; null without the fees module), `attendance_trend`, `fee_trend` (rupees per day, 30 days), `attention` (`key`, `label`, `count`; zero counts kept), `modules` (admin areas outside the portal `features`: `staff`, `admissions`, when on). A figure is null when its module is off |
| GET | `/portal/admin/students` | admin, teacher (own sections), accountant (read-only; parents' details and date of birth only for admins, dues only with manage-fees) | active students by name, 30 per page. `?q=` (name or admission no), `?section=`, `?page=`; `page`, `last_page`, `total`, `sections` (for filter chips). `photo_url` is a signed link |
| GET | `/portal/admin/students/{id}` | admin, teacher (own sections), accountant | any status: details, `guardians` (`relation` label, `is_primary`), this year's `attendance` (`days`, counts, `percent`, null before the first day), `fees` (`due`, `overdue`, `invoices`). Writes the `student.viewed` audit entry, like the web profile |
| GET | `/portal/admin/staff` | admin | staff who have not left, by name (max 300). `?q=` name, designation, department or phone |
| GET | `/portal/admin/attendance` | admin | `?date=` (Y-m-d, default today; a future day is a 422): `holiday`, `totals` (`percent` = (present + late) / marked, null when nothing is marked) and each section with active students |
| GET | `/portal/admin/staff-attendance` | admin (attendance + staff modules) | `?date=` (Y-m-d, default today; future = 422): `holiday`, `day_starts_at`, `late_after`, `totals` (`staff`, `checked_in` = present + late, `late`, `on_leave` (marked, approved leave or staff status), `absent`, `not_yet`) and each active staff member's `state`, `check_in`, `check_out`, `source` (app\|web) |
| GET/PUT | `/portal/admin/inquiries` | admin, editor (`manage-content` + the inquiry policy) | `?type=admission\|contact` (required; admission needs the admissions module), `?status=open` (default: not closed) `\|all\|new\|contacted\|under_review\|closed`, `?page=` (25 per page, newest first); `counts` by status. `PUT /portal/admin/inquiries/{type}/{id} {status, admin_notes}` → the updated item (audited as `{type}_inquiry.updated`) |
| GET/POST | `/portal/admin/notice-options` · `/portal/admin/notices` | admin, editor (`manage-content`) | options: `categories`, `audiences` (`value` `class:ID`\|`section:ID`, `label`). `POST /portal/admin/notices {title, description, category_id, audience, is_pinned, expires_at}` publishes now (`201 {id, slug, title}`); `description` is plain text (escaped; blank lines → paragraphs); no `audience` = everyone |
| GET | `/portal/sms/options` | admin, class teacher (`send-sms`; messaging module) | the web composer's groups (docs/13-SMS.md) without typed-in numbers: `targets` (`value` all_guardians\|class\|sections\|all_staff — class teachers only `sections` — and `recipients`: numbers reached after removing repeats, null when it depends on the choice), `classes` with `recipients` and `sections` (`id`, `name`, `label`, `recipients`; class teachers: their own only), `purposes`, `max_length` (500), `gateway_ready`, `test_mode`, `allowance` (`left`, `limit` today), `balance` (null: no gateway reports it yet), `parts` (GSM-7 160/153, Unicode 70/67 and the GSM-7 character tables, for a live counter) |
| POST | `/portal/sms/estimate` · `/portal/sms` | admin, class teacher | estimate `{target, class_id?, section_ids?, message}` → `recipients`, `duplicates`, `invalid`, `encoding`, `length`, `segments`, `credits`, `allowance`, `can_send`; nothing is queued. Send: the same plus `purpose?` (default announcement) and `expected_recipients`, `expected_credits` from the estimate → `201 {batch_id, queued, duplicates, invalid, credits}`, queued for the worker and audited as `sms.broadcast_queued` like the web; a changed count, a group with no mobile number, no gateway or a passed daily limit is a 422. Both share the web's per-person limit (20 a minute) |
| GET | `/portal/sms/history` | admin, class teacher | the last 20 broadcasts (the school's for admins, a class teacher's own): `message`, `purpose`, `sent_by` (admins), `created_at`, `created_bs`, `recipients`, `sent`, `pending`, `failed`, `invalid`, `segments`, `credits` |
| GET/POST | `/portal/meetings` | parents, teacher (own), admin (meetings module) | parent–teacher meetings. Parents: upcoming meetings for their children's sections, each with `free_slots` and `children` (`student_id`, `name`, `booking` {`id`, `time`, `ends`, `can_cancel`} or null); staff: teacher's own (admins all), upcoming then the last 14 days, with `booked` and `total_slots`. `cancel_hours` (2). `GET /portal/meetings/options` (teacher, admin): `sections`, `teachers` (admins only), `slot_minutes`. `POST {date (Y-m-d), start, end (H:i), slot_minutes (5–60, ≤ 96 slots), sections: [ids], location?, title?}` (admins also `teacher`; teachers only their own sections) → 201, pushes to each section's parents, audited `parent_meeting.created`; a clash with the teacher's other meeting is a 422 |
| GET/POST | `/portal/meetings/{id}` · `/portal/meetings/{id}/book` · `/portal/meetings/bookings/{id}/cancel` | parents; teacher (own), admin (meetings module) | parents: `slots` (`time`, `ends`, `free`, `past`, `mine` = their child's id), never who else booked; teacher/admin: each slot's `booking` (`student`, `class`, `roll_no`, `guardian`, `phone` only with view-student-details = admins). Book `{student, slot: "H:i"}` → 201: one slot per child per meeting, a taken slot is a 422 (unique keys, in a transaction). Cancel until 2 hours before the slot (then 422). The evening before, `meetings:send-reminders` (17:00; schools with the meetings and push modules) pushes each booking's time to the child's topic |
| GET/PUT | `/portal/events` · `/portal/events/{slug}` · `PUT /portal/events/{slug}/reply` | parents, admin (events module, `event_replies` switch) | event replies. Each event: `slug`, `title`, `starts_at`, `date_bs`, `time`, `location`, `is_cancelled`, `can_reply`, `my_reply` (parents: {`response`, `attending`}), `counts` (admins: `going`, `maybe`, `not_going`, `attending` = people coming with Going, `replies`). Parents: upcoming; admins: also the last 30 days, and `replies` (who answered) on one event. Reply `{response: going\|maybe\|not_going, attending?: 1–10}`: one per parent account, changing it replaces it; cancelled or finished events are a 422. `/portal/calendar` events carry the parent's `my_reply` too |
| GET/POST | `/portal/slips` · `/portal/slips/{id}` · `POST /portal/slips/{id}/respond` | parents, admin (permission_slips module) | permission slips. Parents: slips for their children (open first, closed ones 14 days), each with `children` (`decision` allow\|decline\|null, `note`, `answered_by`, `answered_bs`). Admins: latest 30 with `counts` (`students`, `allowed`, `declined`, `waiting`); one slip adds `sections` (`id`, `name`, `counts`, `students`: every student of the audience with `roll_no` and their answer). `GET /portal/slips/options` → `audiences`. `POST {title, details?, audience? (class:ID\|section:ID), due_on, requires_response?}` → 201, pushed to the audience, audited `permission_slip.created`. Respond `{student, decision, note?}` until the end of `due_on` (then 422); a child the slip is not for is a 403 |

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
- `school-{id}-user-{id}-{hash}` (`staff_push_topic`): staff — new parent messages (`type` message), and alerts for what they must act on (`App\Services\Push\StaffAlerts`, sent by the queue worker, never to the person who caused it, not kept in the inbox): a new admission inquiry or contact message to admins and editors (`type` inquiry, `inquiry_type` admission\|contact, `id`), a fee receipt waiting for approval to admins (`type` deposit, `id` = payment), a new leave request to whoever may decide it — the class teacher and admins, or admins for staff leave (`type` leave, `id`; a family's leave decision has `student` instead). These carry `school` too. None go out while the school has "Alerts to staff" switched off, and no leave alerts while leave requests from the app are off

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
