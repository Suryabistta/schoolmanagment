<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Messages between one parent and one teacher about one child (App\Services\Messaging\ConversationService). */
class Conversation extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'guardian_id', 'user_id', 'last_message_at', 'last_message_preview', 'guardian_unread', 'staff_unread'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'guardian_unread' => 'integer', 'staff_unread' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }
}
