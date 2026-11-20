<?php

namespace App\Models;

use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityImage extends Model
{
    use BelongsToSchool;

    protected $fillable = ['facility_id', 'path', 'caption', 'sort_order'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function url(): ?string
    {
        return MediaService::url($this->path);
    }
}
