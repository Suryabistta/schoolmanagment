<?php

namespace App\Services\Mobile;

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Rules\NepalPhone;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use App\Tenancy\SchoolScope;
use App\Tenancy\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Central sign-in for the shared mobile app. The person types only who they are and their secret;
 * for staff and parents the school is worked out from their account, so the app need not ask "which school?".
 *
 * - Staff: email + their web-admin password (school admins and teachers only).
 * - Parents: phone + the app PIN the school issued them.
 * - Students: admission number + PIN, always with the school picked in the app (admission numbers
 *   such as 2083-0001 repeat in every school, so one PIN must never be tried against all of them).
 *
 * One person can belong to several schools (a parent with children in two schools, a teacher who
 * teaches at two). Every matching account gets its own token, valid only on that school's API.
 * The app may also send the school code for phones and emails; then only that school is searched.
 */
class MobileAuthService
{
    public const TOKEN_NAME = 'mobile';

    /** Most accounts one sign-in checks: a phone shared by many schools must not cost unbounded bcrypt work. */
    public const MAX_CANDIDATES = 5;

    public function __construct(private ModuleManager $modules, private CurrentSchool $current) {}

    /**
     * @return list<array{token: string, role: string, name: string, subtitle: string, school: array<string, string>}>
     *                                                                                                                 Empty when the details do not match (callers must not reveal which part was wrong).
     */
    public function attempt(string $login, string $secret, string $device = 'Mobile app', ?string $schoolCode = null): array
    {
        $login = trim($login);
        $type = self::loginType($login);
        $school = filled($schoolCode) ? School::where('subdomain', mb_strtolower(trim($schoolCode)))->first() : null;

        $candidates = match (true) {
            filled($schoolCode) && $school === null => collect(), // an unknown school answers like wrong details
            $type === 'email' => $this->staff($login, $school),
            $school !== null => $this->guardians($login, $school)->concat($this->students($login, $school)),
            $type === 'phone' => $this->guardians($login),
            default => collect(), // an admission number is never looked up across schools
        };
        $candidates = $candidates->take(self::MAX_CANDIDATES);

        $matched = $candidates->filter(fn (Model $account) => Hash::check($secret, $this->hashOf($account)));
        if ($candidates->isEmpty()) {
            // Same work as a real check, so response time does not reveal whether the login exists.
            Hash::check($secret, '$2y$12$'.str_repeat('a', 53));
        }

        return $matched
            ->filter(fn (Model $account) => $this->schoolAllowsApp($account->school))
            ->map(fn (Model $account) => $this->issue($account, $device))
            ->values()
            ->all();
    }

    /**
     * How a typed login is read. Anything that is neither an email nor clearly a phone number is an
     * admission number, which needs the school.
     *
     * @return 'email'|'phone'|'admission'
     */
    public static function loginType(string $login): string
    {
        $login = trim($login);
        if (str_contains($login, '@')) {
            return 'email';
        }

        // "2083-0001", the generated admission-number format, would also pass as a landline typed without
        // its leading 0. Only a mobile number, or a landline written with its 0 or +977, counts as a phone.
        $bareLandline = (bool) preg_match('/^[1-8]\d{7,8}$/', (string) preg_replace('/[\s\-().]/', '', $login));

        return NepalPhone::normalize($login) !== null && ! $bareLandline ? 'phone' : 'admission';
    }

    /**
     * One key per account for sign-in lockouts, however the login was typed: "980-123 4567" and
     * "+9779801234567" are the same parent. Admission numbers are per school, so the school is part of it.
     */
    public static function throttleKey(string $login, ?string $schoolCode = null): string
    {
        $login = trim($login);

        return match (self::loginType($login)) {
            'email' => 'email:'.mb_strtolower($login),
            'phone' => 'phone:'.NepalPhone::normalize($login),
            'admission' => 'admission:'.mb_strtolower(trim((string) $schoolCode)).'|'.mb_strtoupper($login),
        };
    }

    /** @return Collection<int, User> */
    private function staff(string $email, ?School $school = null): Collection
    {
        return User::withoutGlobalScope(UserScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('email', mb_strtolower($email))
            ->when($school, fn ($query, School $school) => $query->where('school_id', $school->id), fn ($query) => $query->whereNotNull('school_id'))
            ->where('is_active', true)
            ->whereIn('role', [Role::SchoolAdmin->value, Role::Teacher->value, Role::Accountant->value])
            ->orderBy('id')
            ->limit(self::MAX_CANDIDATES)
            ->get();
    }

    /** @return Collection<int, Guardian> */
    private function guardians(string $phone, ?School $school = null): Collection
    {
        $phone = NepalPhone::normalize($phone);
        if ($phone === null) {
            return collect();
        }

        return Guardian::withoutGlobalScope(SchoolScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('phone', $phone)
            ->when($school, fn ($query, School $school) => $query->where('school_id', $school->id))
            ->whereNotNull('app_pin')
            ->orderBy('id')
            ->limit(self::MAX_CANDIDATES)
            ->get();
    }

    /** @return Collection<int, Student> the school's active students with app access, by admission number */
    private function students(string $admissionNo, School $school): Collection
    {
        if (! preg_match('/^[A-Za-z0-9\/\-]{2,30}$/', $admissionNo)) {
            return collect();
        }

        return Student::withoutGlobalScope(SchoolScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('school_id', $school->id)
            ->where('admission_no', $admissionNo)
            ->where('status', 'active')
            ->whereNotNull('app_pin')
            ->orderBy('id')
            ->limit(self::MAX_CANDIDATES)
            ->get();
    }

    private function hashOf(Model $account): string
    {
        return $account instanceof Guardian || $account instanceof Student ? $account->app_pin : $account->password;
    }

    private function schoolAllowsApp(?School $school): bool
    {
        return $school !== null && $school->isAccessible() && $this->modules->enabled('api', $school) && $this->modules->enabled('portal', $school);
    }

    /** @return array{token: string, role: string, name: string, subtitle: string, school: array<string, string>} */
    private function issue(Model $account, string $device): array
    {
        $school = $account->school;

        return $this->current->run($school, function () use ($account, $school, $device) {
            $role = self::roleOf($account);
            if ($account instanceof Guardian || $account instanceof Student) {
                $account->forceFill(['last_app_login_at' => now()])->saveQuietly();
            } else {
                $account->forceFill(['last_login_at' => now()])->save();
            }

            return [
                'token' => $account->createToken(self::TOKEN_NAME.': '.mb_substr($device, 0, 60), ['portal'])->plainTextToken,
                'role' => $role,
                'name' => $account instanceof Student ? $account->fullName() : $account->name,
                'subtitle' => match ($role) {
                    'guardian' => 'Parent',
                    'student' => 'Student',
                    'teacher' => 'Teacher',
                    'accountant' => 'Accountant',
                    default => 'School administrator',
                },
                'school' => [
                    'code' => $school->subdomain,
                    'name' => $school->name,
                    'api_url' => rtrim($school->url('api/v1'), '/'),
                ],
            ];
        });
    }

    /** App role for a signed-in account: guardian, teacher or admin (null = no app access). */
    public static function roleOf(mixed $account): ?string
    {
        return match (true) {
            $account instanceof Guardian => 'guardian',
            $account instanceof Student => 'student',
            $account instanceof User && $account->role === Role::SchoolAdmin => 'admin',
            $account instanceof User && $account->role === Role::Teacher => 'teacher',
            $account instanceof User && $account->role === Role::Accountant => 'accountant',
            default => null,
        };
    }
}
