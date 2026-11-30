<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Fees\BsCalendar;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Fictional demo data for one school's sales demo, run by `php artisan demo:seed-school {subdomain}`
 * (App\Console\Commands\SeedDemoSchoolCommand) as the current school. NOT for a school with real families.
 *
 * Every part goes through the app's own services where one exists (StudentService, SubjectSetup,
 * InvoiceGenerator, PaymentService, AttendanceService, MarkEntry, TimetableService …), so the data is what
 * the admin panel would have made. Every part looks its rows up by natural keys (names, emails, phones,
 * BS months, titles) before creating them, so running it again adds nothing. Dates follow today, in BS.
 *
 * The people are made up: phones 9800000xxx, emails @{subdomain}-demo.test, one shared PASSWORD for the
 * staff sign-ins and one shared PIN for the parents' and students' app sign-ins (reset on every run, so the
 * printed sign-ins always work). The school's existing admin is used as the acting admin; none is created.
 */
class DemoSchoolSeeder extends Seeder
{
    /** Shared password of the demo staff sign-ins (meets Password::defaults()). */
    public const PASSWORD = 'DemoSchool2083';

    /** Shared app PIN of the demo parents and students (six digits, like the PINs the admin panel issues). */
    public const PIN = '135790';

    /** Demo phone numbers are PHONE_PREFIX followed by three digits (9800000000–9800000999). */
    public const PHONE_PREFIX = '9800000';

    /** Run in this order: later parts read what earlier ones made. Each runs in its own transaction. */
    public const PARTS = [
        DemoSchoolAcademicsSeeder::class,
        DemoSchoolStudentsSeeder::class,
        DemoSchoolFinanceSeeder::class,
        DemoSchoolExamsSeeder::class,
        DemoSchoolDailyLifeSeeder::class,
        DemoSchoolWebsiteSeeder::class,
    ];

    /** Sections per class: A everywhere, B as well for the bigger senior grades. */
    public const EXTRA_SECTIONS = ['Grade 8' => ['B'], 'Grade 9' => ['B'], 'Grade 10' => ['B']];

    private static ?string $passwordHash = null;

    private static ?string $pinHash = null;

    public function run(): void
    {
        if (! app(CurrentSchool::class)->check()) {
            throw new RuntimeException('Run the demo seeder as a school: php artisan demo:seed-school {subdomain}.');
        }
        self::admin();

        foreach (self::PARTS as $part) {
            DB::transaction(fn () => $this->call($part));
        }
    }

    /** The school's first active admin: the acting admin of the demo (approvals, publishing, hand-overs). */
    public static function admin(): User
    {
        return User::where('role', Role::SchoolAdmin->value)->where('is_active', true)->orderBy('id')->first()
            ?? throw new RuntimeException('This school has no active school admin. Create one first; the demo uses it.');
    }

    /** "bishnu.dahal" → "bishnu.dahal@kess-demo.test" (a reserved TLD: never a real mailbox). */
    public static function email(string $localPart): string
    {
        return $localPart.'@'.self::emailDomain();
    }

    public static function emailDomain(): string
    {
        return app(CurrentSchool::class)->getOrFail()->subdomain.'-demo.test';
    }

    /** Demo phone number $n (0–999): 9800000001 … */
    public static function phone(int $n): string
    {
        return self::PHONE_PREFIX.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }

    /** One bcrypt hash of PASSWORD for every demo sign-in (hashing once keeps a run fast on a small server). */
    public static function passwordHash(): string
    {
        return self::$passwordHash ??= Hash::make(self::PASSWORD);
    }

    public static function pinHash(): string
    {
        return self::$pinHash ??= Hash::make(self::PIN);
    }

    /** A random generator that gives the same sequence on every run (same names, marks, payments). */
    public static function random(string $purpose): Randomizer
    {
        return new Randomizer(new Mt19937(crc32($purpose)));
    }

    public static function bsYear(): int
    {
        return (BsCalendar::parts(today()) ?? throw new RuntimeException('Today is outside the supported BS calendar.'))[0];
    }

    /** The demo academic year (the current BS year, made current by DemoSchoolAcademicsSeeder). */
    public static function year(): AcademicYear
    {
        return AcademicYear::where('name', (string) self::bsYear())->firstOrFail();
    }

    /** AD date of a BS date (throws outside the supported calendar). */
    public static function bs(int $year, int $month, int $day): Carbon
    {
        return BsCalendar::toAd($year, $month, $day) ?? throw new RuntimeException("{$year}-{$month}-{$day} BS is outside the supported calendar.");
    }

    /** Nursery → -2, LKG → -1, UKG → 0, "Grade 7" → 7. */
    public static function grade(SchoolClass $class): int
    {
        return match ($class->name) {
            'Nursery' => -2,
            'LKG' => -1,
            'UKG' => 0,
            default => (int) preg_replace('/\D/', '', $class->name),
        };
    }

    /** @return list<string> the demo section names of a standard class */
    public static function sectionNames(string $className): array
    {
        return ['A', ...(self::EXTRA_SECTIONS[$className] ?? [])];
    }

