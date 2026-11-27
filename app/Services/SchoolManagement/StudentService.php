<?php

namespace App\Services\SchoolManagement;

use App\Enums\AdmissionNumberFormat;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Rules\NepalPhone;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\Push\PushService;
use App\Services\SettingsService;
use App\Support\NepaliDate;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates and updates students with their guardians and enrollment.
 * Admission numbers start with the BS year of admission, then either a per-school sequence (2083-0001)
 * or, when the school's "admission_number_format" setting is random, 6 characters from RANDOM_ALPHABET
 * (2083-K7M4QX), so a number cannot be guessed from another. A typed number is always kept as it is.
 * Audit entries record which fields changed, never the personal values themselves.
 */
class StudentService
{
    /** Letters and digits that cannot be mistaken for each other when read aloud or copied by hand (no 0/O, 1/I/L). */
    public const RANDOM_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const RANDOM_LENGTH = 6;

    /** Most new random numbers tried before giving up (a clash is about one in 900 million per number). */
    private const RANDOM_ATTEMPTS = 10;

    /** @var (callable(): string)|null replaces the random part in tests */
    private static $randomCodeFactory = null;

    public function __construct(private MediaService $media, private AuditLogger $audit, private SettingsService $settings) {}

    /**
     * @param  array<string, mixed>  $data  student attributes (admission_no optional: blank = generate)
     * @param  list<array{name: string, phone: string, relation: string, email?: ?string, occupation?: ?string, is_primary?: bool}>  $guardians
     * @param  array{academic_year_id: int, section_id: int, roll_no?: ?int}|null  $enrollment
     */
    public function create(array $data, array $guardians = [], ?array $enrollment = null, ?UploadedFile $photo = null): Student
    {
        if ($photo) {
            $data['photo'] = $this->media->storeImage($photo, 'students', 600, disk: MediaService::PRIVATE_DISK);
        }

        $student = DB::transaction(function () use ($data, $guardians, $enrollment) {
            $student = $this->createWithAdmissionNumber($data);
            $this->syncGuardians($student, $guardians);
            if ($enrollment) {
                $this->enroll($student, AcademicYear::findOrFail($enrollment['academic_year_id']), Section::findOrFail($enrollment['section_id']), $enrollment['roll_no'] ?? null);
            }

            return $student;
        });

        $this->audit->log('student.created', $student, ['admission_no' => $student->admission_no]);

        return $student;
    }

    public function update(Student $student, array $data, ?array $guardians = null, ?UploadedFile $photo = null, bool $removePhoto = false): Student
    {
        $oldPhoto = $student->photo;
        if ($photo) {
            $data['photo'] = $this->media->storeImage($photo, 'students', 600, disk: MediaService::PRIVATE_DISK);
        } elseif ($removePhoto) {
            $data['photo'] = null;
        }
        if (blank($data['admission_no'] ?? null)) {
            unset($data['admission_no']);
        }

        DB::transaction(function () use ($student, $data, $guardians) {
            $student->fill($data)->save();
            // Left, graduated or transferred: phones that kept the family topic stop getting its alerts.
            if ($student->wasChanged('status') && $student->status !== StudentStatus::Active) {
                PushService::rotateStudentTopics([$student->id]);
            }
            if ($guardians !== null) {
                $this->syncGuardians($student, $guardians);
            }
        });

        if (($photo || $removePhoto) && $oldPhoto) {
            $this->media->delete($oldPhoto, MediaService::PRIVATE_DISK);
        }

        $this->audit->log('student.updated', $student, array_values(array_diff(array_keys($student->getChanges()), ['updated_at'])));

        return $student;
    }

    /** Soft-deletes the student (enrollment history is kept for reports). */
    public function delete(Student $student): void
    {
        $student->delete();
        $this->audit->log('student.deleted', $student, ['admission_no' => $student->admission_no]);
    }

    /**
     * Put the student in a section for a year (replacing any enrollment they have in that year).
     * Roll-number clashes are rejected by the database unique index; validate before calling.
     */
    public function enroll(Student $student, AcademicYear $year, Section $section, ?int $rollNo = null): Enrollment
    {
        $enrollment = Enrollment::updateOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            ['section_id' => $section->id, 'school_class_id' => $section->school_class_id, 'roll_no' => $rollNo],
        );
        $this->audit->log('student.enrolled', $student, ['academic_year' => $year->name, 'section_id' => $section->id, 'roll_no' => $rollNo]);

