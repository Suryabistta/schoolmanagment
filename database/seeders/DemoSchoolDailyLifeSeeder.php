<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Conversation;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Models\StudentOutpass;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Homework\HomeworkService;
use App\Services\Leave\LeaveService;
use App\Services\Messaging\ConversationService;
use App\Services\SchoolManagement\Roster;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Demo part 5, school life: two approved leave requests, the register of the last 15 school days for every
 * section (about 92% present), this week's homework, a library with loans (one overdue), two gate passes
 * and two parent–teacher message threads.
 */
class DemoSchoolDailyLifeSeeder extends Seeder
{
    public const ATTENDANCE_DAYS = 15;

    /**
     * Leave asked by the child's primary parent and approved by the class teacher:
     * [child "Class|Section|Roll", school days from today (negative = already started), length in school days, reason, note].
     *
     * @var list<array{0: string, 1: int, 2: int, 3: string, 4: ?string}>
     */
    public const LEAVES = [
        ['Grade 5|A|4', -3, 2, 'Fever; the doctor advised two days of rest.', 'Get well soon.'],
        ['Grade 9|A|7', 2, 1, 'Family puja at home.', null],
    ];

    /** @var array<string, list<string>> homework ideas by preset subject */
    public const HOMEWORK = [
        'Nepali' => ['Write a short essay on "My village"', 'Learn the poem on page 24 by heart', 'Write ten sentences using new words from the lesson'],
        'English' => ['Write a paragraph about your best friend', 'Exercise B on page 41: tenses', 'Read chapter 3 and answer the questions'],
        'Mathematics' => ['Exercise 5.2, questions 1 to 10', 'Practice sheet: word problems', 'Revise the multiplication tables'],
        'Hamro Serofero (Our Surroundings)' => ['Draw and colour the animals around your home', 'Collect five different leaves'],
        'Mother Tongue / Local Subject' => ['Practise typing your name and address', 'Ask your grandparents about a local festival'],
        'Science and Technology' => ['Draw and label a plant cell', 'List ten sources of energy at home', 'Write the steps of the experiment we did in class'],
        'Social Studies and Human Value Education' => ['Mark the seven provinces on the map of Nepal', 'Write five duties of a good citizen'],
        'Social Studies' => ['Mark the seven provinces on the map of Nepal', 'Write a note on the local government'],
        'Health, Physical and Creative Arts' => ['Draw a poster on keeping our school clean', 'Write five habits for good health'],
        'Optional Mathematics' => ['Exercise 3.1: functions, questions 1 to 8', 'Revise the trigonometric ratios'],
        'Computer Science' => ['Write the steps to create and rename a folder', 'Make a table of input and output devices'],
        'Accountancy' => ['Journalise the transactions on page 52'],
        'Economics' => ['Write a short note on demand and supply'],
    ];

    /**
     * Library catalogue: [accession no, title, author, category, copies, price in rupees, rack].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: int, 5: int, 6: string}>
     */
    public const BOOKS = [
        ['LIB-0001', 'Muna Madan', 'Laxmi Prasad Devkota', 'Nepali literature', 4, 150, 'N-1'],
        ['LIB-0002', 'Shirishko Phool', 'Parijat', 'Nepali literature', 2, 350, 'N-1'],
        ['LIB-0003', 'Seto Bagh', 'Diamond Shumsher Rana', 'Nepali literature', 2, 450, 'N-1'],
        ['LIB-0004', 'Karnali Blues', 'Buddhisagar', 'Nepali literature', 2, 595, 'N-2'],
        ['LIB-0005', 'Palpasa Cafe', 'Narayan Wagle', 'Nepali literature', 1, 495, 'N-2'],
        ['LIB-0006', 'Charlotte\'s Web', 'E. B. White', 'English fiction', 3, 450, 'E-1'],
        ['LIB-0007', 'The Little Prince', 'Antoine de Saint-Exupéry', 'English fiction', 3, 350, 'E-1'],
        ['LIB-0008', 'Matilda', 'Roald Dahl', 'English fiction', 2, 550, 'E-1'],
        ['LIB-0009', 'Treasure Island', 'Robert Louis Stevenson', 'English fiction', 2, 300, 'E-2'],
        ['LIB-0010', 'The Jungle Book', 'Rudyard Kipling', 'English fiction', 2, 300, 'E-2'],
        ['LIB-0011', 'Alice\'s Adventures in Wonderland', 'Lewis Carroll', 'English fiction', 2, 300, 'E-2'],
        ['LIB-0012', 'Gulliver\'s Travels', 'Jonathan Swift', 'English fiction', 2, 300, 'E-2'],
        ['LIB-0013', 'Wings of Fire', 'A. P. J. Abdul Kalam', 'Biography', 2, 495, 'B-1'],
        ['LIB-0014', 'The Diary of a Young Girl', 'Anne Frank', 'Biography', 2, 450, 'B-1'],
        ['LIB-0015', 'A Brief History of Time', 'Stephen Hawking', 'Science', 1, 650, 'S-1'],
        ['LIB-0016', 'The Magic School Bus: Inside the Human Body', 'Joanna Cole', 'Science', 2, 400, 'S-1'],
        ['LIB-0017', 'Oxford Advanced Learner\'s Dictionary', 'A. S. Hornby', 'Reference', 3, 1850, 'R-1'],
        ['LIB-0018', 'Nepali Brihat Shabdakosh', 'Nepal Academy', 'Reference', 1, 1500, 'R-1'],
        ['LIB-0019', 'Children\'s Illustrated Atlas', 'Various', 'Reference', 1, 1200, 'R-2'],
        ['LIB-0020', 'Panchatantra Stories', 'Retold for children', 'Stories', 3, 250, 'S-2'],
    ];

