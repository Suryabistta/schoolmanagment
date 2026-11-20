<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToSchool;

    protected $fillable = ['key', 'value', 'group'];
}
