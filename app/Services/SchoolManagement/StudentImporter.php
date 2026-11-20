<?php

namespace App\Services\SchoolManagement;

use App\Enums\Gender;
use App\Enums\GuardianRelation;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Rules\NepalPhone;
use App\Services\AuditLogger;
use App\Support\Csv;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Bulk admission from CSV. All-or-nothing: every row is validated first and nothing is
 * saved if any row has an error. Accepts the same columns the student export writes,
 * so an export can be edited and re-imported into a new school or year.
 */
class StudentImporter
{
    public const MAX_ROWS = 2000;

    /** Columns, in template order. "class"/"section" place the student in the chosen year. */
    public const COLUMNS = [
        'admission_no', 'first_name', 'last_name', 'name_np', 'gender', 'date_of_birth', 'date_of_birth_bs',
        'admitted_on', 'admitted_on_bs', 'address', 'class', 'section', 'roll_no',
        'primary_guardian', 'guardian_relation', 'guardian_phone',
    ];

    public function __construct(private StudentService $students, private AuditLogger $audit) {}

    /**
     * @return array{imported: int, errors: list<string>}
     */
    public function import(string $path, ?AcademicYear $year): array
    {
        $rows = Csv::read($path, self::MAX_ROWS);
        if ($rows === null || $rows === []) {
            return ['imported' => 0, 'errors' => ['The file is empty or is not a CSV file.']];
        }
        if (count($rows) > self::MAX_ROWS) {
            return ['imported' => 0, 'errors' => ['Import at most '.self::MAX_ROWS.' students at a time.']];
        }
        $missing = array_diff(['first_name', 'last_name', 'gender'], array_keys($rows[0]));
        if ($missing) {
            return ['imported' => 0, 'errors' => ['Missing column(s): '.implode(', ', $missing).'. Download the template to see the expected columns.']];
        }

        $classes = SchoolClass::with('sections')->get()->keyBy(fn (SchoolClass $c) => mb_strtolower($c->label()));
        $usedRolls = $year ? Enrollment::inYear($year)->whereNotNull('roll_no')->get(['section_id', 'roll_no'])
            ->map(fn ($e) => $e->section_id.':'.$e->roll_no)->flip()->all() : [];
        $seenAdmission = [];

        $errors = [];
        $prepared = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2; // header is line 1
            [$data, $rowErrors] = $this->prepare($row, $year, $classes, $usedRolls, $seenAdmission);
            foreach ($rowErrors as $message) {
                $errors[] = "Row {$line}: {$message}";
            }
            $prepared[] = $data;
            if (count($errors) >= 50) {
                $errors[] = 'Stopped after 50 errors.';
                break;
            }
        }

        if ($errors) {
            return ['imported' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($prepared) {
            foreach ($prepared as $p) {
                $this->students->create($p['student'], $p['guardians'], $p['enrollment']);
            }
        });
        $this->audit->log('students.imported', $year, ['count' => count($prepared)]);

        return ['imported' => count($prepared), 'errors' => []];
    }

    /** CSV template: header row plus one obviously fake example row. */
    public static function templateRow(): array
    {
        return ['', 'Sample', 'Student', 'नमूना विद्यार्थी', 'female', '', '2072-05-10', '', '', 'Ward 1, Example Municipality',
            'Grade 5', 'A', '1', 'Sample Guardian', 'mother', '9800000000'];
    }