    /**
     * Loans: [accession no, borrower "Class|Section|Roll", issued days ago, loan days, returned days ago (null = still out)].
     * LIB-0008 is overdue.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int, 4: ?int}>
     */
    public const LOANS = [
        ['LIB-0006', 'Grade 5|A|3', 5, 14, null],
        ['LIB-0013', 'Grade 9|A|2', 9, 14, null],
        ['LIB-0001', 'Grade 8|B|4', 3, 14, null],
        ['LIB-0008', 'Grade 6|A|9', 20, 14, null],
        ['LIB-0014', 'Grade 10|B|5', 12, 14, null],
        ['LIB-0007', 'Grade 7|A|1', 25, 14, 13],
        ['LIB-0015', 'Grade 10|A|8', 30, 14, 18],
    ];

    public function __construct(private Roster $roster) {}

    public function run(AttendanceService $attendance, LeaveService $leave, HomeworkService $homework, ConversationService $messages): void
    {
        $year = DemoSchoolSeeder::year();
        $admin = DemoSchoolSeeder::admin();
        $sections = DemoSchoolSeeder::sections();
        $pupils = DemoSchoolSeeder::pupils($year);
        $classTeachers = $this->classTeacherUsers($sections);

        $this->leaves($leave, $pupils, $classTeachers, $year);
        $this->attendance($attendance, $year, $sections, $classTeachers, $admin);
        $this->homework($homework, $year, $sections, $classTeachers, $admin);
        $this->library($pupils);
        $this->gatePasses($pupils, $admin);
        $this->messages($messages, $pupils, $classTeachers);
    }

    /**
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, User> section id => the class teacher's active sign-in
     */
    private function classTeacherUsers(Collection $sections): Collection
    {
        $staff = StaffMember::with('user')->whereIn('id', $sections->pluck('class_teacher_id')->filter())->get()->keyBy('id');

        return $sections->mapWithKeys(fn (Section $s) => [$s->id => $staff->get($s->class_teacher_id)?->user])
            ->filter(fn (?User $user) => $user?->is_active === true);
    }

    /**
     * @param  Collection<string, Enrollment>  $pupils
     * @param  Collection<int, User>  $classTeachers
     */
    private function leaves(LeaveService $leave, Collection $pupils, Collection $classTeachers, AcademicYear $year): void
    {
        foreach (self::LEAVES as [$key, $offset, $length, $reason, $note]) {
            $enrollment = $pupils->get($key);
            $teacher = $enrollment ? $classTeachers->get($enrollment->section_id) : null;
            $guardian = $enrollment?->student->primaryGuardian();
            if (! $teacher || ! $guardian || LeaveRequest::where('student_id', $enrollment->student_id)->where('reason', $reason)->exists()) {
                continue;
            }
            $days = $offset < 0
                ? DemoSchoolSeeder::schoolDaysBack(-$offset + 1, today(), $year->starts_on)
                : $this->schoolDaysAhead($offset + $length - 1);
            $from = $offset < 0 ? $days[0] : $days[$offset - 1];
            $to = $offset < 0 ? $days[min($length, count($days)) - 1] : $days[count($days) - 1];

            $request = $leave->requestForStudent($guardian, $enrollment->student, $from, $to, $reason);
            $leave->decide($teacher, $request, true, $note);
        }
    }

