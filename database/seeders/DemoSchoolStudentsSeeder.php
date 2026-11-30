<?php

namespace Database\Seeders;

use App\Enums\SubjectKind;
use App\Models\AcademicYear;
use App\Models\BedAllocation;
use App\Models\Enrollment;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\PickupPoint;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\Subject;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\Exams\Electives;
use App\Services\SchoolManagement\Roster;
use App\Services\SchoolManagement\StudentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Random\Randomizer;

/**
 * Demo part 2: twelve pupils a section with Nepali names, birth dates fitting the grade and both parents
 * (a few siblings share theirs), made through StudentService so admission numbers follow the school's format.
 * Then the demo app PINs (a handful of parents, every Grade 9–10 student), elective choices for Grades 9–10,
 * two bus routes with riders and a hostel with boarders.
 */
class DemoSchoolStudentsSeeder extends Seeder
{
    public const PER_SECTION = 12;

    public const BOYS = [
        'Aarav', 'Aayush', 'Abhishek', 'Aditya', 'Anish', 'Anup', 'Arjun', 'Bibek', 'Bikash', 'Bishal', 'Dipesh', 'Gaurav',
        'Kiran', 'Kushal', 'Manish', 'Nabin', 'Niraj', 'Prabin', 'Pranav', 'Prashant', 'Rohan', 'Rojan', 'Sagar', 'Samir',
        'Sandesh', 'Saroj', 'Shishir', 'Sujan', 'Sushant', 'Utsav', 'Yogesh', 'Aakash', 'Bipin', 'Ishan', 'Kritan', 'Nishan',
        'Pratik', 'Rabin', 'Sudip', 'Tenzing',
    ];

    public const GIRLS = [
        'Aakriti', 'Aastha', 'Anisha', 'Anjali', 'Asmita', 'Bina', 'Bipana', 'Deepa', 'Dikshya', 'Elina', 'Isha', 'Jyoti',
        'Kabita', 'Karuna', 'Kritika', 'Manisha', 'Nisha', 'Pooja', 'Prakriti', 'Pratiksha', 'Rachana', 'Rojina', 'Samjhana',
        'Sanjana', 'Sarina', 'Shreya', 'Simran', 'Smriti', 'Sneha', 'Srijana', 'Sujata', 'Swastika', 'Trishna', 'Unnati',
        'Yangchen', 'Riya', 'Alisha', 'Barsha', 'Nikita', 'Sadikshya',
    ];

    public const SURNAMES = [
        'Acharya', 'Adhikari', 'Aryal', 'Basnet', 'Bhandari', 'Bhattarai', 'Bista', 'Chaudhary', 'Dahal', 'Ghimire', 'Gurung',
        'Joshi', 'Kafle', 'Karki', 'Khadka', 'KC', 'Lama', 'Limbu', 'Magar', 'Maharjan', 'Neupane', 'Pandey', 'Paudel',
        'Pokharel', 'Pradhan', 'Rai', 'Rana', 'Regmi', 'Sapkota', 'Shahi', 'Sharma', 'Shrestha', 'Subedi', 'Tamang', 'Thapa',
        'Tiwari', 'Upreti', 'Wagle', 'Sherpa', 'Dhakal',
    ];

    public const FATHERS = [
        'Ram', 'Hari Prasad', 'Krishna', 'Shyam', 'Gopal', 'Rajendra', 'Bimal', 'Dinesh', 'Prakash', 'Suresh', 'Mahesh',
        'Narayan', 'Keshav', 'Binod', 'Deepak', 'Sanjay', 'Rabindra', 'Umesh', 'Bhim Bahadur', 'Ganesh', 'Kamal', 'Tek Bahadur',
        'Mohan', 'Santosh', 'Bijay',
    ];

    public const MOTHERS = [
        'Sita', 'Sunita', 'Kalpana', 'Rita', 'Anita', 'Radha', 'Parbati', 'Bimala', 'Sabitri', 'Manju', 'Durga', 'Shanti',
        'Sangita', 'Indira', 'Usha', 'Bindu', 'Saraswati', 'Goma', 'Pabitra', 'Januka', 'Rekha', 'Sharmila', 'Tara', 'Kopila',
        'Menuka',
    ];

