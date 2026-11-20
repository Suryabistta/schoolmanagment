<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Services\Fees\Gateways\GatewayManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/** Fees module (docs/08-FEES.md): abilities, rate limits and gateway registry. */
class FeesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GatewayManager::class);
    }

    public function boot(): void
    {
        // Accountants run fees day to day; school admins can do everything; teachers/editors nothing.
        Gate::define('manage-fees', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Accountant));
        // Sensitive actions: gateway credentials, cancelling receipts, approving deposits, cash hand-over.
        Gate::define('administer-fees', fn (User $user) => $user->is_active && $user->isSchoolAdmin());

        // Public "pay your fee" lookup: guessing admission no + date of birth must be slow.
        RateLimiter::for('fee-lookup', fn (Request $request) => [
            Limit::perMinute(5)->by('fee|'.$request->getHost().'|'.$request->ip()),
            Limit::perDay(40)->by('fee-day|'.$request->getHost().'|'.$request->ip()),
        ]);
    }
}
