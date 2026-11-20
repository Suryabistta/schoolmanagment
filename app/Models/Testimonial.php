<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use BelongsToSchool, Publishable;

    protected $fillable = ['name', 'relationship', 'photo', 'body', 'status', 'sort_order'];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function photoUrl(): ?string
    {
        return MediaService::url($this->photo);
    }
}