    /** @return list<Carbon> the next $count school days after today */
    private function schoolDaysAhead(int $count): array
    {
        $days = [];
        $day = today();
        while (count($days) < $count) {
            $day = DemoSchoolSeeder::schoolDayFrom($day->copy()->addDay());
            $days[] = $day;
        }

        return $days;
    }

    /**
     * The register of the last school days, marked by the class teacher; days already marked are left alone.
     *
     * @param  Collection<int, Section>  $sections
     * @param  Collection<int, User>  $classTeachers
     */
    private function attendance(AttendanceService $attendance, AcademicYear $year, Collection $sections, Collection $classTeachers, User $admin): void
    {
        $days = DemoSchoolSeeder::schoolDaysBack(self::ATTENDANCE_DAYS, today(), $year->starts_on);
        if ($days === []) {
            return;
        }
        foreach ($sections as $section) {
            $enrollments = $attendance->enrollments($section, $year);
            if ($enrollments->isEmpty()) {
                continue;
            }
            $marked = StudentAttendance::where('section_id', $section->id)
                ->where('date', '>=', $days[0]->toDateString())->where('date', '<', $days[count($days) - 1]->copy()->addDay()->toDateString())
                ->get(['enrollment_id', 'date'])->mapWithKeys(fn (StudentAttendance $r) => [$r->enrollment_id.'|'.$r->date->toDateString() => true]);
            $random = DemoSchoolSeeder::random('demo-attendance|'.DemoSchoolSeeder::sectionKey($section));

            foreach ($days as $day) {
                $entries = [];
                foreach ($enrollments as $enrollment) {
                    $roll = $random->getInt(1, 100);
                    if (! $marked->has($enrollment->id.'|'.$day->toDateString())) {
                        $entries[$enrollment->id] = match (true) {
                            $roll <= 92 => ['status' => 'present'],
                            $roll <= 97 => ['status' => 'absent'],
                            default => ['status' => 'late', 'remark' => 'Came after the assembly'],
                        };
                    }
                }
                if ($entries !== []) {
                    $attendance->saveSection($section, $year, $day, $entries, $classTeachers->get($section->id) ?? $admin);
                }
            }
        }
    }

    /**
     * Three pieces of homework a section this week (Sunday to today), set by the subject teacher, else the class teacher.
     *
     * @param  Collection<int, Section>  $sections
     * @param  Collection<int, User>  $classTeachers
     */
    private function homework(HomeworkService $homework, AcademicYear $year, Collection $sections, Collection $classTeachers, User $admin): void
    {
        $subjects = Subject::whereIn('school_class_id', $sections->pluck('school_class_id')->unique())->ordered()->get()->groupBy('school_class_id');
        $teachers = SubjectTeacher::with('staff.user')->where('academic_year_id', $year->id)->get()
            ->mapWithKeys(fn (SubjectTeacher $a) => [$a->subject_id.':'.$a->section_id => $a->staff?->user]);
        $weekStart = today()->subDays(today()->dayOfWeek);

        foreach ($sections->values() as $s => $section) {
            $offered = $subjects->get($section->school_class_id, collect())
                ->filter(fn (Subject $subject) => isset(self::HOMEWORK[$subject->name]) && ! $subject->isElective())->values();
            if ($offered->isEmpty()) {
                continue;
            }
            for ($k = 0; $k < min(3, $offered->count()); $k++) {
                $subject = $offered[($s + 2 * $k) % $offered->count()];
                $ideas = self::HOMEWORK[$subject->name];
                $title = $ideas[($s + $k) % count($ideas)];
                if (Homework::where('section_id', $section->id)->where('subject_id', $subject->id)->where('title', $title)->exists()) {
                    continue;
                }
                $assignedOn = $weekStart->copy()->addDays(min(2 * $k, today()->dayOfWeek));
                $teacher = $teachers->get($subject->id.':'.$section->id);
                $user = collect([$teacher, $classTeachers->get($section->id), $admin])
                    ->first(fn (?User $u) => $u !== null && ($u->is($admin) || $this->roster->canAccessSection($u, $section)));
                $homework->assign($user, $section->id, $subject->id, $title, 'Bring it in your homework copy. Ask in class if anything is unclear.', $assignedOn, $assignedOn->copy()->addDays(3));
            }
        }
    }

