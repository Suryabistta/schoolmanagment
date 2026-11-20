<?php

namespace App\Tenancy;

use App\Models\School;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes a model school-owned: every query is limited to the current school and new
 * rows get its school_id. With no current school, queries throw instead of leaking.
 * Cross-school access (platform console only) must opt out explicitly with
 * Model::withoutGlobalScope(SchoolScope::class).
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model) {
            $model->school_id ??= app(CurrentSchool::class)->getOrFail()->id;
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
