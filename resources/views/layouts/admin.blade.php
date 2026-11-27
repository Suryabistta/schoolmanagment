@php
    $user = auth()->user();
    // Unread counts shown as badges in the sidebar.
    $badges = [
        'admin.admission-inquiries.index' => module_enabled('admissions') ? \App\Models\AdmissionInquiry::where('status', 'new')->count() : 0,
        'admin.contact-inquiries.index' => \App\Models\ContactInquiry::where('status', 'new')->count(),
    ];
    $groups = collect(config('navigation.admin'))
        ->map(fn ($g) => [...$g, 'items' => array_values(array_filter($g['items'], fn ($i) =>
            \App\Support\Navigation::visible($i) && (! isset($i['can']) || $user->can($i['can']))))])
        ->filter(fn ($g) => $g['items']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ $site['school_name'] }} admin</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen">
    {{-- Sidebar --}}
    <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-brand-900/40 lg:hidden" @click="sidebar = false"></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
           class="admin-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-brand-900 text-white/75 transition-transform lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="grid size-8 place-items-center rounded-full bg-gold text-sm font-bold text-brand-900" aria-hidden="true">{{ mb_substr($site['school_name'], 0, 1) }}</span>
            <span class="truncate text-sm font-semibold text-white">{{ $site['school_name'] }}</span>
        </div>
        <nav aria-label="Admin" class="flex-1 overflow-y-auto px-3 py-4">
            @foreach ($groups as $group)
                @if ($group['group'])
                    <p class="mt-5 mb-1.5 px-3 text-xs font-medium text-white/45">{{ $group['group'] }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                               @class([
                                   'flex items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm font-medium',
                                   'bg-white/10 text-white' => $active,
                                   'hover:bg-white/5 hover:text-white' => ! $active,
                               ])>
                                <x-dynamic-component :component="'heroicon-o-'.$item['icon']" @class(['size-5 shrink-0', 'text-gold' => $active]) aria-hidden="true" />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if ($badges[$item['route']] ?? 0)
                                    <span class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums" aria-label="{{ $badges[$item['route']] }} new">{{ $badges[$item['route']] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm hover:bg-white/5 hover:text-white">
                <x-heroicon-o-arrow-top-right-on-square class="size-5" aria-hidden="true" /> View website
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white px-4 sm:px-6">
            <button type="button" class="grid size-10 place-items-center rounded-(--radius-control) hover:bg-surface lg:hidden" @click="sidebar = true" aria-label="Open menu">
                <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
            </button>
            <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
                <ol class="flex items-center gap-1.5 truncate text-sm text-muted">
                    <li><a href="{{ route('admin.dashboard') }}" class="hover:text-ink">Dashboard</a></li>
                    @hasSection('breadcrumbs')
                        @yield('breadcrumbs')
                    @endif
                </ol>
            </nav>
            <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-2 rounded-(--radius-control) px-2 py-1.5 text-sm hover:bg-surface">
                    <span class="grid size-8 place-items-center rounded-full bg-brand-50 font-semibold text-brand" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block font-medium leading-tight text-ink">{{ $user->name }}</span>
                        <span class="block text-xs text-muted">{{ $user->role->label() }}</span>
                    </span>
                    <x-heroicon-o-chevron-down class="size-4 text-muted" aria-hidden="true" />
                </button>
                <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-48 rounded-(--radius-control) border border-line bg-white py-1 shadow-(--shadow-card)">
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-surface">
                        <x-heroicon-o-user-circle class="size-4" aria-hidden="true" /> My account
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm hover:bg-surface">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" aria-hidden="true" /> Sign out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
            @php($supportSession = app(\App\Services\Platform\SupportSession::class))
            @if ($support = $supportSession->current())
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-(--radius-control) border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="status">
                    <span>
                        <strong>Support session</strong> by {{ $support['by'] }}, signed in as {{ auth()->user()->name }}. Read-only; everything you open is recorded.
                        <span x-data="{ left: {{ $supportSession->secondsLeft() }} }" x-init="setInterval(() => left = Math.max(0, left - 1), 1000)">
                            Ends automatically in <strong x-text="Math.ceil(left / 60) + ' min'">{{ (int) ceil($supportSession->secondsLeft() / 60) }} min</strong>.
                        </span>
                    </span>
                    <form method="POST" action="{{ route('admin.support.end') }}">@csrf<button class="btn btn-danger">End support session</button></form>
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
                        Your free trial ends in <strong>{{ $trialLeft }} {{ Str::plural('day', $trialLeft) }}</strong>.
                    @else
                        Your trial has ended. Everything stays on for {{ max(0, \App\Services\Platform\SchoolBilling::TRIAL_GRACE_DAYS + $trialLeft) }} more days.
                    @endif
                    <a href="{{ route('admin.subscription') }}" class="font-medium underline">See subscription</a>
                </div>
            @endif
            <x-admin.flash />
            @yield('content')
        </main>
    </div>
</body>
</html>
