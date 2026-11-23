<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PushMessage extends Model
{
    use BelongsToSchool;

    public const CHANNELS = [
        'notices' => 'Notices',
        'news' => 'News',
        'events' => 'Events',
        'announcements' => 'Announcements',
    ];

    protected $fillable = ['channel', 'title', 'body', 'link_url', 'image', 'school_class_id', 'section_id', 'pushable_type', 'pushable_id', 'status', 'error', 'sent_by', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function isForEveryone(): bool
    {
        return $this->school_class_id === null && $this->section_id === null;
    }

    /** Absolute image URL (uploaded file, or a news/event image), or null. */
    public function imageUrl(): ?string
    {
        return public_url($this->image);
    }

    /** "Everyone", "Grade 5" or "Grade 5 – A". */
    public function audienceLabel(): string
    {
        return match (true) {
            $this->section_id !== null => trim(($this->section?->schoolClass?->name ?? '').' – '.($this->section?->name ?? '')),
            $this->school_class_id !== null => (string) $this->schoolClass?->name,
            default => 'Everyone',
        };
    }

    /** Messages a family of this enrollment may see: everyone's plus their class's and section's. */
    public function scopeVisibleToEnrollment(Builder $query, ?Enrollment $enrollment): Builder
    {
        return $query->where(function (Builder $q) use ($enrollment) {
            $q->where(fn ($q) => $q->whereNull('school_class_id')->whereNull('section_id'));
            if ($enrollment) {
                $q->orWhere(fn ($q) => $q->where('school_class_id', $enrollment->school_class_id)->whereNull('section_id'))
                    ->orWhere('section_id', $enrollment->section_id);
            }
        });
    }

    public function pushable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
