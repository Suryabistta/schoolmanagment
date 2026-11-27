<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Sanctum\HasApiTokens;

/**
 * Parent or guardian. Shared between siblings (matched by phone within the school).
 * Signs in to the mobile app with phone + app PIN (hashed; issued by the school, see GuardianAppPinController).
 */
class Guardian extends Model implements AuthenticatableContract
{
    use Authenticatable, BelongsToSchool, HasApiTokens;

    protected $fillable = ['name', 'phone', 'email', 'occupation'];

    protected $hidden = ['app_pin'];

    /** Mirrors the column default, so a model created in this request derives its push topic (PushService). */
    protected $attributes = ['push_topic_version' => 0];

    protected function casts(): array
    {
        return [
            'app_pin_set_at' => 'datetime',
            'last_app_login_at' => 'datetime',
        ];
    }

    /** The app PIN (hashed) is this account's password. */
    public function getAuthPasswordName(): string
    {
        return 'app_pin';
    }

    /** Guardians have no "remember me" sessions. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function hasAppAccess(): bool
    {
        return $this->app_pin !== null;
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot(['relation', 'is_primary', 'school_id'])->withTimestamps();
    }
}
