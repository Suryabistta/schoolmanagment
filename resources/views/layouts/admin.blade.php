@php
    $user = auth()->user();
    // Unread counts shown as badges in the sidebar.
    $badges = $user->can('manage-content') ? [
        'admin.admission-inquiries.index' => module_enabled('admissions') ? \App\Models\AdmissionInquiry::where('status', 'new')->count() : 0,
        'admin.contact-inquiries.index' => \App\Models\ContactInquiry::where('status', 'new')->count(),
    ] : [];
    $groups = collect(config('navigation.admin'))
        ->map(fn ($g) => [...$g, 'items' => array_values(array_filter($g['items'], fn ($i) =>
            \App\Support\Navigation::visible($i) && (! isset($i['can']) || $user->can($i['can']))))])
        ->filter(fn ($g) => $g['items']);
    // The top-bar search box appears only for users who can search something (see GlobalSearchController).
    $searchScopes = \App\Http\Controllers\Admin\GlobalSearchController::scopesFor($user, app(\App\Services\ModuleManager::class));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ __(':school admin', ['school' => $site['school_name']]) }}</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-(--radius-control) focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-ink focus:shadow-(--shadow-card)">{{ __('Skip to content') }}</a>
    {{-- Sidebar --}}
    <div x-show="sidebar" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-40 bg-brand-900/40 lg:hidden" @click="sidebar = false"></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
           class="admin-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-brand-900 text-white/75 transition-transform duration-200 ease-out lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="grid size-8 place-items-center rounded-full bg-gold text-sm font-bold text-brand-900" aria-hidden="true">{{ mb_substr($site['school_name'], 0, 1) }}</span>
            <span class="truncate text-sm font-semibold text-white">{{ $site['school_name'] }}</span>
        </div>
        <nav aria-label="{{ __('Admin') }}" class="flex-1 overflow-y-auto px-3 py-4">
            @foreach ($groups as $group)
                @php
                    $collapsible = $group['collapsible'] ?? false;
                    $groupId = 'nav-'.\Illuminate\Support\Str::slug($group['group'] ?? 'main');
                    $groupActive = collect($group['items'])->contains(fn ($i) => request()->routeIs($i['match']));
                    // Folded by default for staff who rarely need it; open when you are on one of its pages, and for content editors.
                    $groupOpen = $groupActive || $user->role === \App\Enums\Role::Editor;
                    $groupBadge = collect($group['items'])->sum(fn ($i) => $badges[$i['route']] ?? 0);
                @endphp
                @if ($collapsible)
                    <div x-data="navGroup(@js('admin-nav:'.$groupId), @js($groupOpen), @js($groupActive))">
                    <button type="button" @click="toggle()" :aria-expanded="open.toString()" aria-controls="{{ $groupId }}"
                            class="mt-5 mb-1.5 flex w-full items-center justify-between gap-2 rounded-(--radius-control) px-3 py-1 text-xs font-medium text-white/60 transition-colors duration-150 hover:text-white">
                        <span>{{ __($group['group']) }}</span>
                        <span class="flex items-center gap-2">
                            @if ($groupBadge)
                                <span x-show="! open" x-transition.opacity.duration.150ms class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums">{{ $groupBadge }}<span class="sr-only"> {{ __('new') }}</span></span>
                            @endif
                            <x-heroicon-o-chevron-down class="size-4 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" aria-hidden="true" />
                        </span>
                    </button>
                @elseif ($group['group'])
                    <p class="mt-5 mb-1.5 px-3 text-xs font-medium text-white/60">{{ __($group['group']) }}</p>
                @endif
                <ul id="{{ $groupId }}" class="space-y-0.5" @if ($collapsible) x-show="open" x-collapse.duration.200ms @unless ($groupOpen) x-cloak @endunless @endif>
                    @foreach ($group['items'] as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                               @class([
                                   'flex items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm font-medium transition-colors duration-150 active:bg-white/15',
                                   'bg-white/10 text-white' => $active,
                                   'hover:bg-white/5 hover:text-white' => ! $active,
                               ])>
                                <x-dynamic-component :component="'heroicon-o-'.$item['icon']" @class(['size-5 shrink-0', 'text-gold' => $active]) aria-hidden="true" />
                                <span class="flex-1">{{ __($item['label']) }}</span>
                                @if ($badges[$item['route']] ?? 0)
                                    <span class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums" aria-label="{{ __(':count new', ['count' => $badges[$item['route']]]) }}">{{ $badges[$item['route']] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($collapsible)</div>@endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm transition-colors duration-150 hover:bg-white/5 hover:text-white">
                <x-heroicon-o-arrow-top-right-on-square class="size-5" aria-hidden="true" /> {{ __('View website') }}
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white px-4 sm:px-6">
            <button type="button" class="grid size-10 place-items-center rounded-(--radius-control) transition-[background-color,transform] duration-150 hover:bg-surface active:scale-95 lg:hidden" @click="sidebar = true" aria-label="{{ __('Open menu') }}" :aria-expanded="sidebar.toString()">
                <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
            </button>
            <nav aria-label="{{ __('Breadcrumb') }}" class="min-w-0 flex-1">
                <ol class="flex items-center gap-1.5 truncate text-sm text-muted">
                    <li><a href="{{ route('admin.dashboard') }}" class="hover:text-ink">{{ __('Dashboard') }}</a></li>
                    @hasSection('breadcrumbs')
                        @yield('breadcrumbs')
                    @endif
                </ol>
            </nav>
            @if ($searchScopes)
                <form method="GET" action="{{ route('admin.search') }}" role="search" class="hidden md:block">
                    <label for="admin-global-search" class="sr-only">{{ __('Search students and staff') }}</label>
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                        <input id="admin-global-search" type="search" name="q" maxlength="50" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}"
                               placeholder="{{ in_array('staff', $searchScopes, true) ? __('Search students, staff…') : __('Search students…') }}" class="form-input w-56 pl-8 lg:w-72">
                    </div>
                </form>
                <a href="{{ route('admin.search') }}" class="grid size-10 place-items-center rounded-(--radius-control) hover:bg-surface md:hidden" aria-label="{{ __('Search') }}">
                    <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                </a>
            @endif
            <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="menu" aria-controls="account-menu" class="flex items-center gap-2 rounded-(--radius-control) px-2 py-1.5 text-sm transition-[background-color,transform] duration-150 hover:bg-surface active:scale-[0.98]">
                    <span class="grid size-8 place-items-center rounded-full bg-brand-50 font-semibold text-brand" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block font-medium leading-tight text-ink">{{ $user->name }}</span>
                        <span class="block text-xs text-muted">{{ $user->role->label() }}</span>
                    </span>
                    <x-heroicon-o-chevron-down class="size-4 text-muted transition-transform duration-200" ::class="open ? 'rotate-180' : ''" aria-hidden="true" />
                </button>
                <div id="account-menu" x-show="open" x-cloak
                     x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                     class="menu-panel absolute right-0 mt-2 w-48 origin-top-right py-1">
                    <a href="{{ route('admin.profile.edit') }}" class="menu-item">
                        <x-heroicon-o-user-circle class="size-4" aria-hidden="true" /> {{ __('My account') }}
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="menu-item">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" aria-hidden="true" /> {{ __('Sign out') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="mx-auto max-w-6xl px-4 py-6 focus:outline-none sm:px-6 sm:py-8">
            @php($supportSession = app(\App\Services\Platform\SupportSession::class))
            @if ($support = $supportSession->current())
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-(--radius-control) border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="status">
                    <span>
                        {!! __('<strong>Support session</strong> by :by, signed in as :name. Read-only; everything you open is recorded.', ['by' => e($support['by']), 'name' => e(auth()->user()->name)]) !!}
                        <span x-data="{ left: {{ $supportSession->secondsLeft() }}, unit: @js(__('min')) }" x-init="setInterval(() => left = Math.max(0, left - 1), 1000)">
                            {{ __('Ends automatically in') }} <strong x-text="Math.ceil(left / 60) + ' ' + unit">{{ (int) ceil($supportSession->secondsLeft() / 60) }} {{ __('min') }}</strong>.
                        </span>
                    </span>
                    <form method="POST" action="{{ route('admin.support.end') }}">@csrf<button class="btn btn-danger">{{ __('End support session') }}</button></form>
                </div>
            @endif
            @foreach (\App\Models\PlatformAnnouncement::current()->latest()->limit(3)->get() as $announcement)
                @if (auth()->user()?->isSchoolAdmin())
                    <div class="mb-4 rounded-(--radius-control) border px-4 py-3 text-sm {{ $announcement->level === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-sky-200 bg-sky-50 text-sky-900' }}">
                        <strong>{{ $announcement->title }}</strong> — {{ $announcement->body }}
                    </div>
                @endif
            @endforeach
            @php($trialLeft = current_school() ? \App\Services\Platform\SchoolBilling::trialDaysLeft(current_school()) : null)
            @if ($trialLeft !== null && $trialLeft <= 14 && auth()->user()?->isSchoolAdmin())
                <div class="mb-6 rounded-(--radius-control) border {{ $trialLeft < 0 ? 'border-red-200 bg-red-50 text-red-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} px-4 py-3 text-sm">
                    @if ($trialLeft >= 0)
                        {!! trans_choice('Your free trial ends in <strong>:count day</strong>.|Your free trial ends in <strong>:count days</strong>.', $trialLeft) !!}
                    @else
                        {{ trans_choice('Your trial has ended. Everything stays on for :count more day.|Your trial has ended. Everything stays on for :count more days.', max(0, \App\Services\Platform\SchoolBilling::TRIAL_GRACE_DAYS + $trialLeft)) }}
                    @endif
                    <a href="{{ route('admin.subscription') }}" class="font-medium underline">{{ __('See subscription') }}</a>
                </div>
            @endif
            <x-admin.flash />
            @yield('content')
        </main>
    </div>
</body>
</html>
