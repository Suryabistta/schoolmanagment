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
                admitted_on, soft deletes, erased_at (personal data erased, see Privacy requests)
enrollments     student_id, academic_year_id, school_class_id, section_id, roll_no
                unique (student, year); unique (section, year, roll_no)
guardians       name, phone (normalised by NepalPhone), email, occupation
guardian_student relation (father|mother|guardian|grandparent|sibling|other), is_primary
staff           name, designation, department, phone, email, joined_on, status (active|on_leave|left),
                user_id → users (sign-in account), teacher_profile_id → public "Our team" profile
```

- **Enrollment is the student's place in a year.** Attendance, marks and fee invoices should reference `enrollment_id` (or `student_id` + `academic_year_id`). A student's class history is the list of their enrollments.
- **Admission numbers** start with the BS year of admission. Website settings → School → *Admission numbers for new students* (`admission_number_format`, shown when the students module is on) chooses the rest:
  - **Sequential** (`2083-0001`): a per-school sequence, generated inside a locked transaction with a retry on a unique clash; numbers typed by hand that use the pattern are skipped.
  - **Random** (`2083-K7M4QX`): 6 characters from `StudentService::RANDOM_ALPHABET` (no 0/O, 1/I/L; always at least one letter), unique per school (removed students included), drawn again on a clash. The public fee lookup and the student app sign-in start from an admission number, so random numbers cannot be worked out from a classmate's; rate limits are no longer the only defence. `MobileAuthService::loginType()` reads them as admission numbers (`AdmissionNumberTest`).
  - New schools (`SchoolProvisioner::NEW_SCHOOL_SETTINGS`) start on random; schools that existed before keep sequential (`schools:sync-defaults` saves `sequential` for them) until an admin changes it. Changing the format never changes numbers already given, and a typed number is always kept. The admission form and the CSV import (blank `admission_no`) both use it; promotion keeps numbers. Test schools (`TestCase::makeSchool()`) use sequential, like existing schools.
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

## Staff sign-in accounts
A staff record (`staff`) and a sign-in account (`users`) are separate, but the admin never has to make both by hand:

- **On the staff form**, "Sign-in account" offers *No sign-in for now*, *Give this staff member a login* (pick the role; the account signs in with the record's email and/or mobile number) or *Link an account from Users*. The account and the link are saved in one transaction.
- **In the staff import**, a `login_role` column (`school_admin`, `editor`, `teacher`, `accountant`) makes a new account for that row from its `email` and/or mobile `phone`. `login_email` still links an existing account; a row cannot use both. Taken emails (platform-wide) and mobile numbers (per school) are rejected before anything is saved, like every other row problem.
- **Under Users**, an account needs an email or a Nepali mobile number (or both). The mobile number is stored as its 10 digits (`users.phone`, unique per school).

**Signing in.** The admin sign-in box takes an email or a mobile number in any common format (`9841234567`, `+977 984-1234567`); `LoginRequest` normalises it with `SmsService::mobileNumber()`. Failed attempts are counted per normalised number and IP, and the two-factor step works the same way. The mobile app's sign-in is separate and unchanged.

**Getting a password.** By default a new account gets an unknown random password and an invitation (`App\Services\AccountInvitations`): a "set your password" link by email (queued `App\Mail\AccountInvitation`) and, when the school's SMS gateway is set up, by SMS (queued through `SmsService`, purpose `account_invitation`). The link is a signed URL for the school's host, valid for 7 days. It carries a fingerprint of the password hash and `invited_at`, so it works once and a newer invitation ends the older one. An old or used link shows a friendly "This link no longer works" page. Signed links are used instead of password-broker tokens because phone-only accounts have no email for a token and broker tokens last only 60 minutes. Admins can send a fresh link from the user's page ("Send a sign-in link"); for a phone-only account this is also how a forgotten password is reset.

**Temporary passwords.** An admin may instead type a temporary password (new account, or "Set a temporary password" on an existing one), and the console types one for a new school's first admin. Such accounts have `must_change_password` set, and `App\Http\Middleware\RequireOwnPassword` sends them to "Choose your own password" before any other admin page (signing out still works; a read-only platform support session is not stopped). The new password must differ from the temporary one; other sessions and app tokens are signed out.

## Finding students in forms
Forms that need one student (library issue, hostel bed, bus assignment, gate pass) use `<x-admin.student-picker for="…">` instead of a list of every student. Staff type a name, an admission number or (school admins only) a guardian's phone, and pick from up to 15 matches showing class and section, by keyboard (arrows, Enter, Escape) or touch. It follows the WAI-ARIA combobox pattern and announces the number of matches. The JSON search is `GET /admin/students/search?for=…&q=…` (`StudentSearchController`, active students only, tenant-scoped). `for` decides the permission and the students offered: `library` (`manage-library`), `hostel` (`manage-hostel`) and `transport` (`manage-transport`) offer every student; `outpass` (`manage-outpass`) and the default (`view-students`) offer only the students the Roster lets the user see. The forms still validate the chosen id with school-scoped `exists` rules.

The top bar of the admin panel has a search box for the same people: students by name or admission number (Roster-scoped), and for school admins staff by name or phone and guardians by phone.

## Student list order
The student list is sorted by name; when it is filtered to one section it follows the register instead (roll number, students without one last).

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

### Privacy requests (per student)
On a student's profile, school admins (`StudentPolicy::exportData` / `erase`) see *Privacy requests*. Both actions are POSTs, so a read-only platform support session can do neither, and both are audit-logged.

- **Download this student's data** (`StudentDataExporter`): a ZIP built in the request and deleted once sent, with `data.json` (profile, guardians, class history and electives, attendance, marks, certificates, fee invoices with lines, receipts with allocations, credit entries, discounts, online payments, library, transport, hostel, gate passes, leave requests, parent–teacher messages), `summary.html` (the same, readable offline in any browser, in the admin's language) and the photo and chat photos. App PINs, tokens and gateway responses are left out. Logged as `student.data_exported`.
- **Erase personal data** (`StudentEraser`), only for students who have left (status left, graduated or transferred), after typing their admission number:
  - **erased:** name (becomes "Erased Student"), Nepali name, date of birth, address, blood group, IEMIS and birth registration numbers, the photo file, app PIN and tokens; the push topic is renamed; guardian links are removed and guardians with no other child at the school (removed siblings count) are deleted with their app tokens, and their SMS log entries are reduced to "[erased]"; parent–teacher chats about the student (with photos), leave requests and gate passes are deleted;
  - **kept**, under the unchanged admission number: enrollments, attendance, marks and results, certificates, fee invoices, receipts, discounts, credit and online payments, library, transport and hostel records, so registers and accounts still add up;
  - logged as `student.erased` with counts only (`trigger: request`). The profile then shows "personal data was erased on …".
- **Retention for removed students:** `php artisan students:purge-deleted` (daily 04:30) applies the same erasure to students soft-deleted more than `DELETED_STUDENT_RETENTION_DAYS` days ago (`config('privacy.deleted_student_retention_days')`, default empty = off, so it does nothing). `--days=N` overrides the config for one run, `--dry-run` only counts. Their audit entries say `trigger: retention`. Choose the period with the school (for example the years the school must keep registers), then set it in `.env`.
- Admission and contact inquiries (website forms) are not linked to students and are not erased by this; delete them in the admin.

## Tests
`tests/Feature/SchoolManagement/` covers structure CRUD, admissions and guardians, roles and Roster scoping, tenancy isolation, module gating, CSV import and export, promotion, BS date input, staff logins (`StaffLoginTest`), the student picker search (`StudentSearchTest`) and admission number formats (`AdmissionNumberTest`). Per-student export and erasure, and the retention command, are in `tests/Feature/Privacy/StudentPrivacyTest.php`. Sign-in with a mobile number, invitations and temporary passwords are covered in `tests/Feature/Admin/AuthenticationTest.php`, `InvitationTest.php` and `TemporaryPasswordTest.php`. Shared fixtures live in `tests/Pest.php`: `schoolStructure()`, `makeStudent()`, `teacher()` and `accountant()`.

## Modules built on this foundation
Each has its own document: attendance (docs/06-ATTENDANCE.md), exams and results (docs/07-EXAMS.md), fees (docs/08-FEES.md), timetable (docs/09-TIMETABLE.md), homework (docs/10-HOMEWORK.md), library, transport, hostel and gate pass (docs/11-CAMPUS-SERVICES.md), SMS (docs/13-SMS.md), the parent and staff mobile app (docs/04-API.md), and expenses and payroll (docs/12-PAYROLL-AND-EXPENSES.md). All are normal plan modules in `config/modules.php`.
