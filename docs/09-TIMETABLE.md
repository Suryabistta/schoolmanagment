# Timetable & Class Routine Module

Weekly academic routine management tailored to the Nepali school calendar (Sunday to Friday, Saturday holiday), 8 period-wise time slots + Tiffin break, section timetables, teacher schedule with clash prevention, printable notice board routines, and mobile API.

---

## 1. Module Overview
- **Key**: `timetable` (in `config/modules.php`, depends on `['students', 'staff']`).
- **Superadmin toggle**: Enabled or disabled per school via platform console (`PUT /schools/{school}/modules`).
- **Routes**:
  - Admin: `routes/admin/timetable.php` (prefix `/admin/timetable`, middleware `auth, active, module:timetable`).
  - Mobile API: `routes/api.php` (`GET /api/v1/timetable`, middleware `module:timetable`).
- **Days**: Sunday (1) to Friday (6). Saturday is weekly holiday in Nepal.
- **Periods**: Period 1 to Period 8 with standard school timings and Tiffin/Lunch break (13:00 - 13:45).

---

## 2. Capabilities & Role Gating
| Feature | Ability Gate | Allowed Roles |
|---|---|---|
| View class routine, teacher schedule, print routines | `view-students` | School Admin, Teacher, Accountant |
| Edit class routine, assign periods, copy Sunday schedule | `manage-timetable` | School Admin |
| Teacher section access auto-widening | `Roster::resolveSectionsUsing` | Teachers automatically gain access to sections they teach in the timetable |

---

## 3. Core Features & Workflow

### A. Section Timetable Grid
- Select Class & Section and Academic Year.
- Grid matrix of Sunday through Friday and Periods 1 through 8.
- Displays Subject name, Teacher name, Room number, and Period start/end times.
- Tiffin/Lunch break banner between Period 4 and Period 5.

### B. Routine Editor with Teacher Clash Prevention
- Grid builder allowing selection of Subject, Teacher, Room, and Start/End times per period.
- **Teacher Clash Prevention**: When saving, `TimetableService::saveSectionRoutine` checks if any assigned teacher is already booked in another section on the same day and period. If a clash is detected, a validation error is thrown with full details (teacher name, clashing class, section, day, period).
- **One-click Copy Helper**: "Copy Sunday's subjects to Mon–Fri" button to quickly duplicate daily schedule across the week.

### C. Teacher Schedule Matrix
- Filter by teacher (automatically defaults to logged-in teacher's profile).
- Shows all periods taught by that teacher across different classes and sections.
- Free periods are clearly marked with a subtle badge, giving instant visibility into teacher workload and gaps.

### D. Notice Board & Diary Printable Layout
- Clean, printer-friendly A4 landscape layout (`window.print()`).
- Header with school name, academic year, class/section or teacher name.
- Signature lines for Class Teacher, Timetable Coordinator, and Principal/Headmaster.

### E. Mobile App & Public API
- `GET /api/v1/timetable?section_id={id}`:
  Returns JSON list of periods with `day_of_week`, `day_name`, `period_number`, `subject`, `teacher`, `room_no`, and times.
