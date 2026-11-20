<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryCategory extends Model
{
    use BelongsToSchool, HasSlug;

    public const DEFAULTS = [
        'Annual Function', 'Sports Week', 'Science Exhibition', 'Cultural Activities',
        'Educational Tours', 'Classroom Activities', 'Graduation and Farewell', 'Other Activities',
    ];

    protected $fillable = ['name', 'slug', 'sort_order'];

    protected function slugSource(): string
    {
        return 'name';
    }

    public function albums(): HasMany
    {
        return $this->hasMany(GalleryAlbum::class, 'category_id');
    }
}
