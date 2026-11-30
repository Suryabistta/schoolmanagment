<?php

namespace App\Models;

use App\Services\MediaService;
use App\Support\NepaliDate;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Daily Homework & Digital Diary.
 * Created by subject teachers or school admins for a specific section & subject.
 */
class Homework extends Model
{
    use BelongsToSchool;

    protected $table = 'homework';

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'staff_id',
        'title',
        'description',
        'assigned_on',
        'due_on',
        'due_on_bs',
        'attachment',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_on' => 'date',
            'due_on' => 'date',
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

    /** Photos of the finished work sent from the app, one per student (HomeworkSubmissions). */
    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    /** For the admin panel: served to signed-in staff (see routes/admin/homework.php). */
    public function attachmentUrl(): ?string
    {
        return $this->attachment ? route('admin.homework.attachment', $this) : null;
    }

    /** For the mobile app: a short-lived signed link (no sign-in needed). */
    public function signedAttachmentUrl(): ?string
    {
        return $this->attachment ? MediaService::signedRoute('media.homework', ['homework' => $this->id]) : null;
    }

    public function formattedDue(): string
    {
        return NepaliDate::format($this->due_on, 'both');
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
