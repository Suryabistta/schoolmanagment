<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

/**
 * A pupil. Personal data (Individual Privacy Act 2075): keep it minimal; date of birth,
 * address and guardian contact details are shown to school admins only (gate "view-student-details").
 * Create through App\Services\SchoolManagement\StudentService so the admission number is generated safely.
 */
class Student extends Model implements AuthenticatableContract
{
    use Authenticatable, BelongsToSchool, HasApiTokens, SoftDeletes;

    protected $fillable = [
        'admission_no', 'admission_year', 'admission_sequence', 'first_name', 'last_name', 'name_np',
        'gender', 'blood_group', 'emis_no', 'birth_registration_no', 'date_of_birth', 'photo', 'address', 'status', 'admitted_on',
    ];

    protected $hidden = ['app_pin'];

    /** Mirrors the column default, so a model created in this request derives its push topic (PushService). */
    protected $attributes = ['push_topic_version' => 0];

    /** The app PIN (hashed) is the student's password; there are no remember-me sessions. */
    public function getAuthPasswordName(): string
    {
        return 'app_pin';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function hasAppAccess(): bool
    {
        return $this->app_pin !== null;
    }

    protected function casts(): array
    {
        return [
            'app_pin_set_at' => 'datetime',
            'last_app_login_at' => 'datetime',
            'gender' => Gender::class,
            'status' => StudentStatus::class,
            'date_of_birth' => 'date',
            'admitted_on' => 'date',
            'erased_at' => 'datetime',
        ];
    }

    /** Personal data erased (App\Services\Privacy\StudentEraser); only the school's records remain. */
    public function isErased(): bool
    {
        return $this->erased_at !== null;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Enrollment in the school's current academic year (if any). */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)->whereIn('academic_year_id', AcademicYear::current()->select('id'));
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)->withPivot(['relation', 'is_primary', 'school_id'])->withTimestamps()
            ->orderByPivot('is_primary', 'desc');
    }

    public function primaryGuardian(): ?Guardian
    {
        return $this->guardians()->wherePivot('is_primary', true)->first() ?? $this->guardians()->first();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', StudentStatus::Active->value);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
            ->orWhere('name_np', 'like', $like)->orWhere('admission_no', 'like', $like));
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    /** For the admin panel: served to signed-in staff allowed to see this student. */
    public function photoUrl(): ?string
    {
        return $this->photo ? route('admin.students.photo', $this) : null;
    }

    /** For the mobile app and the ID-card check page: a short-lived signed link (no sign-in needed). */
    public function signedPhotoUrl(): ?string
    {
        return $this->photo ? MediaService::signedRoute('media.student-photo', ['student' => $this->id]) : null;
    }

    /** For PDFs (mPDF reads the image itself). */
    public function photoDataUri(): ?string
    {
        return MediaService::dataUri($this->photo);
    }
}
