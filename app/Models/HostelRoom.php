<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelRoom extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'hostel_building_id',
        'room_no',
        'room_type',
        'total_beds',
        'monthly_fee',
    ];

    protected $casts = [
        'total_beds' => 'integer',
        'monthly_fee' => 'decimal:2',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BedAllocation::class);
    }
}
