<?php

namespace App\Support;

use App\Models\User;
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

    /** Whether the user may open the item: its module is on, its route exists and they pass its "can" ability. */
    public static function allowed(array $item, User $user): bool
    {
        return self::visible($item) && (! isset($item['can']) || $user->can($item['can']));
    }

    /**
     * The admin sidebar for this user: groups of config('navigation.admin') with only the items they may open,
     * empty groups left out. "active" marks the group that holds the current page.
     *
     * @return list<array{group: ?string, icon: ?string, items: list<array<string, mixed>>, active: bool}>
     */
    public static function admin(User $user): array
    {
        return collect(config('navigation.admin'))
            ->map(function (array $group) use ($user) {
                $items = array_values(array_filter($group['items'], fn (array $item) => self::allowed($item, $user)));

                return [
                    'group' => $group['group'] ?? null,
                    'icon' => $group['icon'] ?? null,
                    'items' => $items,
                    'active' => collect($items)->contains(fn (array $item) => request()->routeIs($item['match'])),
                ];
            })
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()->all();
    }

    /**
     * The module tabs for the current page (config('navigation.tabs')): the set with a tab matching the
     * current route, reduced to the tabs this user may open. Null when the page is in no set, or when
     * fewer than two tabs are left (a bar with one tab only adds noise).
     *
     * @return list<array{label: string, url: string, active: bool}>|null
     */
    public static function tabs(User $user): ?array
    {
        $set = collect(config('navigation.tabs', []))
            ->first(fn (array $tabs) => collect($tabs)->contains(fn (array $tab) => request()->routeIs($tab['match'])));
        if ($set === null) {
            return null;
        }

        $tabs = collect($set)
            ->filter(fn (array $tab) => self::allowed($tab, $user))
            ->map(fn (array $tab) => ['label' => __($tab['label']), 'url' => route($tab['route']), 'active' => request()->routeIs($tab['match'])])
            ->values();

        return $tabs->count() >= 2 ? $tabs->all() : null;
    }
}