    /** @param  Collection<string, Enrollment>  $pupils */
    private function library(Collection $pupils): void
    {
        $books = collect(self::BOOKS)->mapWithKeys(fn (array $b) => [$b[0] => Book::firstOrCreate(['accession_no' => $b[0]], [
            'title' => $b[1], 'author' => $b[2], 'category' => $b[3], 'total_copies' => $b[4], 'available_copies' => $b[4],
            'price' => $b[5], 'rack_no' => $b[6], 'status' => 'available',
        ])]);

        foreach (self::LOANS as [$accession, $borrower, $issuedAgo, $loanDays, $returnedAgo]) {
            $student = $pupils->get($borrower)?->student;
            $book = $books[$accession];
            if (! $student || BookIssue::where('book_id', $book->id)->where('student_id', $student->id)->exists() || ($returnedAgo === null && $book->available_copies < 1)) {
                continue;
            }
            $issuedAt = today()->subDays($issuedAgo);
            BookIssue::create([
                'book_id' => $book->id, 'student_id' => $student->id,
                'issued_at' => $issuedAt->toDateString(), 'due_at' => $issuedAt->copy()->addDays($loanDays)->toDateString(),
                'returned_at' => $returnedAgo === null ? null : today()->subDays($returnedAgo)->toDateString(),
                'status' => $returnedAgo === null ? 'issued' : 'returned',
            ]);
            if ($returnedAgo === null) {
                $book->decrement('available_copies');
            }
        }
    }

    /**
     * A day student fetched for a dental appointment yesterday, and a boarder going home tomorrow.
     *
     * @param  Collection<string, Enrollment>  $pupils
     */
    private function gatePasses(Collection $pupils, User $admin): void
    {
        $passes = [
            ['Grade 4|A|6', 'medical', 'Dental appointment', today()->subDay()->setTime(11, 0), today()->subDay()->setTime(14, 0), 'returned', today()->subDay()->setTime(13, 40)],
            ['Grade 9|B|12', 'homepass', 'Going home for the weekend', today()->addDay()->setTime(15, 30), today()->addDays(3)->setTime(8, 0), 'approved', null],
        ];
        foreach ($passes as [$key, $type, $reason, $leaves, $back, $status, $returnedAt]) {
            $student = $pupils->get($key)?->student;
            if (! $student || StudentOutpass::where('student_id', $student->id)->where('reason', $reason)->exists()) {
                continue;
            }
            $guardian = $student->primaryGuardian();
            StudentOutpass::create([
                'student_id' => $student->id, 'pass_type' => $type, 'reason' => $reason,
                'departure_at' => $leaves, 'expected_return_at' => $back, 'actual_return_at' => $returnedAt,
                'guardian_name' => $guardian?->name, 'guardian_phone' => $guardian?->phone,
                'approved_by' => $admin->id, 'status' => $status,
            ]);
        }
    }

    /**
     * A parent writes to the class teacher, and a class teacher writes to a parent; each gets a reply.
     *
     * @param  Collection<string, Enrollment>  $pupils
     * @param  Collection<int, User>  $classTeachers
     */
    private function messages(ConversationService $messages, Collection $pupils, Collection $classTeachers): void
    {
        $threads = [
            ['Grade 5|A|1', 'mother', 'guardian',
                'Namaste Miss. :name had a fever yesterday, so the homework is not finished. Can it be submitted on Sunday?',
                'Namaste. Sunday is fine. I hope :name feels better soon.'],
            ['Grade 9|A|6', 'father', 'staff',
                'Namaste. :name did very well in the First Terminal science practical. Please make sure chapter 4 is revised before the Second Terminal.',
                'Thank you for letting us know. We will see that the revision is done.'],
        ];
        foreach ($threads as [$key, $relation, $startedBy, $first, $reply]) {
            $enrollment = $pupils->get($key);
            $teacher = $enrollment ? $classTeachers->get($enrollment->section_id) : null;
            $guardian = $enrollment?->student->guardians()->wherePivot('relation', $relation)->first();
            if (! $teacher || ! $guardian || Conversation::where('student_id', $enrollment->student_id)->where('guardian_id', $guardian->id)->where('user_id', $teacher->id)->exists()) {
                continue;
            }
            $name = $enrollment->student->first_name;
            $conversation = $startedBy === 'guardian'
                ? $messages->startByGuardian($guardian, $enrollment->student, str_replace(':name', $name, $first), $teacher->id)
                : $messages->startByTeacher($teacher, $enrollment->student, $guardian, str_replace(':name', $name, $first));
            $messages->send($conversation, $startedBy === 'guardian' ? 'staff' : 'guardian', str_replace(':name', $name, $reply));
        }
    }
}
