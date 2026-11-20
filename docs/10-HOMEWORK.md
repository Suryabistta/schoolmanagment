# Homework & Digital Diary Module

Daily homework assignments and student digital diary with Nepali Bikram Sambat (BS) submission deadlines, attachment uploads (worksheets, textbook page photos, PDFs), status tracking (assigned, reviewed, closed), and mobile app API.

---

## 1. Module Overview
- **Key**: `homework` (in `config/modules.php`, depends on `['students']`).
- **Superadmin toggle**: Enabled or disabled per school via platform console (`PUT /schools/{school}/modules`).
- **Routes**:
  - Admin: `routes/admin/homework.php` (prefix `/admin/homework`, middleware `auth, active, module:homework`).
  - Mobile API: `routes/api.php` (`GET /api/v1/homework`, `GET /api/v1/homework/{id}`, middleware `module:homework`).
- **Dates**: Stored in Gregorian AD for indexing and sorting; Nepali Bikram Sambat (`due_on_bs`) stored and displayed for teachers, students, and parents.

---

## 2. Capabilities & Role Gating
| Feature | Ability Gate | Allowed Roles |
|---|---|---|
| View homework list, view homework instructions and attachments | `view-students` | School Admin, Teacher, Accountant |
| Assign new homework, edit instructions, replace attachment, mark reviewed | `manage-homework` | School Admin, Teacher |
| Student / Parent Mobile App access | API | All authenticated or public users within tenant |

---

## 3. Core Features & Workflow

### A. Assigning Homework
- Select Target Class & Section (scoped to the teacher's sections).
- Select Subject (dynamically filtered by the selected class).
- Set Assigned Date and Due Date in Bikram Sambat (`YYYY-MM-DD`).
- Add Homework Title and detailed Markdown/plain text instructions.
- Optional Attachment: Upload PDF worksheets, Word docs, or photos of textbook exercises (up to 10MB) via `MediaService`.

### B. Digital Diary & Review
- List view with filters by Class, Status, Subject, and text search.
- Statuses: `assigned` (active pending submission), `reviewed` (teacher reviewed student submissions), `closed`.
- One-click toggle between `assigned` and `reviewed`.

### C. Mobile App & Student Portal API
- `GET /api/v1/homework?section_id={id}&date={YYYY-MM-DD}`:
  Returns list of homework for a section with subject, teacher name, instructions, BS due date, and attachment download URL.
- `GET /api/v1/homework/{id}`:
  Returns individual homework detail.
