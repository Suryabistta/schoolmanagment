<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BedAllocation extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'hostel_room_id',
        'student_id',
        'academic_year_id',
        'bed_no',
        'allocated_at',
        'vacated_at',
        'status',
    ];

    protected $casts = [
        'allocated_at' => 'date',
        'vacated_at' => 'date',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
