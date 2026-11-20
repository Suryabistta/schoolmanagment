<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One staff member's attendance on one day. Unique per staff + date. */
class StaffAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = ['staff_id', 'date', 'status', 'remark', 'marked_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'status' => AttendanceStatus::class];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }
}
