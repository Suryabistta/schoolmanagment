<?php

use App\Http\Controllers\TlsCheckController;
use App\Http\Middleware\EnforceSupportSession;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\RequireModule;
use App\Http\Middleware\RequirePlatformUser;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetSiteLocale;
use App\Http\Middleware\ValidateSchoolSignature;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

$isConsole = fn (Request $request) => (bool) $request->attributes->get('platform_console');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Platform console: only on admin.{central_domain}.
            Route::middleware('web')
                ->domain(config('tenancy.console_subdomain').'.'.config('tenancy.central_domain'))
                ->name('console.')
                ->group(base_path('routes/platform.php'));

            // Platform-wide API (school directory for the shared mobile app): console host, no school.
            Route::middleware(['api', IdentifyTenant::class, 'throttle:api'])
                ->domain(config('tenancy.console_subdomain').'.'.config('tenancy.central_domain'))
                ->prefix('api/v1')->name('api.platform.')
                ->group(base_path('routes/api-platform.php'));

            // Per-school public API: same host as the school's website, behind the "api" module switch.
            Route::middleware(['api', IdentifyTenant::class, 'tenant', 'module:api', 'throttle:api'])
                ->prefix('api/v1')->name('api.')
                ->group(base_path('routes/api.php'));

            // School websites and school admin: any host that resolves to a school.
            Route::middleware(['web', 'tenant', SetSiteLocale::class])->group(base_path('routes/web.php'));
            Route::middleware(['web', 'tenant'])->prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));

            // Called by the web server (Caddy on-demand TLS) before issuing a certificate. No session, no tenant.
            Route::get('internal/tls-check', TlsCheckController::class)
                ->middleware('throttle:60,1')->name('tls-check');
        },
    )
    ->withMiddleware(function (Middleware $middleware) use ($isConsole): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureUserIsActive::class,
            'tenant' => RequireTenant::class,
            'module' => RequireModule::class,
            'platform' => RequirePlatformUser::class,
            'support' => EnforceSupportSession::class,
            'two-factor' => RequireTwoFactor::class,
        ]);
        // Which proxies to believe comes from TRUSTED_PROXIES (config/trustedproxy.php, read per request:
        // config is not loaded yet here). Only the visitor's IP and the scheme are taken from them; the host
        // and port never are, because the host decides which school is served.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        // Read by error pages that render before the session starts; holds only 'en' or 'ne'.
        $middleware->encryptCookies(except: [SetSiteLocale::COOKIE]);
        $middleware->web(prepend: [IdentifyTenant::class], append: [SecurityHeaders::class]);
        // The school must be known before a token's owner is loaded (owners are school-scoped).
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: IdentifyTenant::class);
        // Signed document and photo links: the signature is checked before route-model binding, so an unsigned
        // or edited link gets the same 403 whether or not the record it names exists.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ValidateSchoolSignature::class);
        $middleware->api(append: [SecurityHeaders::class, SetApiLocale::class]);
        $middleware->redirectGuestsTo(fn (Request $r) => route($isConsole($r) ? 'console.login' : 'admin.login'));
        $middleware->redirectUsersTo(fn (Request $r) => route($isConsole($r) ? 'console.dashboard' : 'admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Gateway secrets must never be copied into the session as "old input" when a form fails validation.
        $exceptions->dontFlash(['fees_esewa_secret_key', 'fees_khalti_secret_key', 'sparrow_token', 'aakash_auth_token']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
