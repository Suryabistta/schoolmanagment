<?php

namespace App\Models;

use App\Enums\StudentStatus;
use App\Tenancy\BelongsToSchool;
use Database\Factories\PermissionSlipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A consent form (school trip, photo use …) parents answer per child: Allow or Decline, until the
 * due date. Audience as for notices: everyone, one class (all its sections) or one section.
 */
class PermissionSlip extends Model
{
    /** @use HasFactory<PermissionSlipFactory> */
    use BelongsToSchool, HasFactory;

    protected $fillable = ['title', 'details', 'school_class_id', 'section_id', 'due_on', 'requires_response', 'created_by'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'requires_response' => 'boolean'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PermissionSlipResponse::class);
    }

    /** Parents can still answer (until the end of the due date). */
    public function isOpen(): bool
    {
        return $this->due_on->gte(today());
    }

    public function isForEveryone(): bool
    {
        return $this->school_class_id === null && $this->section_id === null;
    }

    /** "Grade 5 – A", "Grade 5", or null for everyone. Needs schoolClass / section.schoolClass loaded. */
    public function audienceLabel(): ?string
    {
        return match (true) {
            $this->section !== null => $this->section->label(),
            $this->schoolClass !== null => $this->schoolClass->label(),
            default => null,
        };
    }

    /** Slips meant for a student with this enrollment: everyone's, their class's and their section's. */
    public function scopeForEnrollment(Builder $query, Enrollment $enrollment): Builder
    {
        return $query->where(function (Builder $q) use ($enrollment) {
            $q->where(fn ($q) => $q->whereNull('school_class_id')->whereNull('section_id'))
                ->orWhere(fn ($q) => $q->where('school_class_id', $enrollment->school_class_id)->whereNull('section_id'))
                ->orWhere('section_id', $enrollment->section_id);
        });
    }

    public function isFor(Enrollment $enrollment): bool
    {
        return $this->isForEveryone()
            || ($this->section_id === null && $this->school_class_id === $enrollment->school_class_id)
            || $this->section_id === $enrollment->section_id;
    }

    /**
     * Current-year enrollments of the active students this slip is for.
     *
     * @return Builder<Enrollment>
     */
    public function audienceEnrollments(): Builder
    {
        return Enrollment::query()
            ->whereIn('academic_year_id', AcademicYear::current()->select('id'))
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active->value))
            ->when($this->section_id, fn ($q) => $q->where('section_id', $this->section_id))
            ->when(! $this->section_id && $this->school_class_id, fn ($q) => $q->where('school_class_id', $this->school_class_id));
    }
}
