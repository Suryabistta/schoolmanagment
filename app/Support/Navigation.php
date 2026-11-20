<?php

namespace App\Support;

use App\Services\ModuleManager;
use Illuminate\Support\Facades\Route;

final class Navigation
{
    /** Public menu items available for the current school. "News & Notices" points at the first enabled of the three. */
    public static function main(): array
    {
        $modules = app(ModuleManager::class);
        $fallbacks = ['news' => 'news.index', 'notices' => 'notices.index', 'events' => 'events.index'];

        return collect(config('navigation.main'))
            ->filter(fn ($item) => self::visible($item))
            ->map(function ($item) use ($modules, $fallbacks) {
                if (isset($item['any_module'])) {
                    $first = collect($item['any_module'])->first(fn ($m) => $modules->enabled($m));
                    $item['route'] = $fallbacks[$first] ?? $item['route'];
                }

                return $item;
            })
            ->values()->all();
    }

    public static function visible(array $item): bool
    {
        $modules = app(ModuleManager::class);

        return match (true) {
            isset($item['module']) => $modules->enabled($item['module']),
            isset($item['any_module']) => collect($item['any_module'])->contains(fn ($m) => $modules->enabled($m)),
            default => true,
        } && (! isset($item['route']) || Route::has($item['route']));
    }
}
