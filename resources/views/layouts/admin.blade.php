@php
    $user = auth()->user();
    // Unread counts shown as badges in the sidebar.
    $badges = $user->can('manage-content') ? [
        'admin.admission-inquiries.index' => module_enabled('admissions') ? \App\Models\AdmissionInquiry::where('status', 'new')->count() : 0,
        'admin.contact-inquiries.index' => \App\Models\ContactInquiry::where('status', 'new')->count(),
    ] : [];
    $groups = \App\Support\Navigation::admin($user);
    // The top-bar search box appears only for users who can search something (see GlobalSearchController).
    $searchScopes = \App\Http\Controllers\Admin\GlobalSearchController::scopesFor($user, app(\App\Services\ModuleManager::class));
    $supportSession = app(\App\Services\Platform\SupportSession::class);
    $support = $supportSession->current();
@endphp
{{-- The frame (sidebar, drawer, top bar, account menu) is shared with the console: components/admin/shell.blade.php. --}}
<x-admin.shell :site="$site" :page-title="$__env->yieldContent('title')" :title-suffix="__(':school admin', ['school' => $site['school_name']])"
    :brand="$site['school_name']" :brand-url="route('admin.dashboard')" :nav-label="__('Admin')"
    :home-crumb="['label' => __('Dashboard'), 'url' => route('admin.dashboard')]"
    :logout-url="route('admin.logout')" :locale-url="$support ? null : route('admin.locale.update')">
    <x-slot:nav>
        @foreach ($groups as $group)
            @php($groupId = 'nav-'.\Illuminate\Support\Str::slug($group['group'] ?? 'main'))
            @if ($group['group'] === null || count($group['items']) === 1)
                {{-- Ungrouped links, and a group with a single link for this user: the link alone, with its own icon. --}}
                <ul id="{{ $groupId }}" class="mt-0.5 space-y-0.5">
                    @foreach ($group['items'] as $item)
                        <x-admin.nav-link :href="route($item['route'])" :icon="$item['icon']" :active="request()->routeIs($item['match'])" :badge="$badges[$item['route']] ?? 0">{{ __($item['label']) }}</x-admin.nav-link>
                    @endforeach
                </ul>
            @else
                {{-- Folded unless it holds the current page (content editors: open, the website is all they use); the browser remembers the reader's choice. --}}
                <x-admin.nav-group :id="$groupId" :label="__($group['group'])" :icon="$group['icon']" collapsible sub
                    :open="$group['active'] || $user->role === \App\Enums\Role::Editor" :active="$group['active']"
                    :badge="collect($group['items'])->sum(fn ($i) => $badges[$i['route']] ?? 0)">
                    @foreach ($group['items'] as $item)
                        <x-admin.nav-link sub :href="route($item['route'])" :active="request()->routeIs($item['match'])" :badge="$badges[$item['route']] ?? 0">{{ __($item['label']) }}</x-admin.nav-link>
                    @endforeach
                </x-admin.nav-group>
            @endif
        @endforeach
        {{-- Before the first paint: unfold the groups this browser left open, so the menu does not jump when scripts start. --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            document.querySelectorAll('[data-nav-key]').forEach(function (group) {
                try {
                    if (window.localStorage.getItem(group.dataset.navKey) !== '1') return;
                    group.querySelector('ul')?.removeAttribute('x-cloak');
                    group.querySelector('button')?.setAttribute('aria-expanded', 'true');
                } catch (e) {}
            });
        </script>
    </x-slot:nav>

    <x-slot:sidebarFooter>
        <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm transition-colors duration-150 hover:bg-white/5 hover:text-white active:bg-white/15">
            <x-heroicon-o-arrow-top-right-on-square class="size-5" aria-hidden="true" /> {{ __('View website') }}
        </a>
    </x-slot:sidebarFooter>

    <x-slot:breadcrumbs>@yield('breadcrumbs')</x-slot:breadcrumbs>

    <x-slot:toolbar>
        @if ($searchScopes)
            {{-- "/" anywhere outside a field jumps to the search box. --}}
            <form method="GET" action="{{ route('admin.search') }}" role="search" class="hidden md:block"
                  x-data @keydown.window="if ($event.key === '/' && ! $event.target.closest('input, textarea, select, [contenteditable]')) { $event.preventDefault(); $refs.q.focus(); }">
                <label for="admin-global-search" class="sr-only">{{ __('Search students and staff') }}</label>
                <div class="relative">
                    <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                    <input id="admin-global-search" x-ref="q" type="search" name="q" maxlength="50" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}"
                           placeholder="{{ in_array('staff', $searchScopes, true) ? __('Search students, staff…') : __('Search students…') }}"
                           class="form-input w-52 rounded-full border-transparent bg-slate-100 pr-9 pl-9 shadow-none hover:border-transparent focus:bg-white lg:w-72 xl:w-80">
                    <kbd class="pointer-events-none absolute top-1/2 right-3 hidden -translate-y-1/2 rounded border border-slate-300 bg-white px-1.5 font-sans text-[0.6875rem] leading-4 text-muted lg:block" aria-hidden="true">/</kbd>
                </div>
            </form>
            <a href="{{ route('admin.search') }}" class="grid size-10 shrink-0 place-items-center rounded-(--radius-control) transition-[background-color,transform] duration-150 hover:bg-surface active:scale-95 md:hidden" aria-label="{{ __('Search') }}">
                <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
            </a>
        @endif
    </x-slot:toolbar>

    <x-slot:account>
        <a href="{{ route('admin.profile.edit') }}" class="menu-item">
            <x-heroicon-o-user-circle class="size-4" aria-hidden="true" /> {{ __('My account') }}
        </a>
    </x-slot:account>

    @if ($support)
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
</x-admin.shell>
