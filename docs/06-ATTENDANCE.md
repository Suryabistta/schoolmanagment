# Attendance

Daily student attendance per section, a school holiday calendar, a monthly Bikram Sambat register with CSV export, a summary on the student profile, and simple daily staff attendance. It builds on the school management foundation (docs/05-SCHOOL-MANAGEMENT.md) and uses the Roster to decide who sees which section.

## Module
`attendance` in `config/modules.php`. It depends on `students`. Routes are in `routes/admin/attendance.php` behind `module:attendance`. Staff attendance also needs the `staff` module. The sidebar entries (Attendance, Leave requests) are in the "Attendance" group.

## Data model
```
holidays             date, title                       unique (school, date)
student_attendances  enrollment_id, section_id, academic_year_id, date,
                     status (present|absent|late|leave), remark, marked_by
                     unique (enrollment, date)
staff_attendances    staff_id, date, status, remark, marked_by,
                     check_in_at, check_out_at, source (web|app)   unique (staff, date)
```
All three tables are school-owned (`BelongsToSchool`). Dates are stored in AD and shown in BS. Student attendance references the **enrollment**, so it stays with the right year and class after a promotion.

## Rules (`App\Services\Attendance\AttendanceService`)
- **Weekly holiday.** Saturday is always off. School holidays (Dashain, Tihar, local festivals) are added under Attendance → Holidays, with an AD or BS date. Attendance cannot be saved on a holiday. Remove the holiday first if school opened that day.
- **No future dates.**
- **Lock.** Days older than `attendance_lock_days` are locked for everyone except school admins. School admins set it under School settings → School ("Lock attendance after (days)", 0–90, default 7; 0 means only today can be changed). The field shows only when the attendance module is on.
- **Students.** The grid lists the section's active students for the academic year that contains the date (otherwise the current year), ordered by roll number. "Mark all present" fills every row, and the teacher then changes the exceptions.
- **Audit.** First marking logs `attendance.marked` with the count. Changes to existing records log `attendance.updated` with `enrollment_id` and the old and new status. Staff marking logs `staff_attendance.*`. Exports log `attendance.exported`. Holidays log `holiday.created` and `holiday.deleted`.

## Roles
| | School admin | Teacher | Accountant | Editor |
|---|---|---|---|---|
| View section attendance and register | all | own sections | all | |
| Mark / edit | all, including locked days | own sections, unlocked days | | |
| Holidays | ✓ | | | |
| Staff attendance | ✓ | | | |

Section access comes from `Roster::canAccessSection()`, so a timetable resolver that widens a teacher's sections widens attendance too.

## Monthly register
Attendance → Monthly register. Pick a section, a BS year and a month. Columns are the BS days of the month, and the codes are P (present), L (late), A (absent), LV (leave) and H (holiday). The totals count late as attended. CSV export uses the same columns, with BS dates as headers, a UTF-8 BOM and formula-injection protection (`App\Support\Csv`). The month boundaries come from the BS conversion library, not from hand-written tables.

## Student profile
When the module is on, the student page shows present, late, absent and leave counts and the attendance percentage for each enrollment: (present + late) / marked days.

## Staff attendance
Attendance → Staff attendance. This is one simple daily grid of active staff with the same four statuses. It is not blocked on Saturdays or holidays, because staff sometimes work on those days, and it has no lock.

**Check-in from the app** (`App\Services\Attendance\StaffCheckIn`, `/portal/check-in` in docs/04-API.md): off until the school switches on "Staff check-in from the phone" (Settings → App & features, `feature_staff_checkin`), because it changes how staff attendance is recorded; while off the app shows no check-in card and the office marks staff attendance as before. When on, a teacher, accountant or admin whose account is linked to a staff record taps Check in and later Check out. The server's clock decides: present, or late after "Staff day starts at" plus "Late after (minutes)" (under the switch, defaults 10:00 and 15). It makes the day's record (`source` app, with the times), once a day, never on a holiday or weekly day off. No location is recorded. The office's mark wins: once the day is marked on the web the app cannot check in, and changing a checked-in day on the web keeps the times and sets `source` to web. The grid shows the check-in and check-out times. Audited as `staff_attendance.checked_in` and `staff_attendance.checked_out`. Admins see the day in the app (`/portal/admin/staff-attendance`).

## Absence alerts to parents
When a register for **today** is saved, every child who has just become absent is handed to `App\Services\Attendance\AbsenceAlerts`, which queues `App\Jobs\SendAbsenceAlerts`. The queue worker then sends a push to the child's topic (parents' phones subscribe after signing in to the app) and, when the school has switched on "Absence SMS" under SMS & Alerts → Gateway settings (`sms_absence_enabled`), an SMS to the primary guardian through `SmsService::queueAbsenceAlert()`. Each child is alerted at most once a day, so saving the register again never alerts twice, and corrections to past days alert nobody. Every SMS is recorded in `sms_logs` (purpose `absence_alert`).

## Mobile app (roll call)
Teachers and school admins take the register from the mobile app through the portal API (`routes/api.php`, "portal" module): `GET /api/v1/portal/roll-call` lists the sections they may mark, `GET /api/v1/portal/roll-call/{section}` loads the grid and `PUT /api/v1/portal/roll-call/{section}` saves it with the same `AttendanceService` rules (holidays, future dates, lock, Roster). Parents see their child's record at `GET /api/v1/portal/attendance?student=ID`, and leave requests go through `portal/leave`. See docs/04-API.md.

A school that does not want leave asked for in the app switches off "Leave requests from the app" (Settings → App & features, `feature_leave`): parents and staff then get no Leave entry, the app cannot request or withdraw leave, and no leave alerts go to staff. Requests already waiting are still decided (the web Leave page, or the admin's app Inbox), and the history stays on the web.

## On the dashboard
A teacher's dashboard lists their sections that have no attendance saved today, each with a "Take attendance" button, or says "All your registers are done for today" (nothing on a holiday or weekly day off). School admins see the number of sections still without attendance under "Waiting today", next to the leave requests to decide.

## Tests
`tests/Feature/Attendance/AttendanceTest.php` covers marking and auditing, role scoping, the lock, holidays, Saturdays and future dates, the BS holiday input, the register and CSV, the profile summary, staff attendance, module gating and tenancy isolation. `tests/Feature/Attendance/AbsenceAlertsTest.php` covers the parent alerts, `tests/Feature/Admin/SettingsTest.php` the lock setting and `tests/Feature/Admin/DashboardTest.php` the dashboard lists.

## Not built yet
- Period-wise (subject) attendance.