    public const FATHER_JOBS = ['Business', 'Civil servant', 'Teacher', 'Engineer', 'Farmer', 'Driver', 'Shopkeeper', 'Banker', 'Working abroad', 'Contractor', 'Police', 'Doctor'];

    public const MOTHER_JOBS = ['Homemaker', 'Homemaker', 'Teacher', 'Nurse', 'Business', 'Civil servant', 'Tailor', 'Shopkeeper', 'Banker', 'Health worker'];

    public const BLOOD_GROUPS = ['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', null, null];

    /** Older child => younger sibling listed earlier ("Class|Section|Roll"): they share their parents. */
    public const SIBLINGS = [
        'Grade 4|A|5' => 'UKG|A|3',
        'Grade 5|A|8' => 'LKG|A|2',
        'Grade 6|A|2' => 'Grade 1|A|7',
        'Grade 7|A|10' => 'Grade 3|A|4',
        'Grade 8|B|1' => 'Grade 3|A|9',
        'Grade 9|A|6' => 'Grade 2|A|4',
        'Grade 10|A|3' => 'Grade 7|A|11',
    ];

    /** Parents who get the demo app PIN: [one of their children, which parent]. The first has two children. */
    public const APP_PARENTS = [
        ['Grade 9|A|6', 'father'],
        ['Grade 5|A|1', 'mother'],
        ['Nursery|A|1', 'father'],
        ['Grade 8|A|3', 'mother'],
        ['Grade 10|B|2', 'father'],
    ];

    /** Every student of these grades gets the demo app PIN. */
    public const APP_STUDENT_GRADES = [9, 10];

    /**
     * Two bus routes: bus, crew (name, demo phone), stops (name, pickup, drop, monthly fare in rupees).
     *
     * @var array<string, array{bus: string, capacity: int, driver: array{0: string, 1: int}, helper: array{0: string, 1: int}, start: string, end: string, stops: list<array{0: string, 1: string, 2: string, 3: int}>}>
     */
    public const ROUTES = [
        'Route 1 – East' => [
            'bus' => 'BUS-01', 'capacity' => 36, 'driver' => ['Shyam Kumar Thapa', 31], 'helper' => ['Bir Bahadur Rai', 32],
            'start' => 'East Chowk', 'end' => 'School',
            'stops' => [['East Chowk', '07:10', '16:35', 2500], ['Hospital Road', '07:20', '16:25', 2200], ['Old Bus Park', '07:30', '16:15', 2000], ['Temple Square', '07:40', '16:05', 1800]],
        ],
        'Route 2 – West' => [
            'bus' => 'BUS-02', 'capacity' => 30, 'driver' => ['Mohan Lal Shrestha', 33], 'helper' => ['Dil Kumari Tamang', 34],
            'start' => 'Riverside Bridge', 'end' => 'School',
            'stops' => [['Riverside Bridge', '07:05', '16:40', 2600], ['Ward Office', '07:15', '16:30', 2300], ['Market Area', '07:25', '16:20', 2000], ['Health Post', '07:35', '16:10', 1800]],
        ],
    ];

    /**
     * Hostel rooms: room no => [type, beds, monthly fee in rupees, for].
     *
     * @var array<string, array{0: string, 1: int, 2: int, 3: string}>
     */
    public const HOSTEL_ROOMS = [
        'B-101' => ['dormitory', 6, 13500, 'male'],
        'B-102' => ['triple', 3, 15000, 'male'],
        'G-201' => ['dormitory', 6, 13500, 'female'],
        'G-202' => ['triple', 3, 15000, 'female'],
    ];

    public function run(StudentService $service, Electives $electives, Roster $roster): void
    {
        $year = DemoSchoolSeeder::year();
        $sections = DemoSchoolSeeder::sections();
        $pupils = $this->students($service, $year, $sections);
        $this->appAccess($pupils);
        $this->electives($electives, $roster, $year, $sections);
        $this->transport($year, $pupils);
        $this->hostel($year, $pupils);
    }

