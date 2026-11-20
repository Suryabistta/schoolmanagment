<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'accession_no',
        'title',
        'author',
        'publisher',
        'isbn',
        'category',
        'rack_no',
        'total_copies',
        'available_copies',
        'price',
        'status',
    ];

    protected $casts = [
        'total_copies' => 'integer',
        'available_copies' => 'integer',
        'price' => 'decimal:2',
    ];

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }
}
