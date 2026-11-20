<?php

namespace App\Models;

use App\Enums\StaffStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Internal staff record (HR-style). Separate from the public "Our team" TeacherProfile,
 * which it may optionally link to. Linking a users account lets the person sign in
 * and lets Roster find the sections they teach.
 */
class StaffMember extends Model
{
    use BelongsToSchool;

    protected $table = 'staff';

    protected $fillable = ['user_id', 'teacher_profile_id', 'name', 'designation', 'department', 'phone', 'email', 'joined_on', 'status'];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'status' => StaffStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    /** Sections where this person is the class teacher. */
    public function classSections(): HasMany
    {
        return $this->hasMany(Section::class, 'class_teacher_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', StaffStatus::Left->value);
    }
}