    /**
     * Find or admit every planned pupil.
     *
     * @param  Collection<int, Section>  $sections
     * @return array<string, array{student: Student, section: Section, roll: int}> keyed "Class|Section|Roll"
     */
    private function students(StudentService $service, AcademicYear $year, Collection $sections): array
    {
        $existing = Student::withTrashed()->get()
            ->keyBy(fn (Student $s) => $s->first_name.'|'.$s->last_name.'|'.$s->date_of_birth?->toDateString());
        $takenRolls = Enrollment::inYear($year)->whereNotNull('roll_no')->get(['section_id', 'roll_no'])
            ->mapWithKeys(fn (Enrollment $e) => [$e->section_id.':'.$e->roll_no => true]);

        $pupils = [];
        foreach ($this->plan($year, $sections) as $key => $row) {
            $data = $row['student'];
            $student = $existing->get($data['first_name'].'|'.$data['last_name'].'|'.$data['date_of_birth']->toDateString());
            if ($student?->trashed()) {
                continue; // removed by the school: not brought back
            }
            $student ??= $service->create($data, $this->guardians($row['family']), [
                'academic_year_id' => $year->id,
                'section_id' => $row['section']->id,
                'roll_no' => $takenRolls->has($row['section']->id.':'.$row['roll']) ? null : $row['roll'],
            ]);
            $pupils[$key] = ['student' => $student, 'section' => $row['section'], 'roll' => $row['roll']];
        }

        return $pupils;
    }

    /**
     * The demo pupils, the same on every run (seeded random): names, gender, birth and admission dates
     * fitting the grade, and their family.
     *
     * @param  Collection<int, Section>  $sections
     * @return array<string, array{section: Section, roll: int, student: array<string, mixed>, family: array<string, mixed>}>
     */
    private function plan(AcademicYear $year, Collection $sections): array
    {
        $random = DemoSchoolSeeder::random('demo-students');
        $plan = [];
        $usedNames = [];
        $families = 0;

        foreach ($sections as $section) {
            $grade = DemoSchoolSeeder::grade($section->schoolClass);
            for ($roll = 1; $roll <= self::PER_SECTION; $roll++) {
                $key = DemoSchoolSeeder::sectionKey($section).'|'.$roll;
                $sibling = self::SIBLINGS[$key] ?? null;
                $family = $sibling && isset($plan[$sibling]) ? $plan[$sibling]['family'] : $this->family($random, $families++);
                $gender = $random->getInt(0, 1) === 1 ? 'female' : 'male';
                for ($try = 0; $try < 50; $try++) {
                    $first = $this->pick($random, $gender === 'female' ? self::GIRLS : self::BOYS);
                    if (! isset($usedNames[$first.' '.$family['surname']])) {
                        break;
                    }
                }
                $usedNames[$first.' '.$family['surname']] = true;

                // Nursery children are about 3 when the year starts, Grade 10 students about 15.
                $dateOfBirth = $year->starts_on->copy()->subYears($grade + 5)->subDays($random->getInt(20, 340));
                // Most joined in Nursery; some came later; the Nursery class is this year's intake.
                $yearsHere = $random->getInt(0, 3) === 0 ? $random->getInt(0, $grade + 2) : $grade + 2;
                $admittedOn = $year->starts_on->copy()->subYears(max(0, $yearsHere))->addDays($random->getInt(2, 20));

                $plan[$key] = [
                    'section' => $section,
                    'roll' => $roll,
                    'family' => $family,
                    'student' => [
                        'first_name' => $first, 'last_name' => $family['surname'], 'gender' => $gender,
                        'date_of_birth' => $dateOfBirth, 'admitted_on' => $admittedOn, 'status' => 'active',
                        'blood_group' => $this->pick($random, self::BLOOD_GROUPS),
                    ],
                ];
            }
        }

        return $plan;
    }

    /** @return array{surname: string, father: string, mother: string, father_job: string, mother_job: string, primary: string, phones: array{0: string, 1: string}} */
    private function family(Randomizer $random, int $number): array
    {
        $surname = $this->pick($random, self::SURNAMES);

        return [
            'surname' => $surname,
            'father' => $this->pick($random, self::FATHERS).' '.$surname,
            'mother' => $this->pick($random, self::MOTHERS).' '.$surname,
            'father_job' => $this->pick($random, self::FATHER_JOBS),
            'mother_job' => $this->pick($random, self::MOTHER_JOBS),
            'primary' => $random->getInt(1, 10) <= 7 ? 'father' : 'mother',
            // Two numbers a family from 9800000100 up; staff and crews use the numbers below 100.
            'phones' => [DemoSchoolSeeder::phone(100 + 2 * $number), DemoSchoolSeeder::phone(101 + 2 * $number)],
        ];
    }

