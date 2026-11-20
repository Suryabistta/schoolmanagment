<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'bus_no',
        'model',
        'capacity',
        'driver_name',
        'driver_phone',
        'helper_name',
        'helper_phone',
        'status',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class);
    }
}
