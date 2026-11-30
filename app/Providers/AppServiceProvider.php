<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AcademicProgram;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\Faq;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\Page;
use App\Models\StaffMember;
use App\Models\Statistic;
use App\Models\Student;
use App\Models\TeacherProfile;
use App\Models\Testimonial;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Policies\ContentPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\StudentPolicy;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use App\Services\SettingsService;
use App\Services\Sms\SmsRecipients;
use App\Tenancy\CurrentSchool;
use App\View\Composers\ConsoleNavigationComposer;
use App\View\Composers\SiteComposer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /** Commands allowed to run with an unsafe production config, so it can be repaired. */
    private const CONFIG_REPAIR_COMMANDS = ['key:generate', 'config:clear', 'config:cache', 'optimize:clear', 'optimize', 'env:decrypt'];

    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(CurrentSchool::class);
        $this->app->singleton(ModuleManager::class);
    }

    public function boot(): void
    {
        $this->ensureSafeProductionConfig();

        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(6));

        // Values echoed into Markdown mail ({{ }}) stay plain text: a visitor's "[Pay here](https://...)" never becomes a link.
        Markdown::withSecuredEncoding();

        // All website content shares one policy; see ContentPolicy.
        foreach ([
            Page::class, HomepageSection::class, HeroSlide::class, Statistic::class,
            Faq::class, AcademicProgram::class, TeacherProfile::class, Facility::class,
            FacilityImage::class, NewsCategory::class, NewsArticle::class, NoticeCategory::class,
            Notice::class, Event::class, GalleryCategory::class, GalleryAlbum::class,
            GalleryImage::class, Achievement::class, Testimonial::class,
        ] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        Gate::policy(AdmissionInquiry::class, InquiryPolicy::class);
        Gate::policy(ContactInquiry::class, InquiryPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);

        // School abilities limited to school admins (security-sensitive areas).
        Gate::define('manage-users', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('view-audit-log', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        // Website content (CMS): admins and content editors. Used to hide CMS menus from teachers/accountants.
        Gate::define('manage-content', fn (User $user) => $user->is_active && $user->role?->managesContent());

        // School management (docs/05-SCHOOL-MANAGEMENT.md). Section-level scoping lives in Roster.
        Gate::define('manage-school-structure', fn (User $user) => $user->is_active && $user->isSchoolAdmin()); // years, classes, sections
        Gate::define('manage-students', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('view-students', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher, Role::Accountant));
        // Date of birth, address, guardian contact details (Individual Privacy Act 2075).
        Gate::define('view-student-details', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('manage-staff', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        // Timetables: admins and teachers (accountants have no use for them).
        Gate::define('view-timetable', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
        Gate::define('manage-timetable', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('manage-homework', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
        Gate::define('manage-library', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
        Gate::define('manage-transport', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('manage-expenses', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Accountant));
        Gate::define('use-messages', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
        Gate::define('view-analytics', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('view-own-payslips', fn (User $user) => $user->is_active && StaffMember::where('user_id', $user->id)->exists());
        Gate::define('manage-payroll', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Accountant));
        Gate::define('manage-hostel', fn (User $user) => $user->is_active && $user->isSchoolAdmin());
        Gate::define('manage-outpass', fn (User $user) => $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher));
        // SMS broadcasts: school admins to anyone; class teachers to the guardians of their own sections (docs/13-SMS.md).
        Gate::define('send-sms', fn (User $user) => $user->is_active && ($user->isSchoolAdmin() || app(SmsRecipients::class)->classTeacherSectionIds($user) !== []));
        // Platform console.
        Gate::define('manage-platform', fn (User $user) => $user->isPlatformUser());

        Roster::resolveSectionsUsing(function (User $user, ?AcademicYear $year): iterable {
            if (! $user->hasRole(Role::Teacher)) {
                return [];
            }
            $staffId = StaffMember::where('user_id', $user->id)->value('id');
            if (! $staffId) {
                return [];
            }

            $query = TimetableSlot::where('staff_id', $staffId);
            if ($year) {
                $query->where('academic_year_id', $year->id);
            }

            return $query->distinct()->pluck('section_id')->all();
        });

        ResetPassword::createUrlUsing(fn (User $user, string $token) => route($user->isPlatformUser() ? 'console.password.reset' : 'admin.password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]));

        // Per-account lockout is handled in LoginController (with a friendly message);
        // this is a coarse per-IP ceiling against credential stuffing.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        // Mobile app reads: generous per device/IP and per school, so one school's app can't starve others.
        RateLimiter::for('api', fn (Request $request) => [
            Limit::perMinute(120)->by($request->getHost().'|'.$request->ip()),
            Limit::perMinute(3000)->by('school|'.$request->getHost()),
        ]);
        RateLimiter::for('public-forms', fn (Request $request) => [
            Limit::perMinute(3)->by($request->getHost().'|'.$request->ip()),
            Limit::perDay(30)->by($request->getHost().'|'.$request->ip()),
        ]);

        View::composer(['layouts.*', 'site.*', 'admin.*', 'auth.*', 'console.*', 'errors.404'], SiteComposer::class);
        View::composer('layouts.console', ConsoleNavigationComposer::class);
    }

    /**
     * Refuse to run production with debug pages on (they show secrets and children's data)
     * or without an encryption key. The artisan commands that repair the configuration
     * still run, so a bad cached config or a missing key can be fixed on the server.
     *
     * @throws RuntimeException
     */
    private function ensureSafeProductionConfig(): void
    {
        if (! $this->app->isProduction() || $this->app->runningConsoleCommand(self::CONFIG_REPAIR_COMMANDS)) {
            return;
        }

        if (config('app.debug')) {
            config(['app.debug' => false]); // so the refusal itself is not rendered as a debug page

            throw new RuntimeException('Refusing to start: APP_DEBUG is true in production. Set APP_DEBUG=false in .env, then run "php artisan config:cache".');
        }

        if (blank(config('app.key'))) {
            throw new RuntimeException('Refusing to start: APP_KEY is empty in production. Run "php artisan key:generate --force" (on a new install only: changing the key makes existing encrypted data unreadable), then "php artisan config:cache".');
        }
    }
}