    /**
     * @param  array<string, mixed>  $family
     * @return list<array{name: string, phone: string, relation: string, occupation: string, email: null, is_primary: bool}>
     */
    private function guardians(array $family): array
    {
        return [
            ['name' => $family['father'], 'phone' => $family['phones'][0], 'relation' => 'father', 'occupation' => $family['father_job'], 'email' => null, 'is_primary' => $family['primary'] === 'father'],
            ['name' => $family['mother'], 'phone' => $family['phones'][1], 'relation' => 'mother', 'occupation' => $family['mother_job'], 'email' => null, 'is_primary' => $family['primary'] === 'mother'],
        ];
    }

    /**
     * @template T
     *
     * @param  list<T>  $list
     * @return T
     */
    private function pick(Randomizer $random, array $list): mixed
    {
        return $list[$random->getInt(0, count($list) - 1)];
    }

    /**
     * The shared demo PIN for the chosen parents and every Grade 9–10 student (set again on each run).
     *
     * @param  array<string, array{student: Student, section: Section, roll: int}>  $pupils
     */
    private function appAccess(array $pupils): void
    {
        $pin = ['app_pin' => DemoSchoolSeeder::pinHash()];
        foreach (self::APP_PARENTS as [$childKey, $relation]) {
            $guardian = isset($pupils[$childKey]) ? $pupils[$childKey]['student']->guardians()->wherePivot('relation', $relation)->first() : null;
            $guardian?->forceFill([...$pin, 'app_pin_set_at' => $guardian->app_pin_set_at ?? now()])->save();
        }
        foreach ($pupils as $pupil) {
            if (in_array(DemoSchoolSeeder::grade($pupil['section']->schoolClass), self::APP_STUDENT_GRADES, true)) {
                $pupil['student']->forceFill([...$pin, 'app_pin_set_at' => $pupil['student']->app_pin_set_at ?? now()])->save();
            }
        }
    }

    /**
     * Grades 9–10: Optional I is Optional Mathematics (a few take Accountancy), Optional II is Computer Science
     * (a few take Economics). Students who already chose are left alone.
     *
     * @param  Collection<int, Section>  $sections
     */
    private function electives(Electives $electives, Roster $roster, AcademicYear $year, Collection $sections): void
    {
        foreach ($sections->filter(fn (Section $s) => DemoSchoolSeeder::grade($s->schoolClass) >= 9) as $section) {
            $enrollments = $roster->enrollmentsIn($section, $year);
            $have = $electives->choicesFor($enrollments->pluck('id'));
            $offered = Subject::where('school_class_id', $section->school_class_id)->where('kind', SubjectKind::Elective->value)->pluck('id', 'name');

            $choices = [];
            foreach ($enrollments as $enrollment) {
                if (isset($have[$enrollment->id])) {
                    continue;
                }
                $roll = (int) $enrollment->roll_no;
                $choices[$enrollment->id] = array_values(array_filter([
                    $offered[$roll % 4 === 3 ? 'Accountancy' : 'Optional Mathematics'] ?? null,
                    $offered[$roll % 4 === 2 ? 'Economics' : 'Computer Science'] ?? null,
                ]));
            }
            if ($choices !== []) {
                $electives->save($section, $year, $choices, 'demo');
            }
        }
    }

