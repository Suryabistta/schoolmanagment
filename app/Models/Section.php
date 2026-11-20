<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A division of a class ("A", "B"). Attendance, exams and fees key off section + academic year via enrollments. */
class Section extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_class_id', 'name', 'class_teacher_id', 'capacity'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'class_teacher_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** "Grade 5 – A". Requires schoolClass to be loaded. */
    public function label(): string
    {
        return $this->schoolClass->label().' – '.$this->name;
    }
}
