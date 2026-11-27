<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An elective subject a student takes in one academic year (via the enrollment). */
class ElectiveChoice extends Model
{
    use BelongsToSchool;

    protected $fillable = ['enrollment_id', 'subject_id'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
