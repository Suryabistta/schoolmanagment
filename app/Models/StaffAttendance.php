<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One staff member's attendance on one day. Unique per staff + date. Marked by the office on the web
 * (source "web"), or by the staff member checking in from the app (source "app", with check-in/out times;
 * App\Services\Attendance\StaffCheckIn). The office's mark always wins.
 */
class StaffAttendance extends Model
{
    use BelongsToSchool;

    public const SOURCE_WEB = 'web';

    public const SOURCE_APP = 'app';

    protected $fillable = ['staff_id', 'date', 'status', 'remark', 'marked_by', 'check_in_at', 'check_out_at', 'source'];

    protected function casts(): array
    {
        return ['date' => 'date', 'status' => AttendanceStatus::class, 'check_in_at' => 'datetime', 'check_out_at' => 'datetime'];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }
}
