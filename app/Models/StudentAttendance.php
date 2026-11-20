<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One student's attendance on one day. Unique per enrollment + date. */
class StudentAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = ['enrollment_id', 'section_id', 'academic_year_id', 'date', 'status', 'remark', 'marked_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'status' => AttendanceStatus::class];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
