<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Parent or guardian. Shared between siblings (matched by phone within the school). */
class Guardian extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'phone', 'email', 'occupation'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot(['relation', 'is_primary', 'school_id'])->withTimestamps();
    }
}
