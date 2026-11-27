<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A student's place in one academic year: class, section and roll number.
 * One per student per year; roll numbers are unique per section per year.
 * This is the record attendance, exams and fees should reference (enrollment_id).
 */
class Enrollment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'academic_year_id', 'school_class_id', 'section_id', 'roll_no'];

    protected function casts(): array
    {
        return ['roll_no' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** Elective subjects this student takes this year (compulsory subjects are implied). */
    public function electiveChoices(): HasMany
    {
        return $this->hasMany(ElectiveChoice::class);
    }

    public function scopeInYear(Builder $query, AcademicYear|int $year): Builder
    {
        return $query->where('academic_year_id', $year instanceof AcademicYear ? $year->id : $year);
    }

    public function scopeByRoll(Builder $query): Builder
    {
        return $query->orderByRaw('roll_no is null')->orderBy('roll_no');
    }
}
