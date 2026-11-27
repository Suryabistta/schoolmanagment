<?php

namespace App\Models;

use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/** One parent-teacher chat message; its photo (attachment) is kept on the private disk. */
class ConversationMessage extends Model
{
    use BelongsToSchool;

    public const UPDATED_AT = null;

    protected $fillable = ['conversation_id', 'sender', 'body', 'attachment'];

    /** For the admin panel: served to staff who may read the conversation. */
    public function attachmentUrl(): ?string
    {
        return $this->attachment ? route('admin.messages.photo', ['conversation' => $this->conversation_id, 'message' => $this->id]) : null;
    }

    /** For the mobile app: a short-lived signed link (no sign-in needed). */
    public function signedAttachmentUrl(): ?string
    {
        return $this->attachment ? MediaService::signedRoute('media.message-photo', ['message' => $this->id]) : null;
    }
}
