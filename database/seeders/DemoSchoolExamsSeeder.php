<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Exams\Electives;
use App\Services\Exams\ExamAccess;
use App\Services\Exams\MarkEntry;
use App\Services\Exams\MissingMarks;
use App\Services\Fees\BsCalendar;
use App\Services\SchoolManagement\Roster;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Demo part 4: "First Terminal {year}" held in Shrawan with a published routine, marks for every section
 * entered by the subject teachers (MarkEntry) and published results, so results, GPA and marksheets work;
 * "Second Terminal {year}" with its routine published two weeks ahead and no marks yet.
 */
class DemoSchoolExamsSeeder extends Seeder
{
    /** @var array<int, array{0: string, 1: string, 2: int}> order => [name, Nepali name, weightage] */
    public const TERMS = [
        1 => ['First Terminal', 'प्रथम त्रैमासिक परीक्षा', 20],
        2 => ['Second Terminal', 'दोस्रो त्रैमासिक परीक्षा', 20],
    ];

    public function __construct(
        private Roster $roster,
        private Electives $electives,
        private AuditLogger $audit,
    ) {}

    public function run(MarkEntry $markEntry, MissingMarks $missing, ExamAccess $access): void
    {
        $year = DemoSchoolSeeder::year();
        $bsYear = (int) $year->name;
        $sections = DemoSchoolSeeder::sections();
        $classes = $sections->pluck('schoolClass')->unique('id')->values();

        // First terminal in mid-Shrawan (or six weeks ago, early in a year); results two weeks after the last paper.
        $firstStart = DemoSchoolSeeder::bs($bsYear, 4, 15);
        if ($firstStart->gt(today()->subDays(42))) {
            $firstStart = today()->subDays(42)->max($year->starts_on->copy()->addDays(20));
        }
        $firstPapers = $this->papers($classes, DemoSchoolSeeder::schoolDayFrom($firstStart));
        $resultOn = DemoSchoolSeeder::schoolDayFrom($this->lastDate($firstPapers)->addDays(14))->min(today());
        $first = $this->term($year, 1, $firstPapers, $resultOn);

        $secondPapers = $this->papers($classes, DemoSchoolSeeder::schoolDayFrom(today()->addDays(14)));
        $this->term($year, 2, $secondPapers, null);

        if (! $first->isPublished()) {
            $this->marks($markEntry, $access, $year, $first, $sections);
            $this->publish($missing, $first, $resultOn->copy()->setTime(14, 0)->min(now()));
        }
    }

    /**
     * The term with its routine (published ten days before the first paper, or now if that is later).
     *
     * @param  array<int, list<array{subject: Subject, date: Carbon, starts_at: string, ends_at: string, room: string}>>  $papers
     */
    private function term(AcademicYear $year, int $order, array $papers, ?Carbon $resultOn): ExamTerm
    {
        [$name, $nameNp, $weightage] = self::TERMS[$order];
        $start = $this->firstDate($papers);
        $term = ExamTerm::firstOrCreate(['academic_year_id' => $year->id, 'name' => $name.' '.$year->name], [
            'name_np' => $nameNp.' '.BsCalendar::digits($year->name), 'weightage' => $weightage, 'sort_order' => $order,
            'starts_on' => $start, 'result_on' => $resultOn,
        ]);
        if ($term->wasRecentlyCreated) {
            $this->audit->log('exam_term.created', $term, ['name' => $term->name]);
        }

        foreach ($papers as $classId => $rows) {
            foreach ($rows as $paper) {
                ExamSchedule::firstOrCreate(['exam_term_id' => $term->id, 'school_class_id' => $classId, 'subject_id' => $paper['subject']->id], [
                    'exam_date' => $paper['date']->toDateString(), 'starts_at' => $paper['starts_at'], 'ends_at' => $paper['ends_at'], 'room' => $paper['room'],
                ]);
            }
        }
        if (! $term->routinePublished() && $term->schedules()->exists()) {
            $term->forceFill(['routine_published_at' => $start->copy()->subDays(10)->setTime(15, 0)->min(now())])->save();
            $this->audit->log('exam_routine.published', $term);
        }

        return $term;
    }

