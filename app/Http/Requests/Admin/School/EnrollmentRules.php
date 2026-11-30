<?php

namespace App\Http\Requests\Admin\School;

use App\Models\Enrollment;
use App\Models\Section;

/** Shared rules for picking a year + section + roll number. */
trait EnrollmentRules
{
    /** @param  bool  $required  whether an enrollment must be given */
    protected function enrollmentRules(bool $required, ?int $ignoreStudentId = null): array
    {
        return [
            'academic_year_id' => [$required ? 'required' : 'nullable', 'integer', $this->existsInSchool('academic_years')],
            'section_id' => ['required_with:academic_year_id', 'nullable', 'integer', $this->existsInSchool('sections')],
            'roll_no' => ['nullable', 'integer', 'min:1', 'max:9999', function ($attribute, $value, $fail) use ($ignoreStudentId) {
                $taken = Enrollment::where('section_id', $this->input('section_id'))
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('roll_no', $value)
                    ->when($ignoreStudentId, fn ($q) => $q->where('student_id', '!=', $ignoreStudentId))
                    ->exists();
                if ($taken) {
                    $fail(__('Roll number :roll is already taken in this section for that year.', ['roll' => $value]));
                }
            }],
        ];
    }

    public function enrollmentData(): ?array
    {
        if (! $this->filled('academic_year_id') || ! $this->filled('section_id')) {
            return null;
        }

        return [
            'academic_year_id' => (int) $this->input('academic_year_id'),
            'section_id' => (int) $this->input('section_id'),
            'roll_no' => $this->filled('roll_no') ? (int) $this->input('roll_no') : null,
        ];
    }

    public function section(): ?Section
    {
        return $this->filled('section_id') ? Section::find($this->input('section_id')) : null;
    }
}
