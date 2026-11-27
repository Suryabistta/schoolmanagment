<?php

namespace App\Models;

use App\Enums\Role;
use App\Tenancy\CurrentSchool;
use App\Tenancy\UserScope;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['school_id', 'name', 'email', 'phone', 'password', 'role', 'is_active', 'locale'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Defaults mirrored here so a just-created account can be asked about them before a reload. */
    protected $attributes = [
        'phone' => null,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
        'two_factor_last_used_step' => null,
        'must_change_password' => false,
        'invited_at' => null,
        'locale' => null,
        'push_topic_version' => 0,
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new UserScope);

        static::creating(function (User $user) {
            if (! $user->role?->isPlatform()) {
                $user->school_id ??= app(CurrentSchool::class)->getOrFail()->id;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Admin panel language from My account ("en" or "ne"), else the app default; also used for mail sent to this
     * person. Read from the raw attributes: a row loaded with a select list has no "locale", and strict models throw.
     */
    public function preferredLocale(): string
    {
        $chosen = $this->getAttributes()['locale'] ?? null;

        return in_array($chosen, ['en', 'ne'], true) ? $chosen : (config('app.locale') === 'ne' ? 'ne' : 'en');
    }

    public function isPlatformUser(): bool
    {
        return $this->school_id === null && $this->role?->isPlatform();
    }

    public function isSchoolAdmin(): bool
    {
        return $this->role === Role::SchoolAdmin;
    }

    /** Signs in with a code from an authenticator app after the password (required for platform users). */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** What the person types to sign in: their email, or their mobile number when they have no email. */
    public function signInName(): ?string
    {
        return $this->email ?? $this->phone;
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Ends the account's mobile app sign-ins and its browser sessions (password changed or reset,
     * account switched off). Pass the current session's id to keep the person signed in here.
     */
    public function signOutEverywhere(?string $exceptSessionId = null): void
    {
        $this->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $this->getKey())
                ->when($exceptSessionId, fn ($query, string $id) => $query->where('id', '!=', $id))
                ->delete();
        }
    }
}