    /**
     * The demo sections (standard classes, sections A and B), ordered Nursery → Grade 10, with schoolClass loaded.
     *
     * @return Collection<int, Section>
     */
    public static function sections(): Collection
    {
        return Section::query()
            ->join('school_classes', 'school_classes.id', '=', 'sections.school_class_id')
            ->whereIn('school_classes.name', SchoolClass::NEB_DEFAULTS)->whereNull('school_classes.stream')
            ->whereIn('sections.name', ['A', 'B'])
            ->orderBy('school_classes.sort_order')->orderBy('sections.name')
            ->select('sections.*')->with('schoolClass')->get()
            ->filter(fn (Section $section) => in_array($section->name, self::sectionNames($section->schoolClass->name), true))
            ->values();
    }

    /** "Grade 10|A": how the demo plans name a section. */
    public static function sectionKey(Section $section): string
    {
        return $section->schoolClass->name.'|'.$section->name;
    }

    /**
     * This year's enrollments of active pupils, keyed "Class|Section|Roll" as the demo plans name them,
     * with student, section and class loaded.
     *
     * @return Collection<string, Enrollment>
     */
    public static function pupils(AcademicYear $year): Collection
    {
        return Enrollment::inYear($year)->whereNotNull('roll_no')
            ->whereHas('student', fn ($q) => $q->where('status', 'active'))
            ->with(['student', 'section.schoolClass'])->get()
            ->keyBy(fn (Enrollment $e) => self::sectionKey($e->section).'|'.$e->roll_no);
    }

    /**
     * The last $count school days up to and including $until (weekly days off and holidays skipped), oldest first.
     *
     * @return list<Carbon>
     */
    public static function schoolDaysBack(int $count, Carbon $until, Carbon $notBefore): array
    {
        $attendance = app(AttendanceService::class);
        $days = [];
        for ($day = $until->copy()->startOfDay(); count($days) < $count && $day->gte($notBefore); $day->subDay()) {
            if ($attendance->holidayOn($day) === null) {
                $days[] = $day->copy();
            }
        }

        return array_reverse($days);
    }

    /** The first school day on or after $date. */
    public static function schoolDayFrom(Carbon $date): Carbon
    {
        $attendance = app(AttendanceService::class);
        $day = $date->copy()->startOfDay();
        for ($i = 0; $i < 30 && $attendance->holidayOn($day) !== null; $i++) {
            $day->addDay();
        }

        return $day;
    }

    /**
     * What the command prints: the existing admin, every demo staff sign-in, the demo parents and a few
     * of the students with app access (all of Grades 9–10 have it).
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}> [who, name, sign in with, password or PIN]
     */
    public static function signIns(int $students = 3): array
    {
        $rows = [];
        $admin = User::where('role', Role::SchoolAdmin->value)->where('is_active', true)->orderBy('id')->first();
        if ($admin) {
            $rows[] = ['School admin', $admin->name, (string) ($admin->email ?? $admin->phone), '(their own password)'];
        }

        $staff = StaffMember::with('classSections.schoolClass')->whereNotNull('user_id')->get()->keyBy('user_id');
        User::where('email', 'like', '%@'.self::emailDomain())->whereIn('role', [Role::Teacher->value, Role::Accountant->value])
            ->orderByRaw('role = ? asc', [Role::Accountant->value])->orderBy('id')->get()
            ->each(function (User $user) use ($staff, &$rows) {
                $member = $staff->get($user->id);
                $classes = $member?->classSections->map(fn (Section $s) => $s->label())->implode(', ');
                $who = $user->role === Role::Accountant ? 'Accountant' : 'Teacher'.($classes ? " (class teacher, {$classes})" : '');
                $rows[] = [$who, $user->name, $user->email, self::PASSWORD];
            });

        Guardian::with(['students' => fn ($q) => $q->with('currentEnrollment.section.schoolClass')])
            ->where('phone', 'like', self::PHONE_PREFIX.'%')->whereNotNull('app_pin')->orderBy('id')->get()
            ->each(function (Guardian $guardian) use (&$rows) {
                $relation = $guardian->students->first()?->pivot->relation ?? 'parent';
                $children = $guardian->students->map(fn (Student $s) => $s->first_name.' ('.$s->currentEnrollment?->section?->label().')')->implode(', ');
                $rows[] = ['Parent ('.$relation.' of '.$children.')', $guardian->name, $guardian->phone, self::PIN];
            });

        self::studentsWithApp()->take($students)->each(function (Student $student) use (&$rows) {
            $rows[] = ['Student ('.$student->currentEnrollment?->section?->label().')', $student->fullName(), $student->admission_no.' + school code', self::PIN];
        });

        return $rows;
    }

    /** @return Collection<int, Student> demo students with app access, Grade 9 first */
    public static function studentsWithApp(): Collection
    {
        return Student::with('currentEnrollment.section.schoolClass')->whereNotNull('app_pin')
            ->whereHas('guardians', fn ($q) => $q->where('phone', 'like', self::PHONE_PREFIX.'%'))
            ->orderBy('id')->get()
            ->sortBy(fn (Student $s) => [$s->currentEnrollment?->section?->schoolClass?->sort_order, $s->currentEnrollment?->section?->name, $s->currentEnrollment?->roll_no])
            ->values();
    }
}