    /**
     * Two routes with stops and fares; three riders a section up to Grade 8, riding since the start of the
     * year (so every month's bill has the fare, as InvoiceGenerator bills assignments by their dates).
     *
     * @param  array<string, array{student: Student, section: Section, roll: int}>  $pupils
     */
    private function transport(AcademicYear $year, array $pupils): void
    {
        $routes = collect(self::ROUTES)->map(function (array $plan, string $name) {
            $vehicle = Vehicle::firstOrCreate(['bus_no' => $plan['bus']], [
                'model' => $plan['capacity'].'-seater school bus', 'capacity' => $plan['capacity'], 'status' => 'active',
                'driver_name' => $plan['driver'][0], 'driver_phone' => DemoSchoolSeeder::phone($plan['driver'][1]),
                'helper_name' => $plan['helper'][0], 'helper_phone' => DemoSchoolSeeder::phone($plan['helper'][1]),
            ]);
            $route = TransportRoute::firstOrCreate(['name' => $name], [
                'vehicle_id' => $vehicle->id, 'start_point' => $plan['start'], 'end_point' => $plan['end'],
                'description' => 'Morning pick-up and afternoon drop, Sunday to Friday.',
            ]);
            foreach ($plan['stops'] as $order => [$stop, $pickup, $drop, $fare]) {
                PickupPoint::firstOrCreate(['transport_route_id' => $route->id, 'stop_name' => $stop], [
                    'pickup_time' => $pickup, 'drop_time' => $drop, 'monthly_fare' => $fare, 'order' => $order + 1,
                ]);
            }

            return $route->load(['pickupPoints' => fn ($q) => $q->orderBy('order')]);
        })->values();

        $riders = collect($pupils)->filter(fn (array $p) => DemoSchoolSeeder::grade($p['section']->schoolClass) <= 8 && in_array($p['roll'], [2, 6, 10], true))->values();
        foreach ($riders as $i => $rider) {
            $route = $routes[$i % $routes->count()];
            $assignment = StudentTransport::firstOrNew(['student_id' => $rider['student']->id, 'academic_year_id' => $year->id]);
            if ($assignment->exists || $route->pickupPoints->isEmpty()) {
                continue;
            }
            $assignment->fill([
                'transport_route_id' => $route->id, 'status' => 'active',
                'pickup_point_id' => $route->pickupPoints[intdiv($i, 2) % $route->pickupPoints->count()]->id,
            ]);
            $assignment->created_at = $year->starts_on->copy()->addDays(7)->setTime(9, 0);
            $assignment->save();
        }
    }

    /**
     * One co-ed hostel with boys' and girls' rooms; the last roll number of each section from Grade 6 boards.
     *
     * @param  array<string, array{student: Student, section: Section, roll: int}>  $pupils
     */
    private function hostel(AcademicYear $year, array $pupils): void
    {
        $building = HostelBuilding::firstOrCreate(['name' => 'School Hostel'], [
            'type' => 'co-ed', 'warden_name' => 'Bhagawati Adhikari', 'warden_phone' => DemoSchoolSeeder::phone(35), 'address' => 'On the school campus',
        ]);
        $rooms = collect(self::HOSTEL_ROOMS)->map(fn (array $room, string $number) => [
            'room' => HostelRoom::firstOrCreate(['hostel_building_id' => $building->id, 'room_no' => $number], [
                'room_type' => $room[0], 'total_beds' => $room[1], 'monthly_fee' => $room[2],
            ]),
            'for' => $room[3],
        ])->values();

        $boarders = collect($pupils)->filter(fn (array $p) => DemoSchoolSeeder::grade($p['section']->schoolClass) >= 6 && $p['roll'] === self::PER_SECTION);
        foreach ($boarders as $boarder) {
            $student = $boarder['student'];
            if (BedAllocation::where('student_id', $student->id)->where('status', 'allocated')->exists()) {
                continue;
            }
            $gender = $student->gender?->value === 'female' ? 'female' : 'male';
            foreach ($rooms->where('for', $gender) as ['room' => $room]) {
                $taken = BedAllocation::where('hostel_room_id', $room->id)->where('status', 'allocated')->pluck('bed_no')->all();
                $bed = collect(range(1, $room->total_beds))->first(fn (int $bed) => ! in_array((string) $bed, $taken, true));
                if ($bed !== null) {
                    BedAllocation::create([
                        'hostel_room_id' => $room->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
                        'bed_no' => (string) $bed, 'allocated_at' => $year->starts_on->copy()->addDays(2), 'status' => 'allocated',
                    ]);

                    break;
                }
            }
        }
    }
}
