<?php

namespace App\Models;

use App\Models\Concerns\IsInquiry;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ContactInquiry extends Model
{
    use BelongsToSchool, IsInquiry;

    public const REFERENCE_PREFIX = 'MSG';

    protected $fillable = [
        'reference', 'sequence', 'bs_year', 'name', 'email', 'phone', 'subject', 'message',
        'status', 'admin_notes', 'handled_by', 'ip', 'user_agent',
    ];
}
