<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelBuilding extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'type',
        'warden_name',
        'warden_phone',
        'address',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }
}
