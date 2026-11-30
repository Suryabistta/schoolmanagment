<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use App\Services\Platform\SchoolBilling;
use App\Tenancy\SchoolScope;
use App\Tenancy\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'subdomain', 'status', 'plan_id', 'trial_ends_at', 'contact_email', 'contact_phone', 'notes', 'suspension_reason'];

    protected function casts(): array
    {
        return ['status' => SchoolStatus::class, 'trial_ends_at' => 'date', 'closed_at' => 'datetime', 'purge_after' => 'datetime'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(SchoolDomain::class);
    }

    public function primaryDomain(): HasOne
    {
        return $this->hasOne(SchoolDomain::class)->where('is_primary', true)->whereNotNull('verified_at');
    }

    public function moduleOverrides(): HasMany
    {
        return $this->hasMany(SchoolModule::class);
    }

    /** Suspended and closed schools, and trials past their grace period (even before the nightly job suspends them), are not served. */
    public function isAccessible(): bool
    {
        return ! in_array($this->status, [SchoolStatus::Suspended, SchoolStatus::Closed], true) && ! SchoolBilling::trialLapsed($this);
    }

    /** Offboarded from the console; its data is deleted for good once purge_after has passed (schools:purge-closed). */
    public function isClosed(): bool
    {
        return $this->status === SchoolStatus::Closed;
    }

    /** The platform user who closed the school. */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by')->withoutGlobalScope(UserScope::class);
    }

    public function dataExports(): HasMany
    {
        return $this->hasMany(DataExport::class)->withoutGlobalScope(SchoolScope::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SchoolInvoice::class);
    }

    public function subdomainHost(): string
    {
        return $this->subdomain.'.'.config('tenancy.central_domain');
    }

    /** The host public URLs should use: verified primary custom domain, else the subdomain. */
    public function canonicalHost(): string
    {
        return $this->primaryDomain?->domain ?? $this->subdomainHost();
    }

    public function url(string $path = '/'): string
    {
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $port = parse_url(config('app.url'), PHP_URL_PORT);

        return $scheme.'://'.$this->canonicalHost().($port && ! $this->primaryDomain ? ':'.$port : '').'/'.ltrim($path, '/');
    }
}
