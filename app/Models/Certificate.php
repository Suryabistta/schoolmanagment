<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use BelongsToSchool;

    public const TYPES = [
        'character' => 'Character Certificate (चारित्रिक प्रमाणपत्र)',
        'transfer' => 'Transfer Certificate (स्थानान्तरण प्रमाणपत्र)',
        'bonafide' => 'Bonafide / Recommendation (अध्ययनरत सिफारिस)',
    ];

    protected $fillable = [
        'student_id', 'academic_year_id', 'type', 'certificate_no',
        'issued_on', 'bs_date', 'class_name', 'gpa', 'conduct',
        'reason_for_leaving', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
