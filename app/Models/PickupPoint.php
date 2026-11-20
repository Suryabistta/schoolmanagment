<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupPoint extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'transport_route_id',
        'stop_name',
        'pickup_time',
        'drop_time',
        'monthly_fare',
        'order',
    ];

    protected $casts = [
        'monthly_fare' => 'decimal:2',
        'order' => 'integer',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }
}
