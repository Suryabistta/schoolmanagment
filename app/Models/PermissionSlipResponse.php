<?php

namespace App\Models;

use App\Enums\SlipDecision;
use App\Tenancy\BelongsToSchool;
use Database\Factories\PermissionSlipResponseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent's answer to a permission slip for one child, with an optional note. */
class PermissionSlipResponse extends Model
{
    /** @use HasFactory<PermissionSlipResponseFactory> */
    use BelongsToSchool, HasFactory;

    protected $fillable = ['permission_slip_id', 'student_id', 'guardian_id', 'decision', 'note'];

    protected function casts(): array
    {
        return ['decision' => SlipDecision::class];
    }

    public function slip(): BelongsTo
    {
        return $this->belongsTo(PermissionSlip::class, 'permission_slip_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
