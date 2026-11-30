<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\ParentMeetingBookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One child's slot at a parent–teacher meeting, booked by a parent. Unique per slot and per child. */
class ParentMeetingBooking extends Model
{
    /** @use HasFactory<ParentMeetingBookingFactory> */
    use BelongsToSchool, HasFactory;

    protected $fillable = ['parent_meeting_id', 'student_id', 'guardian_id', 'slot_at'];

    protected function casts(): array
    {
        return ['slot_at' => 'datetime'];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(ParentMeeting::class, 'parent_meeting_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** Parents can still cancel: the slot is more than the cut-off away. */
    public function canBeCancelled(): bool
    {
        return $this->slot_at->copy()->subHours(ParentMeeting::CANCEL_CUTOFF_HOURS)->isFuture();
    }
}