    /**
     * One paper a school day per class from $start, in subject order; the electives of a group share a day.
     *
     * @param  Collection<int, SchoolClass>  $classes
     * @return array<int, list<array{subject: Subject, date: Carbon, starts_at: string, ends_at: string, room: string}>> by class id
     */
    private function papers(Collection $classes, Carbon $start): array
    {
        $days = [];
        for ($day = $start->copy(); count($days) < 12; $day->addDay()) {
            if (DemoSchoolSeeder::schoolDayFrom($day)->isSameDay($day)) {
                $days[] = $day->copy();
            }
        }

        $subjects = Subject::whereIn('school_class_id', $classes->pluck('id'))->ordered()->get()->groupBy('school_class_id');
        $papers = [];
        foreach ($classes as $class) {
            $grade = DemoSchoolSeeder::grade($class);
            [$startsAt, $endsAt] = match (true) {
                $grade <= 0 => ['10:00', '11:30'],
                $grade <= 5 => ['10:00', '12:00'],
                default => ['10:00', '13:00'],
            };
            $sittings = $subjects->get($class->id, collect())
                ->groupBy(fn (Subject $s) => $s->isInGroup() ? 'group:'.$s->elective_group : 'subject:'.$s->id)->values();
            foreach ($sittings as $n => $sitting) {
                foreach ($sitting as $subject) {
                    $papers[$class->id][] = [
                        'subject' => $subject, 'date' => $days[min($n, count($days) - 1)],
                        'starts_at' => $startsAt, 'ends_at' => $endsAt, 'room' => $grade >= 6 ? 'Exam hall' : 'Own classroom',
                    ];
                }
            }
        }

        return $papers;
    }

    /** @param  array<int, list<array{date: Carbon}>>  $papers */
    private function firstDate(array $papers): Carbon
    {
        return collect($papers)->flatten(1)->pluck('date')->sort()->first()?->copy() ?? today();
    }

    /** @param  array<int, list<array{date: Carbon}>>  $papers */
    private function lastDate(array $papers): Carbon
    {
        return collect($papers)->flatten(1)->pluck('date')->sort()->last()?->copy() ?? today();
    }

    /**
     * Marks for every student and subject they take, entered by the subject teacher (an admin where none is
     * assigned). Each student has a steady level with some spread per subject; nobody fails a paper.
     *
     * @param  Collection<int, Section>  $sections
     */
    private function marks(MarkEntry $markEntry, ExamAccess $access, AcademicYear $year, ExamTerm $term, Collection $sections): void
    {
        $admin = DemoSchoolSeeder::admin();
        $teachers = SubjectTeacher::with('staff.user')->where('academic_year_id', $year->id)->get()
            ->mapWithKeys(fn (SubjectTeacher $a) => [$a->subject_id.':'.$a->section_id => $a->staff?->user]);
        $subjects = Subject::whereIn('school_class_id', $sections->pluck('school_class_id')->unique())->ordered()->get()->groupBy('school_class_id');

        foreach ($sections as $section) {
            $enrollments = $this->roster->enrollmentsIn($section, $year);
            if ($enrollments->isEmpty()) {
                continue;
            }
            $entered = Mark::where('exam_term_id', $term->id)->whereIn('enrollment_id', $enrollments->pluck('id'))->distinct()->pluck('subject_id')->flip();
            $random = DemoSchoolSeeder::random('demo-marks|'.DemoSchoolSeeder::sectionKey($section));
            $level = $enrollments->mapWithKeys(fn ($e) => [$e->id => 0.5 + $random->getFloat(0, 0.45)]);

            foreach ($subjects->get($section->school_class_id, collect()) as $subject) {
                $takers = $this->electives->takers($subject, $enrollments);
                if ($entered->has($subject->id) || $takers->isEmpty()) {
                    continue;
                }
                $marks = [];
                foreach ($takers as $enrollment) {
                    $score = $level[$enrollment->id] + $random->getFloat(-0.1, 0.1);
                    $marks[$enrollment->id] = ['theory' => (int) round($subject->theory_full_marks * min(0.98, max(0.37, $score)))];
                    if ($subject->hasPractical()) {
                        $marks[$enrollment->id]['practical'] = (int) round($subject->practical_full_marks * min(1.0, max(0.45, $score + 0.08)));
                    }
                }
                $teacher = $teachers->get($subject->id.':'.$section->id);
                $user = $teacher instanceof User && $access->canEnter($teacher, $year, $subject, $section->id) ? $teacher : $admin;
                $markEntry->save($user, $year, $term, $section, $subject, $marks);
            }
        }
    }

    /** Publish the results as the admin's Publish button does (locks the marks). */
    private function publish(MissingMarks $missing, ExamTerm $term, Carbon $publishedAt): void
    {
        $gaps = $missing->forTerm($term);
        $term->forceFill(['published_at' => $publishedAt])->save();
        $this->audit->log($gaps['total'] > 0 ? 'exam_term.published_with_missing' : 'exam_term.published', $term, array_filter([
            'name' => $term->name,
            'missing' => $gaps['total'] ?: null,
            'missing_detail' => $gaps['total'] > 0 ? MissingMarks::summary($gaps) : null,
        ]));
    }
}