        return $enrollment;
    }

    /**
     * Replace the student's guardians. Guardians are matched by phone within the school so
     * siblings share one record; guardians left with no students are deleted (data minimisation)
     * and signed out of the app. The first row marked primary (or the first row) becomes the primary contact.
     * Unlinking a guardian renames the student's private push topic, so their phone stops getting the
     * child's alerts; the guardians who remain get the new name from the app.
     */
    public function syncGuardians(Student $student, array $rows): void
    {
        $rows = array_values(array_filter($rows, fn ($r) => filled($r['name'] ?? null) && filled($r['phone'] ?? null)));
        $primaryIndex = collect($rows)->search(fn ($r) => ! empty($r['is_primary']));
        $primaryIndex = $primaryIndex === false ? 0 : $primaryIndex;

        $previous = $student->guardians()->pluck('guardians.id');
        $sync = [];
        foreach ($rows as $i => $row) {
            $phone = NepalPhone::normalize((string) $row['phone']) ?? (string) $row['phone'];
            $guardian = Guardian::firstOrNew(['phone' => $phone]);
            $guardian->fill([
                'name' => $row['name'],
                'email' => array_key_exists('email', $row) ? $row['email'] : $guardian->email,
                'occupation' => array_key_exists('occupation', $row) ? $row['occupation'] : $guardian->occupation,
            ])->save();

            $sync[$guardian->id] = ['relation' => $row['relation'], 'is_primary' => $i === $primaryIndex, 'school_id' => $student->school_id];
        }

        $student->guardians()->sync($sync);

        $removed = $previous->diff(array_keys($sync));
        if ($removed->isNotEmpty()) {
            PushService::rotateStudentTopics([$student->id]);
            Guardian::whereIn('id', $removed)->whereDoesntHave('students')->get()->each(function (Guardian $orphan) {
                $orphan->tokens()->delete();
                $orphan->delete();
            });
        }
    }

    /** The school's chosen numbering; schools that never chose keep the sequential numbers they started with. */
    public function admissionNumberFormat(): AdmissionNumberFormat
    {
        return AdmissionNumberFormat::tryFrom((string) $this->settings->get('admission_number_format')) ?? AdmissionNumberFormat::Sequential;
    }

    /**
     * Use a fixed sequence of random parts (tests), or null to go back to real randomness.
     *
     * @param  (callable(): string)|null  $factory
     */
    public static function createRandomCodesUsing(?callable $factory): void
    {
        self::$randomCodeFactory = $factory;
    }

    /** 6 characters from RANDOM_ALPHABET with at least one letter, so it never reads as a phone or sequence number. */
    public static function randomCode(): string
    {
        if (self::$randomCodeFactory) {
            return (self::$randomCodeFactory)();
        }

        do {
            $code = '';
            for ($i = 0; $i < self::RANDOM_LENGTH; $i++) {
                $code .= self::RANDOM_ALPHABET[random_int(0, strlen(self::RANDOM_ALPHABET) - 1)];
            }
        } while (! preg_match('/[A-Z]/', $code));

        return $code;
    }

    private function createWithAdmissionNumber(array $data): Student
    {
        if (filled($data['admission_no'] ?? null)) {
            return Student::create($data);
        }

        $admittedOn = Carbon::parse($data['admitted_on'] ?? today());
        $bsYear = self::bsYear($admittedOn);

        if ($this->admissionNumberFormat() === AdmissionNumberFormat::Random) {
            return $this->createWithRandomNumber($data, $bsYear);
        }

        // Retry on the rare race where two admissions take the same sequence number.
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $bsYear) {
                    $sequence = (int) Student::withTrashed()->where('admission_year', $bsYear)->lockForUpdate()->max('admission_sequence') + 1;
                    do {
                        $number = sprintf('%d-%04d', $bsYear, $sequence);
                        // A manually entered number may already use this pattern; skip past it.
                        $taken = Student::withTrashed()->where('admission_no', $number)->exists();
                        $sequence += $taken ? 1 : 0;
                    } while ($taken);

                    return Student::create([...$data, 'admission_no' => $number, 'admission_year' => $bsYear, 'admission_sequence' => $sequence]);
                });
            } catch (QueryException $e) {
                if ($attempt >= 3 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }
    }

    /** BS year + random part; a number already used in this school (even by a removed student) is drawn again. */
    private function createWithRandomNumber(array $data, int $bsYear): Student
    {
        for ($attempt = 1; $attempt <= self::RANDOM_ATTEMPTS; $attempt++) {
            $number = $bsYear.'-'.self::randomCode();
            if (Student::withTrashed()->where('admission_no', $number)->exists()) {
                continue;
            }

            try {
                // Its own savepoint, so a clash with a parallel admission can be retried inside an outer transaction.
                return DB::transaction(fn () => Student::create([...$data, 'admission_no' => $number, 'admission_year' => $bsYear, 'admission_sequence' => null]));
            } catch (QueryException $e) {
                if (! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Could not find a free admission number; try again.');
    }

    public static function bsYear(CarbonInterface $date): int
    {
        return (int) (NepaliDate::bs($date, 'Y') ?? $date->year + 57);
    }
}
