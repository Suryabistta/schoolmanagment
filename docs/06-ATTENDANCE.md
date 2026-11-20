# Attendance

Daily student attendance per section, a school holiday calendar, a monthly Bikram Sambat register with CSV export, a summary on the student profile, and simple daily staff attendance. It builds on the school management foundation (docs/05-SCHOOL-MANAGEMENT.md) and uses the Roster to decide who sees which section.

## Module
`attendance` in `config/modules.php`. It depends on `students`. Routes are in `routes/admin/attendance.php` behind `module:attendance`. Staff attendance also needs the `staff` module. The sidebar entry is under "School management".

## Data model
```
holidays             date, title                       unique (school, date)
student_attendances  enrollment_id, section_id, academic_year_id, date,
                     status (present|absent|late|leave), remark, marked_by
                     unique (enrollment, date)
staff_attendances    staff_id, date, status, remark, marked_by   unique (staff, date)
```
All three tables are school-owned (`BelongsToSchool`). Dates are stored in AD and shown in BS. Student attendance references the **enrollment**, so it stays with the right year and class after a promotion.

## Rules (`App\Services\Attendance\AttendanceService`)
- **Weekly holiday.** Saturday is always off. School holidays (Dashain, Tihar, local festivals) are added under Attendance → Holidays, with an AD or BS date. Attendance cannot be saved on a holiday. Remove the holiday first if school opened that day.
- **No future dates.**
- **Lock.** Days older than `attendance_lock_days` (school setting, default 7) are locked for everyone except school admins.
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

## Tests
`tests/Feature/Attendance/AttendanceTest.php` covers marking and auditing, role scoping, the lock, holidays, Saturdays and future dates, the BS holiday input, the register and CSV, the profile summary, staff attendance, module gating and tenancy isolation.

## Not built yet
- A settings form field for `attendance_lock_days`. For now it is read via `setting()` with a default of 7.
- Period-wise (subject) attendance, SMS to guardians on absence, and a mobile API.
