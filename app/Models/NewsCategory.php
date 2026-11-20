<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsCategory extends Model
{
    use BelongsToSchool, HasSlug;

    protected $fillable = ['name', 'slug'];

    protected function slugSource(): string
    {
        return 'name';
    }

    public function articles(): HasMany
    {
        return $this->hasMany(NewsArticle::class, 'category_id');
    }
}
