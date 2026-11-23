<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/** A school holiday (Dashain, Tihar, local festivals …). Weekly days off (App\Support\SchoolWeek) are not stored. */
class Holiday extends Model
{
    use BelongsToSchool;

    protected $fillable = ['date', 'title'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
