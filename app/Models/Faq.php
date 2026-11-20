<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use BelongsToSchool;

    protected $fillable = ['question', 'answer', 'group', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query, string $group = 'admission'): Builder
    {
        return $query->where('group', $group)->where('is_active', true)->orderBy('sort_order');
    }
}
