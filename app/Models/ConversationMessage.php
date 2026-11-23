<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ConversationMessage extends Model
{
    use BelongsToSchool;

    public const UPDATED_AT = null;

    protected $fillable = ['conversation_id', 'sender', 'body', 'attachment'];

    public function attachmentUrl(): ?string
    {
        return $this->attachment ? public_url(Storage::disk('public')->url($this->attachment)) : null;
    }
}
