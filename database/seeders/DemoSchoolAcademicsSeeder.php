<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Exams\SubjectSetup;
use App\Services\SchoolProvisioner;
use App\Services\Timetable\TimetableService;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Demo part 1: the current academic year, the standard classes (Nursery–Grade 10, section A, plus B for
 * Grades 8–10), subjects from the CDC presets, the staff with their sign-ins, class teachers, subject
 * teachers and a clash-free weekly timetable for Grades 5–10.
 */
class DemoSchoolAcademicsSeeder extends Seeder
{
    /**
     * Fictional staff, keyed by the local part of their demo email. "role" null = no sign-in.
     *
     * @var array<string, array{name: string, designation: string, department: string, role: ?Role, phone: int, joined: int}>
     */
    public const STAFF = [
        'sushila.shrestha' => ['name' => 'Sushila Shrestha', 'designation' => 'Principal', 'department' => 'Administration', 'role' => null, 'phone' => 11, 'joined' => 9],
        'bishnu.dahal' => ['name' => 'Bishnu Prasad Dahal', 'designation' => 'Mathematics teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 12, 'joined' => 8],
        'pramila.rai' => ['name' => 'Pramila Rai', 'designation' => 'Mathematics teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 13, 'joined' => 5],
        'sarita.gurung' => ['name' => 'Sarita Gurung', 'designation' => 'Science teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 14, 'joined' => 7],
        'ramesh.neupane' => ['name' => 'Ramesh Neupane', 'designation' => 'Science teacher', 'department' => 'Lower secondary', 'role' => Role::Teacher, 'phone' => 15, 'joined' => 4],
        'rajesh.karki' => ['name' => 'Rajesh Karki', 'designation' => 'English teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 16, 'joined' => 6],
        'nirmala.chaudhary' => ['name' => 'Nirmala Chaudhary', 'designation' => 'English and arts teacher', 'department' => 'Lower secondary', 'role' => Role::Teacher, 'phone' => 17, 'joined' => 3],
        'kamala.pokharel' => ['name' => 'Kamala Pokharel', 'designation' => 'Nepali teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 18, 'joined' => 10],
        'suman.bhattarai' => ['name' => 'Suman Bhattarai', 'designation' => 'Accountancy and Nepali teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 19, 'joined' => 2],
        'dipak.magar' => ['name' => 'Dipak Thapa Magar', 'designation' => 'Social studies teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 20, 'joined' => 6],
        'anil.maharjan' => ['name' => 'Anil Maharjan', 'designation' => 'Computer teacher', 'department' => 'Secondary', 'role' => Role::Teacher, 'phone' => 21, 'joined' => 3],
        'laxmi.basnet' => ['name' => 'Laxmi Basnet', 'designation' => 'Pre-primary teacher', 'department' => 'Pre-primary', 'role' => Role::Teacher, 'phone' => 22, 'joined' => 7],
        'sabina.lama' => ['name' => 'Sabina Lama', 'designation' => 'Primary teacher', 'department' => 'Primary', 'role' => Role::Teacher, 'phone' => 23, 'joined' => 4],
        'gita.tamang' => ['name' => 'Gita Tamang', 'designation' => 'Primary teacher', 'department' => 'Primary', 'role' => Role::Teacher, 'phone' => 24, 'joined' => 5],
        'hari.khadka' => ['name' => 'Hari Bahadur Khadka', 'designation' => 'Accountant', 'department' => 'Administration', 'role' => Role::Accountant, 'phone' => 25, 'joined' => 6],
        'mina.joshi' => ['name' => 'Mina Joshi', 'designation' => 'Librarian', 'department' => 'Administration', 'role' => null, 'phone' => 26, 'joined' => 2],
    ];

    /**
     * Class teacher of each demo section. Up to Grade 3 the class teacher also teaches every subject.
     *
     * @var array<string, string>
     */
    public const CLASS_TEACHERS = [
        'Nursery|A' => 'laxmi.basnet', 'LKG|A' => 'laxmi.basnet',
        'UKG|A' => 'sabina.lama', 'Grade 1|A' => 'sabina.lama',
        'Grade 2|A' => 'gita.tamang', 'Grade 3|A' => 'gita.tamang',
        'Grade 4|A' => 'ramesh.neupane', 'Grade 5|A' => 'nirmala.chaudhary',
        'Grade 6|A' => 'suman.bhattarai', 'Grade 7|A' => 'pramila.rai',
        'Grade 8|A' => 'anil.maharjan', 'Grade 8|B' => 'dipak.magar',
        'Grade 9|A' => 'sarita.gurung', 'Grade 9|B' => 'kamala.pokharel',
        'Grade 10|A' => 'bishnu.dahal', 'Grade 10|B' => 'rajesh.karki',
    ];

    /**
     * Who teaches a preset subject from Grade 4 up: subject => [teacher => grades]. Each teacher has at most
     * PERIODS_PER_DAY lessons a day in Grades 5–10, so the timetable fits without a clash.
     *
     * @var array<string, array<string, list<int>>>
     */
    public const TEACHES = [
        'Nepali' => ['suman.bhattarai' => [4, 5, 6, 7], 'kamala.pokharel' => [8, 9, 10]],
        'English' => ['nirmala.chaudhary' => [4, 5, 6, 7], 'rajesh.karki' => [8, 9, 10]],
        'Mathematics' => ['pramila.rai' => [4, 5, 6, 7], 'bishnu.dahal' => [8, 9, 10]],
        'Science and Technology' => ['ramesh.neupane' => [4, 5, 6, 7], 'sarita.gurung' => [8, 9, 10]],
        'Social Studies and Human Value Education' => ['suman.bhattarai' => [4, 5, 6], 'dipak.magar' => [7, 8]],
        'Social Studies' => ['dipak.magar' => [9, 10]],
        'Health, Physical and Creative Arts' => ['ramesh.neupane' => [4, 5], 'nirmala.chaudhary' => [6, 7, 8]],
        'Mother Tongue / Local Subject' => ['ramesh.neupane' => [4, 5, 6], 'anil.maharjan' => [7, 8]],
        'Optional Mathematics' => ['pramila.rai' => [9, 10]],
        'Computer Science' => ['anil.maharjan' => [9, 10]],
        'Accountancy' => ['suman.bhattarai' => [9, 10]],
        'Economics' => ['suman.bhattarai' => [9, 10]],
        'Education' => ['suman.bhattarai' => [9, 10]],
    ];

    /** Grades 9–10 timetable the most chosen elective of each group; the others run alongside them. */
    public const TIMETABLED_ELECTIVES = ['Optional Mathematics', 'Computer Science'];

    /** Lessons a day in the timetable (periods 1–7 of TimetableService::defaultPeriods()), Sunday to Friday. */
    public const PERIODS_PER_DAY = 7;

    public function run(SchoolProvisioner $provisioner, SubjectSetup $subjectSetup, TimetableService $timetable, AuditLogger $audit): void
    {
        $provisioner->seedDefaults(app(CurrentSchool::class)->getOrFail());
        $year = $this->academicYear();
        $this->classes($audit);
        $this->subjects($subjectSetup);
        $staff = $this->staff($year);
        $sections = DemoSchoolSeeder::sections();
        $this->classTeachers($sections, $staff);
        $this->subjectTeachers($year, $sections, $staff);
        $this->timetable($year, $sections, $timetable);
    }

    /** The current BS year, Baisakh to Chaitra, made the school's current year. */
    private function academicYear(): AcademicYear
    {
        $bsYear = DemoSchoolSeeder::bsYear();
        $year = AcademicYear::firstOrCreate(['name' => (string) $bsYear], [
            'starts_on' => DemoSchoolSeeder::bs($bsYear, 1, 1),
            'ends_on' => DemoSchoolSeeder::bs($bsYear + 1, 1, 1)->subDay(),
            'is_current' => false,
        ]);
        if (! $year->is_current || AcademicYear::current()->whereKeyNot($year->id)->exists()) {
            $year->makeCurrent();
        }

        return $year;
    }

    /** The standard NEB ladder, as the Classes page's "Add standard classes" makes it, plus the demo sections. */
    private function classes(AuditLogger $audit): void
    {
        $added = 0;
        foreach (SchoolClass::NEB_DEFAULTS as $order => $name) {
            $class = SchoolClass::where('name', $name)->whereNull('stream')->first();
            if (! $class) {
                $class = SchoolClass::create(['name' => $name, 'sort_order' => $order]);
                $added++;
            }
            foreach (DemoSchoolSeeder::sectionNames($name) as $section) {
                Section::firstOrCreate(['school_class_id' => $class->id, 'name' => $section]);
            }
        }
        if ($added) {
            $audit->log('class.defaults_added', null, ['added' => $added, 'source' => 'demo']);
        }
    }

    /** The CDC preset that fits each class, for classes that have no subjects yet. */
    private function subjects(SubjectSetup $setup): void
    {
        SchoolClass::whereIn('name', SchoolClass::NEB_DEFAULTS)->whereNull('stream')->whereDoesntHave('subjects')->ordered()->get()
            ->each(function (SchoolClass $class) use ($setup) {
                if ($preset = $setup->suggestedPreset($class)) {
                    $setup->createMany($class, $setup->presetRows($preset), 'demo');
                }
            });
    }

    /**
     * Staff records, and sign-ins for teachers and the accountant with the shared demo password.
     *
     * @return Collection<string, StaffMember> keyed by email local part
     */
    private function staff(AcademicYear $year): Collection
    {
        return collect(self::STAFF)->map(function (array $person, string $key) use ($year) {
            $email = DemoSchoolSeeder::email($key);
            $user = null;
            if ($person['role']) {
                $user = User::firstOrNew(['email' => $email]);
                if (! $user->exists) {
                    $user->fill(['name' => $person['name'], 'role' => $person['role']]);
                }
                // The printed sign-ins must work: the shared password, no forced change, switched on.
                $user->forceFill(['password' => DemoSchoolSeeder::passwordHash(), 'must_change_password' => false, 'is_active' => true])->save();
            }

            $member = StaffMember::firstOrNew(['email' => $email]);
            if (! $member->exists) {
                $member->fill([
                    'name' => $person['name'], 'designation' => $person['designation'], 'department' => $person['department'],
                    'phone' => DemoSchoolSeeder::phone($person['phone']), 'status' => StaffStatus::Active,
                    'joined_on' => $year->starts_on->copy()->subYears($person['joined'])->addDays(5),
                ]);
            }
            if ($user && ! $member->user_id) {
                $member->user_id = $user->id;
            }
            $member->save();

            return $member;
        });
    }

    /**
     * @param  Collection<int, Section>  $sections
     * @param  Collection<string, StaffMember>  $staff
     */
    private function classTeachers(Collection $sections, Collection $staff): void
    {
        foreach ($sections as $section) {
            $key = self::CLASS_TEACHERS[DemoSchoolSeeder::sectionKey($section)] ?? null;
            if ($key && $section->class_teacher_id === null && $staff->has($key)) {
                $section->update(['class_teacher_id' => $staff[$key]->id]);
            }
        }
    }

    /**
     * Subject teacher of every subject of every demo section (kept where the school already chose one).
     *
     * @param  Collection<int, Section>  $sections
     * @param  Collection<string, StaffMember>  $staff
     */
    private function subjectTeachers(AcademicYear $year, Collection $sections, Collection $staff): void
    {
        $subjects = Subject::whereIn('school_class_id', $sections->pluck('school_class_id')->unique())->ordered()->get()->groupBy('school_class_id');
        $assigned = SubjectTeacher::where('academic_year_id', $year->id)->get(['subject_id', 'section_id'])
            ->mapWithKeys(fn (SubjectTeacher $a) => [$a->subject_id.':'.$a->section_id => true]);

        foreach ($sections as $section) {
            $grade = DemoSchoolSeeder::grade($section->schoolClass);
            foreach ($subjects->get($section->school_class_id, collect()) as $subject) {
                $key = $grade <= 3 ? (self::CLASS_TEACHERS[DemoSchoolSeeder::sectionKey($section)] ?? null) : self::teacherFor($subject->name, $grade);
                if ($key === null || ! $staff->has($key) || $assigned->has($subject->id.':'.$section->id)) {
                    continue;
                }
                SubjectTeacher::create(['academic_year_id' => $year->id, 'subject_id' => $subject->id, 'section_id' => $section->id, 'staff_id' => $staff[$key]->id]);
            }
        }
    }

    public static function teacherFor(string $subject, int $grade): ?string
    {
        foreach (self::TEACHES[$subject] ?? [] as $teacher => $grades) {
            if (in_array($grade, $grades, true)) {
                return $teacher;
            }
        }

        return null;
    }

    /**
     * Sunday–Friday routine for Grades 5–10 from the subject teachers: every subject once a day, the same
     * clash-free pattern each day shifted by one period. Left alone once any of these sections has a routine.
     *
     * @param  Collection<int, Section>  $sections
     */
    private function timetable(AcademicYear $year, Collection $sections, TimetableService $timetable): void
    {
        $sections = $sections->filter(fn (Section $s) => DemoSchoolSeeder::grade($s->schoolClass) >= 5)->values();
        if ($sections->isEmpty() || TimetableSlot::inYear($year)->whereIn('section_id', $sections->pluck('id'))->exists()) {
            return;
        }

        $assignments = SubjectTeacher::with('subject')->where('academic_year_id', $year->id)
            ->whereIn('section_id', $sections->pluck('id'))->orderBy('id')->get()->groupBy('section_id');
        $lessons = [];
        foreach ($sections as $section) {
            foreach ($assignments->get($section->id, collect()) as $assignment) {
                $subject = $assignment->subject;
                if ($subject && (! $subject->isElective() || in_array($subject->name, self::TIMETABLED_ELECTIVES, true))) {
                    $lessons[] = ['section' => $section, 'subject' => $subject, 'staff_id' => $assignment->staff_id];
                }
            }
        }

        $periodOf = $this->colourEdges(array_map(fn (array $l) => ['section:'.$l['section']->id, 'staff:'.$l['staff_id']], $lessons), self::PERIODS_PER_DAY);
        $periods = collect($timetable->defaultPeriods())->keyBy('period');
        $slots = [];
        foreach (array_keys(TimetableSlot::DAYS) as $day) {
            foreach ($lessons as $i => $lesson) {
                if (! isset($periodOf[$i])) {
                    continue;
                }
                $period = ($periodOf[$i] + $day - 1) % self::PERIODS_PER_DAY + 1;
                $section = $lesson['section'];
                $slots[$section->id][] = [
                    'day_of_week' => $day, 'period_number' => $period,
                    'subject_id' => $lesson['subject']->id, 'staff_id' => $lesson['staff_id'],
                    'starts_at' => $periods[$period]['starts_at'], 'ends_at' => $periods[$period]['ends_at'],
                    'room_no' => str_contains($lesson['subject']->name, 'Computer') ? 'Computer lab' : DemoSchoolSeeder::grade($section->schoolClass).$section->name,
                    'type' => 'class',
                ];
            }
        }

        foreach ($sections as $section) {
            $timetable->saveSectionRoutine($section, $year, $slots[$section->id] ?? []);
        }
    }

    /**
     * Bipartite edge colouring (König): each lesson (section, teacher) gets a period 0..$colours-1 so that no
     * section and no teacher has two lessons in the same period. A lesson that cannot fit (a teacher with more
     * than $colours lessons a day) is left out and shows as a free period.
     *
     * @param  list<array{0: string, 1: string}>  $edges  [section node, teacher node]
     * @return array<int, int> edge index => colour
     */
    private function colourEdges(array $edges, int $colours): array
    {
        $at = [];
        $colour = [];
        foreach ($edges as $e => [$u, $v]) {
            $a = $this->freeColour($at[$u] ?? [], $colours);
            $b = $this->freeColour($at[$v] ?? [], $colours);
            if ($a === null || $b === null) {
                continue;
            }
            if (isset($at[$v][$a])) {
                // Swap a and b along the a/b path from $v: then a is free at $v, and it stays free at $u.
                $path = [];
                for ($node = $v, $want = $a; isset($at[$node][$want]); $want = $want === $a ? $b : $a) {
                    $edge = $at[$node][$want];
                    $path[] = $edge;
                    $node = $edges[$edge][0] === $node ? $edges[$edge][1] : $edges[$edge][0];
                }
                foreach ($path as $edge) {
                    unset($at[$edges[$edge][0]][$colour[$edge]], $at[$edges[$edge][1]][$colour[$edge]]);
                }
                foreach ($path as $edge) {
                    $colour[$edge] = $colour[$edge] === $a ? $b : $a;
                    $at[$edges[$edge][0]][$colour[$edge]] = $edge;
                    $at[$edges[$edge][1]][$colour[$edge]] = $edge;
                }
            }
            $colour[$e] = $a;
            $at[$u][$a] = $e;
            $at[$v][$a] = $e;
        }

        return $colour;
    }

    /** @param  array<int, int>  $used  colour => edge */
    private function freeColour(array $used, int $colours): ?int
    {
        for ($c = 0; $c < $colours; $c++) {
            if (! isset($used[$c])) {
                return $c;
            }
        }

        return null;
    }
}
