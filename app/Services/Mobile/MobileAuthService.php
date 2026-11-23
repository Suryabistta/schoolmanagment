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
 * the school is worked out from their account, so the app never has to ask "which school?".
 *
 * - Staff: email + their web-admin password (school admins and teachers only).
 * - Parents: phone + the app PIN the school issued them.
 *
 * One person can belong to several schools (a parent with children in two schools, a teacher who
 * teaches at two). Every matching account gets its own token, valid only on that school's API.
 */
class MobileAuthService
{
    public const TOKEN_NAME = 'mobile';

    public function __construct(private ModuleManager $modules, private CurrentSchool $current) {}

    /**
     * @return list<array{token: string, role: string, name: string, subtitle: string, school: array<string, string>}>
     *                                                                                                                 Empty when the details do not match (callers must not reveal which part was wrong).
     */
    public function attempt(string $login, string $secret, string $device = 'Mobile app'): array
    {
        $login = trim($login);
        $candidates = str_contains($login, '@') ? $this->staff($login) : $this->guardians($login)->concat($this->students($login));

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

    /** @return Collection<int, User> */
    private function staff(string $email): Collection
    {
        return User::withoutGlobalScope(UserScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('email', mb_strtolower($email))
            ->whereNotNull('school_id')
            ->where('is_active', true)
            ->whereIn('role', [Role::SchoolAdmin->value, Role::Teacher->value, Role::Accountant->value])
            ->get();
    }

    /** @return Collection<int, Guardian> */
    private function guardians(string $phone): Collection
    {
        $phone = NepalPhone::normalize($phone);
        if ($phone === null) {
            return collect();
        }

        return Guardian::withoutGlobalScope(SchoolScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('phone', $phone)
            ->whereNotNull('app_pin')
            ->get();
    }

    /** @return Collection<int, Student> active students with app access, by admission number */
    private function students(string $admissionNo): Collection
    {
        if (! preg_match('/^[A-Za-z0-9\/\-]{2,30}$/', $admissionNo)) {
            return collect();
        }

        return Student::withoutGlobalScope(SchoolScope::class)
            ->with(['school.plan', 'school.primaryDomain', 'school.moduleOverrides'])
            ->where('admission_no', $admissionNo)
            ->where('status', 'active')
            ->whereNotNull('app_pin')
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
