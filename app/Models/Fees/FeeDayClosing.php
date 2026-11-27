<?php

namespace App\Models\Fees;

use App\Models\User;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A hand-over of a collector's cash for one day, confirmed by an admin. Append-only: handing a day over
 * again adds a row, so each snapshot (cash_total, receipt_count at that moment) is kept.
 */
class FeeDayClosing extends Model
{
    use BelongsToSchool;

    protected $fillable = ['user_id', 'closed_on', 'cash_total', 'receipt_count', 'handed_over_to', 'handed_over_at', 'note'];

    protected function casts(): array
    {
        return ['closed_on' => 'date', 'handed_over_at' => 'datetime', 'cash_total' => 'integer', 'receipt_count' => 'integer'];
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_to');
    }
}
