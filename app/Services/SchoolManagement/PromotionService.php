<?php

namespace App\Services\SchoolManagement;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Exams\Electives;
use App\Services\Push\PushService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Year-end promotion: moves students enrolled in (from-year, class[, section]) into
 * (to-year, class[, section]). Without a target section, each student goes to the
 * section with the same name in the target class (A → A), else the class's first section.
 * Passing no target class graduates them instead (status "graduated", no new enrollment).
 * Elective choices carry over to matching electives of the target class (Electives::carryOver).
 */
class PromotionService
{
    public function __construct(private AuditLogger $audit, private Electives $electives) {}

    /**
     * @param  list<int>|null  $studentIds  null = every active student in the source
     * @return array{promoted: int, graduated: int, skipped: int}
     */
    public function promote(
        AcademicYear $fromYear,
        SchoolClass $fromClass,
        ?Section $fromSection,
        AcademicYear $toYear,
        ?SchoolClass $toClass,
        ?Section $toSection = null,
        ?array $studentIds = null,
        bool $keepRollNumbers = false,
    ): array {
        if ($toClass && $fromYear->is($toYear)) {
            throw ValidationException::withMessages(['to_year_id' => 'Choose a different academic year to promote into.']);
        }
        if ($toSection && $toClass && (int) $toSection->school_class_id !== (int) $toClass->id) {
            throw ValidationException::withMessages(['to_section_id' => 'That section does not belong to the target class.']);
        }

        $sources = Enrollment::inYear($fromYear)->where('school_class_id', $fromClass->id)
            ->when($fromSection, fn ($q) => $q->where('section_id', $fromSection->id))
            ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active->value))
            ->with(['student', 'section'])
            ->get()
            ->sortBy(fn (Enrollment $e) => mb_strtolower($e->student->first_name.' '.$e->student->last_name));

        $result = ['promoted' => 0, 'graduated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($sources, $toYear, $toClass, $toSection, $keepRollNumbers, &$result) {
            if (! $toClass) {
                Student::whereIn('id', $sources->pluck('student_id'))->update(['status' => StudentStatus::Graduated->value]);
                PushService::rotateStudentTopics($sources->pluck('student_id'));
                $result['graduated'] = $sources->count();

                return;
            }

            $targetSections = $toClass->sections()->get();
            if ($targetSections->isEmpty()) {
                throw ValidationException::withMessages(['to_class_id' => 'The target class has no sections yet. Add a section first.']);
            }
            $promoted = [];
            $alreadyEnrolled = Enrollment::inYear($toYear)->whereIn('student_id', $sources->pluck('student_id'))->pluck('student_id')->flip();
            $usedRolls = Enrollment::inYear($toYear)->whereIn('section_id', $targetSections->pluck('id'))->whereNotNull('roll_no')
                ->get(['section_id', 'roll_no'])->groupBy('section_id')->map(fn ($g) => $g->pluck('roll_no')->flip()->all())->all();

            foreach ($sources as $source) {
                if (isset($alreadyEnrolled[$source->student_id])) {
                    $result['skipped']++;

                    continue;
                }

                $section = $toSection
                    ?? $targetSections->firstWhere('name', $source->section->name)
                    ?? $targetSections->first();

                $roll = null;
                if ($keepRollNumbers && $source->roll_no && ! isset($usedRolls[$section->id][$source->roll_no])) {
                    $roll = $source->roll_no;
                } elseif (! $keepRollNumbers) {
                    $roll = empty($usedRolls[$section->id]) ? 1 : max(array_keys($usedRolls[$section->id])) + 1;
                }
                if ($roll) {
                    $usedRolls[$section->id][$roll] = true;
                }

                $promoted[$source->id] = Enrollment::create([
                    'student_id' => $source->student_id,
                    'academic_year_id' => $toYear->id,
                    'school_class_id' => $toClass->id,
                    'section_id' => $section->id,
                    'roll_no' => $roll,
                ]);
                $result['promoted']++;
            }

            // Elective subjects carry over when the new class has the same subject (docs/07-EXAMS.md).
            $this->electives->carryOver($promoted, $toClass);
        });

        $this->audit->log('students.promoted', $toYear, [
            'from_year' => $fromYear->name, 'from_class' => $fromClass->label(), 'to_class' => $toClass?->label() ?? 'graduated', ...$result,
        ]);

        return $result;
    }
}
