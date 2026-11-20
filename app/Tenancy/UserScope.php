<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Users are visible only in their own context: a school's users on that school's
 * hosts, platform staff (school_id null) everywhere else. This is what stops a
 * school admin signing in to another school or to the platform console.
 */
class UserScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $school = app(CurrentSchool::class)->get();

        $school
            ? $builder->where($model->qualifyColumn('school_id'), $school->id)
            : $builder->whereNull($model->qualifyColumn('school_id'));
    }
}
