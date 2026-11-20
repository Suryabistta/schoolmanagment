<?php

namespace App\Models;

use App\Models\Concerns\IsInquiry;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AdmissionInquiry extends Model
{
    use BelongsToSchool, IsInquiry;

    public const REFERENCE_PREFIX = 'ADM';

    protected $fillable = [
        'reference', 'sequence', 'bs_year', 'guardian_name', 'student_name', 'phone', 'email',
        'applying_grade', 'previous_school', 'message', 'status', 'admin_notes', 'handled_by', 'ip', 'user_agent',
    ];
}
