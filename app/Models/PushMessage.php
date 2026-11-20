<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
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

    protected $fillable = ['channel', 'title', 'body', 'pushable_type', 'pushable_id', 'status', 'error', 'sent_by', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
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
