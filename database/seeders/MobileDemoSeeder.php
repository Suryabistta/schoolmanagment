<?php

namespace Database\Seeders;

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\Homework;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Fees\BsCalendar;
use App\Services\SchoolManagement\StudentService;
use App\Tenancy\CurrentSchool;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local only: fake class, students, a parent, a teacher, timetable and homework for the
 * "hvs" dev school, so the mobile app's sign-in and portal can be tried end to end.
 *
 *   php artisan db:seed --class=MobileDemoSeeder
 *
 * Parent:  9801234567 / PIN 246810   Teacher: teacher@example.com / Password123
 * Admin:   admin@example.com / Password123
 */
class MobileDemoSeeder extends Seeder
{
    public const PARENT_PHONE = '9801234567';

    public const PARENT_PIN = '246810';

    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Demo data is for local development only.');

        $school = School::where('subdomain', 'hvs')->firstOrFail();

        app(CurrentSchool::class)->run($school, function () {
            $year = AcademicYear::firstOrCreate(['name' => '2083'], ['starts_on' => '2026-04-14', 'ends_on' => '2027-04-13', 'is_current' => true]);
            $year->update(['is_current' => true]);
            $class = SchoolClass::firstOrCreate(['name' => 'Grade 5'], ['sort_order' => 5]);
            $section = $class->sections()->firstOrCreate(['name' => 'A']);

            $subjects = collect(['Mathematics', 'Science', 'English', 'Nepali', 'Social Studies'])->map(fn ($name, $i) => Subject::firstOrCreate(
                ['school_class_id' => $class->id, 'name' => $name],
                ['credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35, 'sort_order' => $i],
            ));

            $user = User::firstOrCreate(['email' => 'teacher@example.com'], ['name' => 'Hari Prasad Adhikari', 'password' => 'Password123', 'role' => Role::Teacher]);
            $teacher = StaffMember::firstOrCreate(['user_id' => $user->id], ['name' => $user->name, 'designation' => 'Teacher', 'status' => 'active']);
            $colleague = StaffMember::firstOrCreate(['name' => 'Sita Kumari Shrestha'], ['designation' => 'Teacher', 'status' => 'active']);

            $students = collect([['Aarav', 'Sharma', 1], ['Anisha', 'Sharma', 2]])->map(fn ($s) => Student::where('first_name', $s[0])->where('last_name', $s[1])->first()
                ?? app(StudentService::class)->create(
                    ['first_name' => $s[0], 'last_name' => $s[1], 'gender' => $s[0] === 'Aarav' ? 'male' : 'female', 'admitted_on' => '2026-04-20', 'status' => 'active'],
                    [],
                    ['academic_year_id' => $year->id, 'section_id' => $section->id, 'roll_no' => $s[2]],
                ));

            $parent = Guardian::firstOrCreate(['phone' => self::PARENT_PHONE], ['name' => 'Ram Bahadur Sharma']);
            $parent->forceFill(['app_pin' => Hash::make(self::PARENT_PIN), 'app_pin_set_at' => now()])->save();
            foreach ($students as $student) {
                $student->guardians()->syncWithoutDetaching([$parent->id => ['relation' => 'father', 'is_primary' => true, 'school_id' => $student->school_id]]);
            }

            // Every school day (Sunday–Friday): four periods, the first two taught by the demo teacher.
            $times = [['10:00', '10:45'], ['10:45', '11:30'], ['11:45', '12:30'], ['13:15', '14:00']];
            foreach (range(1, 6) as $day) {
                foreach ($times as $p => [$start, $end]) {
                    TimetableSlot::updateOrCreate(
                        ['academic_year_id' => $year->id, 'section_id' => $section->id, 'day_of_week' => $day, 'period_number' => $p + 1],
                        [
                            'school_class_id' => $class->id,
                            'subject_id' => $subjects[($day + $p) % $subjects->count()]->id,
                            'staff_id' => $p < 2 ? $teacher->id : $colleague->id,
                            'starts_at' => $start, 'ends_at' => $end, 'room_no' => '5A', 'type' => 'class',
                        ],
                    );
                }
            }

            // Attendance for the last three weeks (one absence, one late), skipping days off and holidays.
            $attendance = app(AttendanceService::class);
            foreach ($students as $i => $student) {
                $enrollment = $student->currentEnrollment()->first();
                foreach (CarbonPeriod::create(today()->subDays(21), today()->subDay()) as $day) {
                    if ($attendance->holidayOn($day)) {
                        continue;
                    }
                    $status = match (true) {
                        $i === 0 && $day->isSameDay(today()->subDays(4)) => 'absent',
                        $i === 0 && $day->isSameDay(today()->subDays(9)) => 'late',
                        default => 'present',
                    };
                    StudentAttendance::updateOrCreate(
                        ['enrollment_id' => $enrollment->id, 'date' => $day->toDateString()],
                        ['section_id' => $section->id, 'academic_year_id' => $year->id, 'status' => $status, 'marked_by' => $user->id],
                    );
                }

                // One unpaid monthly fee, partly paid.
                [$bsYear, $bsMonth] = BsCalendar::parts(today());
                FeeInvoice::firstOrCreate(['invoice_no' => 'DEMO-'.$student->id.'-'.$bsYear.$bsMonth], [
                    'student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'academic_year_id' => $year->id,
                    'bs_year' => $bsYear, 'bs_month' => $bsMonth, 'issued_on' => today()->subDays(10), 'due_on' => today()->addDays(5),
                    'subtotal' => 450000, 'discount' => 0, 'amount' => 450000, 'fine' => 0, 'paid' => $i === 0 ? 100000 : 0,
                    'status' => $i === 0 ? InvoiceStatus::Partial : InvoiceStatus::Unpaid,
                ]);
            }

            // A published first-term result.
            $term = ExamTerm::firstOrCreate(['academic_year_id' => $year->id, 'name' => 'First Terminal'], ['weightage' => 100, 'sort_order' => 1]);
            $term->forceFill(['published_at' => $term->published_at ?? now()->subDays(3)])->save();
            foreach ($students as $i => $student) {
                foreach ($subjects as $j => $subject) {
                    Mark::updateOrCreate(
                        ['exam_term_id' => $term->id, 'enrollment_id' => $student->currentEnrollment()->first()->id, 'subject_id' => $subject->id],
                        ['theory' => [88, 74, 91, 66, 79][($i + $j) % 5]],
                    );
                }
            }

            Holiday::firstOrCreate(['date' => today()->addDays(6)->toDateString()], ['title' => 'Local festival (demo)']);
            Notice::firstOrCreate(['slug' => 'grade-5a-picnic'], [
                'title' => 'Grade 5 A picnic on Friday', 'description' => '<p>Bring a packed lunch and water. Pick-up at 3 pm.</p>',
                'status' => 'published', 'published_at' => now()->subDay(), 'school_class_id' => $class->id, 'section_id' => $section->id,
            ]);
            $section->update(['class_teacher_id' => $teacher->id]);

            foreach ([['Fractions practice', 'Exercise 3.2, questions 1 to 10.', 0], ['Plant life cycle', 'Draw and label the life cycle of a bean plant.', 1]] as [$title, $text, $s]) {
                Homework::firstOrCreate(['title' => $title], [
                    'academic_year_id' => $year->id, 'school_class_id' => $class->id, 'section_id' => $section->id,
                    'subject_id' => $subjects[$s]->id, 'staff_id' => $teacher->id, 'description' => $text,
                    'assigned_on' => today(), 'due_on' => today()->addDays(3), 'status' => 'assigned',
                ]);
            }
        });

        $this->command?->info('Mobile demo ready. Parent: '.self::PARENT_PHONE.' / PIN '.self::PARENT_PIN.'; teacher: teacher@example.com / Password123; admin: admin@example.com / Password123');
    }
}
