<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NoticeCategory extends Model
{
    use BelongsToSchool, HasSlug;

    public const DEFAULTS = ['General', 'Admission', 'Examination', 'Holiday', 'Important Announcement', 'Events', 'Other'];

    protected $fillable = ['name', 'slug', 'sort_order'];

    protected function slugSource(): string
    {
        return 'name';
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class, 'category_id');
    }
}