    private function prepare(array $row, ?AcademicYear $year, $classes, array &$usedRolls, array &$seenAdmission): array
    {
        $get = fn (string $key) => trim((string) ($row[$key] ?? ''));
        $errors = [];

        // BS columns win over AD ones, matching the admin forms.
        $dates = [];
        foreach (['date_of_birth', 'admitted_on'] as $field) {
            $bs = $get($field.'_bs');
            if ($bs !== '') {
                $ad = NepaliDate::toAd($bs);
                $dates[$field] = $ad?->toDateString();
                if (! $ad) {
                    $errors[] = "{$field}_bs \"{$bs}\" is not a valid BS date (use YYYY-MM-DD).";
                }
            } else {
                $dates[$field] = $get($field) ?: null;
            }
        }
        $dates['admitted_on'] ??= today()->toDateString();

        $student = [
            'admission_no' => $get('admission_no') ?: null,
            'first_name' => $get('first_name'),
            'last_name' => $get('last_name'),
            'name_np' => $get('name_np') ?: null,
            'gender' => strtolower($get('gender')),
            'date_of_birth' => $dates['date_of_birth'],
            'admitted_on' => $dates['admitted_on'],
            'address' => $get('address') ?: null,
            'status' => 'active',
        ];

        $validator = Validator::make($student, [
            'admission_no' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9\/\-]*$/',
                Rule::unique('students', 'admission_no')->where('school_id', current_school()->id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'name_np' => ['nullable', 'string', 'max:150'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1950-01-01'],
            'admitted_on' => ['required', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
        ], ['admission_no.unique' => 'admission number :input is already used.']);
        foreach ($validator->errors()->all() as $message) {
            $errors[] = $message;
        }
        if ($student['admission_no']) {
            if (isset($seenAdmission[$student['admission_no']])) {
                $errors[] = "admission number {$student['admission_no']} appears twice in the file.";
            }
            $seenAdmission[$student['admission_no']] = true;
        }

        // Guardian (optional, but all-or-nothing).
        $guardians = [];
        $gName = $get('primary_guardian') ?: $get('guardian_name');
        $gPhone = $get('guardian_phone');
        if ($gName !== '' || $gPhone !== '') {
            $relation = GuardianRelation::tryFrom(strtolower($get('guardian_relation')) ?: 'guardian');
            $phone = NepalPhone::normalize($gPhone);
            if ($gName === '') {
                $errors[] = 'guardian name is missing.';
            }
            if (! $phone) {
                $errors[] = "guardian phone \"{$gPhone}\" is not a valid Nepali phone number.";
            }
            if (! $relation) {
                $errors[] = 'guardian relation must be one of: '.implode(', ', array_keys(GuardianRelation::options())).'.';
            }
            if ($gName !== '' && $phone && $relation) {
                $guardians[] = ['name' => $gName, 'phone' => $phone, 'relation' => $relation->value, 'is_primary' => true];
            }
        }

        // Placement (optional).
        $enrollment = null;
        $className = $get('class');
        if ($className !== '') {
            $class = $classes->get(mb_strtolower($className));
            $sectionName = $get('section');
            $section = $class ? ($sectionName !== ''
                ? $class->sections->first(fn ($s) => mb_strtolower($s->name) === mb_strtolower($sectionName))
                : $class->sections->first()) : null;
            $roll = $get('roll_no');

            if (! $year) {
                $errors[] = 'choose an academic year to place students into a class.';
            } elseif (! $class) {
                $errors[] = "class \"{$className}\" does not exist.";
            } elseif (! $section) {
                $errors[] = "section \"{$sectionName}\" does not exist in {$class->label()}.";
            } elseif ($roll !== '' && (! ctype_digit($roll) || (int) $roll < 1 || (int) $roll > 9999)) {
                $errors[] = "roll number \"{$roll}\" must be a whole number.";
            } elseif ($roll !== '' && isset($usedRolls[$section->id.':'.(int) $roll])) {
                $errors[] = "roll number {$roll} is already taken in {$class->label()} – {$section->name}.";
            } else {
                if ($roll !== '') {
                    $usedRolls[$section->id.':'.(int) $roll] = true;
                }
                $enrollment = ['academic_year_id' => $year->id, 'section_id' => $section->id, 'roll_no' => $roll !== '' ? (int) $roll : null];
            }
        }

        if ($student['admitted_on'] && ! $errors) {
            $student['admitted_on'] = Carbon::parse($student['admitted_on'])->toDateString();
        }

        return [['student' => $student, 'guardians' => $guardians, 'enrollment' => $enrollment], $errors];
    }
}
