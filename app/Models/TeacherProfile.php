<?php

namespace App\Models;

use App\Enums\TeamGroup;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherProfile extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = ['name', 'photo', 'designation', 'group', 'qualification', 'experience', 'bio', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['group' => TeamGroup::class, 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function photoUrl(): ?string
    {
        return MediaService::url($this->photo);
    }
}
