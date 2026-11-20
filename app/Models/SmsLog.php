<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    use BelongsToSchool;

    protected $table = 'sms_logs';

    protected $fillable = [
        'school_id',
        'recipient_phone',
        'recipient_name',
        'recipient_type',
        'message',
        'gateway',
        'status',
        'purpose',
        'error_message',
        'batch_id',
    ];

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }
}
