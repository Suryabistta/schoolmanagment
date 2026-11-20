<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Services\Exams\GradeCalculator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Exams & results (docs/07-EXAMS.md): grading scale binding and abilities. */
class ExamsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GradeCalculator::class, fn () => GradeCalculator::fromConfig());
    }

    public function boot(): void
    {
        // Subjects, terms, teacher assignments, results, publishing, export.
        Gate::define('manage-exams', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        // Marks entry; teachers are further limited to their assigned subjects/sections (ExamAccess).
        Gate::define('enter-marks', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
    }
}
