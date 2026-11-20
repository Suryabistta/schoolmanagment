<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scheduled period for a section within an academic year.
 * Sunday to Friday (1=Sunday, 6=Friday; Saturday is weekly holiday in Nepal).
 */
class TimetableSlot extends Model
{
    use BelongsToSchool;

    public const DAYS = [
        1 => ['en' => 'Sunday', 'np' => 'आइतबार', 'short' => 'Sun'],
        2 => ['en' => 'Monday', 'np' => 'सोमबार', 'short' => 'Mon'],
        3 => ['en' => 'Tuesday', 'np' => 'मङ्गलबार', 'short' => 'Tue'],
        4 => ['en' => 'Wednesday', 'np' => 'बुधबार', 'short' => 'Wed'],
        5 => ['en' => 'Thursday', 'np' => 'बिहीबार', 'short' => 'Thu'],
        6 => ['en' => 'Friday', 'np' => 'शुक्रबार', 'short' => 'Fri'],
    ];

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'staff_id',
        'day_of_week',
        'period_number',
        'type',
        'starts_at',
        'ends_at',
        'room_no',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'period_number' => 'integer',
        ];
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }

    public function dayName(bool $nepali = false): string
    {
        return self::DAYS[$this->day_of_week][$nepali ? 'np' : 'en'] ?? 'Day '.$this->day_of_week;
    }

    public function formattedTimeRange(): string
    {
        $start = substr((string) $this->starts_at, 0, 5);
        $end = substr((string) $this->ends_at, 0, 5);

        return "{$start} - {$end}";
    }

    public function scopeInYear(Builder $query, AcademicYear|int $year): Builder
    {
        return $query->where('academic_year_id', $year instanceof AcademicYear ? $year->id : $year);
    }

    public function scopeForSection(Builder $query, Section|int $section): Builder
    {
        return $query->where('section_id', $section instanceof Section ? $section->id : $section);
    }

    public function scopeForTeacher(Builder $query, StaffMember|int $staff): Builder
    {
        return $query->where('staff_id', $staff instanceof StaffMember ? $staff->id : $staff);
    }
}
