<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Per-school module override (forces a module on or off regardless of plan). */
class SchoolModule extends Model
{
    protected $primaryKey = null;

    public $incrementing = false;

    protected $fillable = ['school_id', 'module_key', 'enabled', 'changed_by'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
