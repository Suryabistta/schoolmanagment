<?php

use App\Models\School;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('current_school')) {
    function current_school(): ?School
    {
        return app(CurrentSchool::class)->get();
    }
}

if (! function_exists('module_enabled')) {
    function module_enabled(string $module): bool
    {
        return app(ModuleManager::class)->enabled($module);
    }
}

if (! function_exists('school_cache_key')) {
    /** Prefixes a cache key with the current school so cached data never crosses schools. */
    function school_cache_key(string $key): string
    {
        return 'school:'.app(CurrentSchool::class)->getOrFail()->id.':'.$key;
    }
}

if (! function_exists('auth_area')) {
    /** Route-name prefix of the sign-in area serving this request: "console" or "admin". */
    function auth_area(): string
    {
        return request()->attributes->get('platform_console') ? 'console' : 'admin';
    }
}

if (! function_exists('public_url')) {
    /**
     * Absolute URL on the school's primary domain, for canonical links, sitemaps and share tags.
     * Accepts a path ("/news/x"), a host-relative upload URL ("/storage/…") or an absolute URL (returned as is).
     */
    function public_url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return current_school()?->url($path) ?? url($path);
    }
}
