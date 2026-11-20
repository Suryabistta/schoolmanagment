# School management foundation

Academic years, classes, sections, students (with guardians and enrollments) and staff. Attendance, exams, fees, timetable and the other planned modules build on top of this. They should not keep their own copies of "who is in which class".

## Modules
| Module key | Covers | Admin pages |
|---|---|---|
| `students` | Academic years, classes and sections, students, guardians, enrollments, import/export, promotion | Students, Classes & sections, Academic years |
| `staff` | Internal staff records | Staff |

Both are normal plan modules (`config/modules.php`). Routes live in `routes/admin/school.php` behind `module:students` / `module:staff`. When a module is off its pages return 404 and drop out of the menu. Turning it back on brings the data back unchanged.

## Data model
Every table has `school_id` and uses `BelongsToSchool`, so queries are scoped to the current school and fail closed. Dates are stored in AD and shown in BS through `App\Support\NepaliDate`.

```
academic_years  name (BS label, e.g. "2083"), starts_on, ends_on, is_current (one per school)
school_classes  name ("Nursery" … "Grade 12"), stream (Grade 11–12: science|management|humanities|education|law), sort_order
sections        school_class_id, name ("A"), class_teacher_id → staff, capacity
students        admission_no (unique per school), admission_year/sequence, first/last name, name_np,
                gender, date_of_birth, photo, address, status (active|left|graduated|transferred),
                admitted_on, soft deletes
enrollments     student_id, academic_year_id, school_class_id, section_id, roll_no
                unique (student, year); unique (section, year, roll_no)
guardians       name, phone (normalised by NepalPhone), email, occupation
guardian_student relation (father|mother|guardian|grandparent|sibling|other), is_primary
staff           name, designation, department, phone, email, joined_on, status (active|on_leave|left),
                user_id → users (sign-in account), teacher_profile_id → public "Our team" profile
```

- **Enrollment is the student's place in a year.** Attendance, marks and fee invoices should reference `enrollment_id` (or `student_id` + `academic_year_id`). A student's class history is the list of their enrollments.
- **Admission numbers** look like `2083-0001`: the BS year of admission plus a per-school sequence. `StudentService` generates them inside a locked transaction and retries on a unique clash. Numbers typed by hand (e.g. from an older register) are kept as they are, and the generator skips past them.
- **Guardians are shared by phone** within a school, so siblings point at one guardian record. When a guardian is no longer linked to any student, their record is deleted.
- **Deleting a student is a soft delete.** Enrollments stay, so old reports still add up. To record that a student left, change their status instead.
- **Classes and sections that have enrollments cannot be deleted.** The same goes for academic years.

## Roles
| | School admin | Teacher | Accountant | Editor |
|---|---|---|---|---|
| Academic years, classes, sections (`manage-school-structure`) | ✓ | | | |
| Student list and profile (`view-students`) | all | own sections | all | |
| Date of birth, address, guardians (`view-student-details`) | ✓ | | | |
| Admit, edit, place, delete, import, export, promote (`manage-students`) | ✓ | | | |
| Staff (`manage-staff`) | ✓ | | | |

Gates are defined in `AppServiceProvider`. `StudentPolicy` combines them with the Roster. All of them require an active user.

## The Roster (for other modules)
`App\Services\SchoolManagement\Roster` answers the questions other modules keep asking:

```php
$roster->currentYear();                    // ?AcademicYear
$roster->sectionsFor($user);               // sections the user may work with (schoolClass loaded)
$roster->canAccessSection($user, $section);
$roster->studentsIn($section, $year);      // active students by roll no, ->enrollment set
$roster->enrollmentsIn($section, $year);
$roster->visibleStudents($user, $year);    // Builder, for lists and search
```

A teacher's sections are, by default, the sections where their linked staff record (`staff.user_id`) is class teacher and that record's status is not `left`. Modules can widen this. For example, the timetable can add the sections a subject teacher teaches:

```php
// In a service provider's boot():
Roster::resolveSectionsUsing(fn (User $user, ?AcademicYear $year) =>
    TimetableSlot::where('teacher_user_id', $user->id)->pluck('section_id'));
```

## Bikram Sambat input
Every date field (`x-admin.date-field`) has an AD date picker next to a BS text box (`{field}_bs`, `YYYY-MM-DD`, e.g. `2083-01-15`). If the BS box is filled, it takes priority: `AcceptsBsDates` converts it to AD before validation. An invalid BS date fails the field's `date` rule and shows a clear message. The CSV import works the same way, with `date_of_birth_bs` / `admitted_on_bs` columns.

## CSV export and import
- **Export** (Students → Export CSV) applies the current list filters. The file is UTF-8 with a BOM so Excel shows Nepali correctly. Cells that start with `= + - @` are prefixed with `'` to block formula injection. Dates of birth are given in both AD and BS. Each export is written to the audit log.
- **Import** (Students → Import) takes the same columns, so an edited export can be imported again. Download the template from the import page. Only `first_name`, `last_name` and `gender` are required. `class` must match a class label (e.g. `Grade 11 (Science)`). `section` defaults to the class's first section. Students are placed in the academic year picked on the form. Limits are 2,000 rows and 2 MB per file.
- **The import is all-or-nothing.** Every row is checked first, including duplicate admission numbers (in the file and in the database), roll-number clashes, BS dates and phone numbers. Any error means nothing is saved, and the problems are listed by row number.

## Year-end promotion
Students → Promote. Pick the source year and class (optionally one section) to see its active students, untick anyone who is repeating, then choose:
- **a target year and class.** Each student moves to the section with the same name (A → A), or to the class's first section, or to a single section you choose. Roll numbers are either renumbered alphabetically or kept where they are free.
- **"Graduate".** Students are marked `graduated` and get no new enrollment.

Students who already have a place in the target year are skipped. That makes it safe to run the promotion again. Last year's enrollments are never changed.

## Privacy (Individual Privacy Act 2075)
- Collect only what the school needs. Teachers and accountants never see the date of birth, address or guardian contacts.
- The audit log records which fields changed, never the personal values. Profile views (`student.viewed`), exports, imports and promotions are logged as well.
- Seeders and tests use obviously fake names and `98000000xx` phone numbers only. Never put real student data in fixtures, screenshots or bug reports.

## Tests
`tests/Feature/SchoolManagement/` covers structure CRUD, admissions and guardians, roles and Roster scoping, tenancy isolation, module gating, CSV import and export, promotion and BS date input. Shared fixtures live in `tests/Pest.php`: `schoolStructure()`, `makeStudent()`, `teacher()` and `accountant()`.

## Not built yet
Attendance, exams/results, fees, timetable, homework, library, transport, messaging and the parent portal. They are listed as unavailable in `config/modules.php`.
