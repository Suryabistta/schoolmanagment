<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\ParentMeetingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A parent–teacher meeting day: one teacher, a time window cut into equal slots, for the parents of
 * one or more sections. Rules (who books, cut-offs): App\Services\Meetings\MeetingService.
 */
class ParentMeeting extends Model
{
    /** @use HasFactory<ParentMeetingFactory> */
    use BelongsToSchool, HasFactory;

    /** Parents may cancel a booking until this many hours before its slot. */
    public const CANCEL_CUTOFF_HOURS = 2;

    /** One meeting day is at most this many slots (8 hours of 5-minute slots). */
    public const MAX_SLOTS = 96;

    protected $fillable = ['teacher_id', 'created_by', 'title', 'starts_at', 'ends_at', 'slot_minutes', 'location'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'slot_minutes' => 'integer'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'parent_meeting_section');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ParentMeetingBooking::class);
    }

    /** Not finished yet. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('ends_at', '>=', now());
    }

    public function isOver(): bool
    {
        return $this->ends_at->isPast();
    }

    public function displayTitle(): string
    {
        return $this->title ?: __('Parent–teacher meeting');
    }

    /**
     * Start of every slot, in order. A slot that would run past the end is left out.
     *
     * @return list<Carbon>
     */
    public function slots(): array
    {
        $slots = [];
        $step = max(1, $this->slot_minutes);
        for ($at = $this->starts_at->copy(); $at->copy()->addMinutes($step)->lte($this->ends_at) && count($slots) < self::MAX_SLOTS; $at->addMinutes($step)) {
            $slots[] = $at->copy();
        }

        return $slots;
    }
}
