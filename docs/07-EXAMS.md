# Exams & Results

Subjects per class (compulsory or elective), exam terms with weightage, subject teachers, marks entry on the web and in the app, NEB letter grading with credit-hour GPA and rank, a check for missing marks before publishing, printable grade sheets in English and Nepali, PDF report cards, CSV export, the exam routine and admit cards. It builds on the school management foundation (docs/05-SCHOOL-MANAGEMENT.md): marks belong to an **enrollment** (a student's place in one year), so they stay with the right year and class after promotion.

## Module
`exams` in `config/modules.php`. It depends on `students`. Admin routes are in `routes/admin/exams.php` behind `module:exams`. App endpoints are in `routes/api.php`, and the signed PDF links are in `routes/web.php` (`documents.report-card`, `documents.admit-card`). The grading scale, pass percentage and subject presets are in `config/exams.php`. The abilities are defined in `App\Providers\ExamsServiceProvider`.

## Setup order
1. **Academic year and classes/sections** (School management). Mark one year as current.
2. **Subjects** for each class (Exams → Subjects). Use *Add from presets*, *Copy to other classes* or *Import CSV* instead of adding them one by one (see below).
3. **Electives**, if any class has optional subjects. Make those subjects *Elective* (with a group), then tick each student's choices (Exams → Electives).
4. **Exam terms** for the year (Exams → Exam terms). The first four default to First, Second and Third terminal (20% each) and Final (40%). Names and weightage can be changed.
5. **Subject teachers** per section (Exams → Subject teachers). A teacher can enter marks only for these. Their staff record must be linked to their sign-in account.
6. **Exam routine** per term and class, then *Publish routine* so parents get the routine and admit cards.
7. **Marks entry** by teachers (web or app). Then **results**, **publish**, and print **grade sheets**.

## Data model
```
subjects          school_class_id, name, name_np, code, kind (compulsory|elective),
                  elective_group, elective_picks, credit_hours,
                  theory_full_marks, theory_pass_marks, practical_full_marks (0 = none),
                  practical_pass_marks, sort_order                 unique (class, name)
elective_choices  enrollment_id, subject_id                         unique (enrollment, subject)
subject_teachers  academic_year_id, subject_id, section_id, staff_id   unique (year, subject, section)
exam_terms        academic_year_id, name, name_np, weightage (%), sort_order, starts_on,
                  result_on (printed on the marksheet), published_at, routine_published_at
marks             exam_term_id, enrollment_id, subject_id, theory, practical, absent, entered_by
                  unique (term, enrollment, subject)
exam_schedules    exam_term_id, school_class_id, subject_id, exam_date, starts_at, ends_at, room
```
All of these tables are school-owned (`BelongsToSchool`). Null theory and practical marks mean "not entered".

## Subjects
Each subject has theory full and pass marks, optional practical full and pass marks (practical also covers internal assessment), and credit hours that weight it in the GPA. The pass marks default to `exams.pass_percentage` (35%) of the full marks. A subject that has marks cannot be deleted.

### Faster setup (`App\Services\Exams\SubjectSetup`)
- **Add from presets** (`/admin/exams/subjects/presets`). Pick a class. The page suggests a preset from the class name: Nursery–Grade 3, Grades 4–5, 6–8, 9–10, and 11–12 Science, Management or Humanities (the stream is the class's stream). It then shows an editable table with names (English and Nepali), kind, elective group and picks, credit hours, and theory and practical full marks. It has three blank rows for the school's own subjects. Tick the rows you want and save them all at once. The presets live in `config/exams.php` → `subject_presets`. They are common CDC/NEB subjects meant as a starting point, and the page says **"Check against your curriculum."** Pass marks are set to the pass percentage of each full mark.
- **Copy to other classes** (`/admin/exams/subjects/copy`). Copies every subject of one class (marks, credit hours, kind, group) to the ticked classes. The source class is skipped if it is ticked.
- **Import CSV** (`/admin/exams/subjects/import`). Columns: `class, name, name_np, code, kind, elective_group, elective_picks, credit_hours, theory_full_marks, theory_pass_marks, practical_full_marks, practical_pass_marks, sort_order`. `class` is the class label ("Grade 11 (Science)") or a unique class name. Blank pass marks are set to the pass percentage. The import is **all-or-nothing** like the student importer: every row is checked first, errors are listed per row (at most 50), and nothing is saved if any row fails. A row that repeats an earlier row is an error. A template and an *Export current subjects* file use the same columns, with a UTF-8 BOM and formula-injection protection (`App\Support\Csv`).
- **No duplicates.** All three ways skip a subject when the class already has one with the same code or the same name (case-insensitive), so the same preset or file can be applied twice safely.

## Elective (optional) subjects
- **Kind.** *Compulsory* (the default, and what every existing subject became) means every student of the class takes the subject. *Elective* means only the students ticked for it take it.
- **Groups.** An elective can belong to a group, for example "Optional I", "Optional II", "Biology or Computer" or "Optional subjects". From each group, each student takes *Students pick* N subjects. N is shared by the whole group: saving it on one subject updates the others. A group name typed in another case joins the existing group. An elective without a group is a stand-alone optional subject with no requirement. The Subjects page warns when a group asks students to pick more subjects than it has.
- **Choosing** (`/admin/exams/electives?section=`). This is a grid per section for the current year: one row per student and one column per elective, grouped with "pick N" headers. *All* / *None* tick or untick a column for everyone (bulk "assign to all"). The status column shows students still missing a choice. Saving is refused, with nothing saved, when a student ticks more subjects than a group allows, ticks a subject that is not an elective of the class, or would lose a subject that has marks in a **published** exam (unpublish it first). Removing a choice never deletes marks. They are only left out of results while the student does not take the subject.
- **CSV.** *Export CSV* downloads the grid in the same layout (`roll_no, admission_no, name`, then one column per elective, named by code or else by name, with `yes` for "takes it"). Upload the edited file to replace those students' choices. `yes`, `y`, `x`, `1` and `true` count as ticked. Students not in the file keep their choices. The upload is all-or-nothing (an unknown admission number or column rejects the file).
- **Carry-over.** Promotion (`PromotionService`) copies each student's electives to the new enrollment when the target class has an elective that is the same subject, has the same code, or has the same name. Group limits of the new class are respected. *Copy from last year* on the electives page does the same for students of the section who have no choices yet (for example, students promoted before the electives were set up).
- **Changing kind.** Making a compulsory subject elective keeps it for every student who already has marks in it, so no result changes by surprise. Making an elective compulsory removes its choices, because the whole class now takes it.
- **Existing data.** A class without electives behaves exactly as before: every student takes every subject.

## Exam terms and weightage
A term is one exam of the year. **Weightage** is its percentage share of the annual result. The annual result combines every term with weightage above 0, per component, as Σ(weightage × percentage) / Σ(weightage). If the weightages do not add up to 100 the page warns, but the result still divides by the total. A term with weightage 0 (for example a unit test) has its own results but is left out of the annual result. A term with marks cannot be deleted.

## Subject teachers and access (`App\Services\Exams\ExamAccess`)
| | School admin | Teacher | Accountant / Editor |
|---|---|---|---|
| Subjects, electives, terms, routine, subject teachers, results, publishing, CSV | ✓ (`manage-exams`) | | |
| Marks entry | every subject and section | only assigned (subject, section) pairs for the current year | |

A teacher whose staff record has left, or whose sign-in is inactive, loses access.

## Marks entry (`App\Services\Exams\MarkEntry`)
The web (`/admin/exams/marks?term&section&subject`) and the app use the same rules:
- Only the assigned teacher (or an admin), and only for a term of the current year that is **not published**.
- Theory and practical are each between 0 and their full marks. Practical is refused for a subject without one.
- **Only students who take the subject.** A compulsory subject lists the whole section. An elective lists only the students who chose it. Marks for anyone else are refused ("Tick it for them under Electives first"). An elective nobody has chosen yet says so (with a link to the electives page for admins) instead of showing an empty sheet.
- *Absent* clears the marks and records the student as absent. A row left blank (not absent) removes the mark.
- Every save is audited as `marks.saved`.

## Grading rules (`App\Services\Exams\GradeCalculator`, `ResultService`)
NEB letter grading (Grades 1–12 since 2078 BS). The scale is in `config/exams.php`:

| Grade | Percentage | Grade point | GPA from | Remark |
|---|---|---|---|---|
| A+ | 90+ | 4.0 | 3.6 | Outstanding |
| A | 80+ | 3.6 | 3.2 | Excellent |
| B+ | 70+ | 3.2 | 2.8 | Very good |
| B | 60+ | 2.8 | 2.4 | Good |
| C+ | 50+ | 2.4 | 2.0 | Satisfactory |
| C | 40+ | 2.0 | 1.6 | Acceptable |
| D | 35+ | 1.6 | 0.0 | Basic |
| NG | below 35 | 0.0 | | Not graded |

- **Theory and practical are graded separately**, each from its own percentage. A component below its pass marks, or below 35% (whichever is higher), is NG, and then the subject's final grade is NG.
- Otherwise the **final grade** comes from the combined percentage: (theory + practical marks) / (theory + practical full marks).
- **GPA** = Σ(grade point × credit hours) / Σ(credit hours) over the subjects the student takes, rounded to 2 decimals. Any NG subject means no GPA (the overall result is NG).
- **Missing or absent marks count as 0.** A result with any mark missing is shown as "(incomplete)".
- **Elective choice missing.** A student who has fewer choices than a group requires has the result **withheld**: no GPA, no grade, no rank, and the missing group is named. The student is not graded NG for a subject they may not take.
- **Rank** is within the section, by GPA and then percentage. Equal results share a rank (1, 1, 3). Students with no GPA (NG or withheld) have no rank.

## Results (`/admin/exams/results`)
Pick a year, an exam (or *Annual (weighted)*) and a section. The grid shows each student's grade per subject (`·` for an elective they do not take), percentage, GPA and rank. For a single term it also lists the **missing marks** per subject ("Science: 2 of 40 students", also shown under the column header) and students without an elective choice, with links to the marks sheet and the electives page. *Export CSV* writes theory, practical and grade per subject (blank for subjects not taken), the totals, GPA, grade (or "Withheld") and rank.

## Publishing
Exam terms → *Publish* opens a check page (`/admin/exams/terms/{term}/publish`) that lists, per section and subject, how many students who take the subject have no mark, or have theory (or practical, when the subject has one) left blank. Students marked **absent are not missing**. It also lists, per section and elective group, the students without a choice.
- With nothing missing, *Publish results* publishes the term, audited as `exam_term.published`.
- With anything missing, publishing is **blocked** until the admin ticks *Publish anyway* (missing marks then show as NG, and missing choices as withheld). That is audited as `exam_term.published_with_missing`, with `missing_total` and the count per "section · subject".
- Publishing locks marks. Parents and students see published terms only. *Unpublish* (audited) unlocks marks again.

## Grade sheets and report cards
- **Grade sheet** (`/admin/exams/results/marksheets?…`, or one student's from the results grid or the student profile). This is a printable NEB-style sheet, one per page, with TH/PR grades, final grade, grade point, GPA, percentage, rank, remark and the grading scale. `?lang=ne` prints the labels, digits and BS date in Nepali, and uses Nepali subject names where set. It lists only the subjects the student takes. A withheld result shows "Result withheld: elective subject not chosen yet" / "नतिजा रोकिएको: ऐच्छिक विषय छनोट भइसकेको छैन" instead of a GPA.
- **Report card PDF** (`pdf.report-card`). Parents get it from the app through a 30-minute signed link (`documents.report-card`), for published terms only. It shows the same subjects and the same withheld note.
- The student profile lists the published terms with a link to each grade sheet (admins).

## Exam routine and admit cards
Exams → Exam routine: pick a term and a class, then give each subject a date (AD or BS), a start and end time, and a room. An empty row means there is no paper for that subject. *Publish routine* shows it to parents and students in the app (`/portal/exams`, with a countdown to the next paper) and enables admit cards. The office prints a section's **admit cards** (two per A4 page, with photo, QR code and routine). A parent downloads one through a signed link (`documents.admit-card`). Each card, and the app's routine, lists only the papers of the subjects that student takes.

## API (`/api/v1`, signed-in app users; see docs/04-API.md)
| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/portal/marks/options` | teacher, admin | terms of the current year (`published`) and the (section, subject) pairs the user may mark, with `theory_full`, `practical_full` and `elective` |
| GET | `/portal/marks?term&section&subject` | teacher, admin | `locked`, full marks, `elective`, and `students` (for an elective, only those who take it) with `theory`, `practical`, `absent` |
| PUT | `/portal/marks` | teacher, admin | `{term, section, subject, marks: {enrollment_id: {theory, practical, absent}}}` → `{saved}`. Same rules as the web (422 for a published term, over-full marks or students who do not take the subject; 403 if not assigned) |
| GET | `/portal/results` | family | published terms of the current year: `gpa`, `grade`, `remark`, `percent`, `rank`, `passed`, `complete`, `withheld`, `missing_electives`, `pdf_url`, and `subjects` (only those the child takes) with marks, percent, grade and point. A withheld result has `gpa: null` and `grade: "–"` |
| GET | `/portal/exams` | family | published routines for the child's class (only the child's papers), with `admit_card_url` |

`/portal/overview` includes `next_exam` (the next paper of the child's subjects) when the module is on.

## Audit log actions
`subject.created|updated|deleted`, `subjects.created_many` (presets), `subjects.copied`, `subjects.imported`, `electives.saved` (with source grid or csv, and counts added and removed), `electives.copied`, `exam_term.created|updated|deleted`, `exam_term.published`, `exam_term.published_with_missing`, `exam_term.unpublished`, `subject_teachers.updated`, `marks.saved`, `exam_routine.updated|published|unpublished`, and `students.promoted` (which includes the elective carry-over).

## Tests
- `tests/Unit/GradeCalculatorTest.php`: the grade boundaries, the separate theory/practical rule, pass marks and the GPA.
- `tests/Feature/Exams/ExamsTest.php`: subject and term admin, teacher scoping, marks locking, term and annual results, marksheets in English and Nepali, CSV, the student profile, module gating, tenancy, and app marks entry.
- `tests/Feature/Exams/ElectivesTest.php`: grading only the subjects taken, withheld results, marks entry per elective (web and app), the electives grid and its limits, the published-marks guard, CSV export and import, carry-over on promotion and "copy from last year", kind changes, the parent results and routine API, and access.
- `tests/Feature/Exams/PublishResultsTest.php`: missing counts per section and subject (absent students are not missing), blocking, "Publish anyway" with its audit, missing elective choices, and the results page.
- `tests/Feature/Exams/SubjectSetupTest.php`: preset suggestions, saving many subjects with duplicates skipped, validation, copying, CSV import (all-or-nothing, duplicates), the template and export, and access.
- `tests/Feature/Exams/ExamRoutineTest.php`: the routine, publishing it, and admit cards.

## Not built yet
- Per-term full marks: a subject has the same full marks in every term.
- A setting per school for the pass percentage and the grading scale. They are in config for every school.
- Streams as their own setup: a Grade 11–12 stream is either a class with a stream, or elective groups within one class.
