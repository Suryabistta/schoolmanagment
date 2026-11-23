<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Platform → all schools' admins. Not school-scoped. */
class PlatformAnnouncement extends Model
{
    protected $fillable = ['title', 'body', 'level', 'ends_at', 'created_by'];

    protected function casts(): array
    {
        return ['ends_at' => 'datetime'];
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
