{{--
    Sign-in screens (sign in, password reset, invitations, two-factor code) for the school admin panel and the
    platform console. Large screens: a panel in the school's own colour (x-brand-style) beside the form, matching
    the admin sidebar; phones: the school's mark above the form.
--}}
@php
    $school = current_school();
    $logoUrl = $school && $site['logo'] ? \App\Services\MediaService::url($site['logo']) : null;
    $areaName = $school ? __('Website administration') : __('Platform console');
    $initial = mb_substr($site['school_name'], 0, 1);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ $school ? __(':school admin', ['school' => $site['school_name']]) : __(':app console', ['app' => $site['school_name']]) }}</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css'])
</head>
<body class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
    {{-- Brand panel (large screens) --}}
    <aside class="relative hidden overflow-hidden bg-brand-900 text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
        <div class="flex items-center gap-3">
            @if ($logoUrl)
                <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-(--radius-control) bg-white p-1.5"><img src="{{ $logoUrl }}" alt="" class="max-h-full max-w-full object-contain"></span>
            @else
                <span class="grid size-12 shrink-0 place-items-center rounded-(--radius-control) bg-gold text-lg font-bold text-brand-900" aria-hidden="true">{{ $initial }}</span>
            @endif
            <span class="text-sm font-medium text-white/75">{{ $areaName }}</span>
        </div>
        <div class="max-w-md">
            <p class="text-3xl leading-tight font-semibold tracking-tight text-balance xl:text-4xl">{{ $site['school_name'] }}</p>
            @if ($school && filled($site['school_name_np'] ?? null) && $site['school_name_np'] !== $site['school_name'])
                <p lang="ne" class="mt-2 text-lg text-white/75">{{ $site['school_name_np'] }}</p>
            @endif
            @if ($school && filled($site['tagline'] ?? null))
                <p class="mt-6 border-l-2 border-gold pl-4 text-base text-white/75">{{ $site['tagline'] }}</p>
            @endif
        </div>
        <p class="text-xs text-white/50">© {{ now()->year }} {{ $site['school_name'] }}</p>
        {{-- Quiet rings in the corner, in the school's accent colour. --}}
        <span class="pointer-events-none absolute -right-24 -bottom-24 size-80 rounded-full border-[3rem] border-white/[0.04]" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -right-8 -bottom-8 size-40 rounded-full border-[1.5rem] border-gold/10" aria-hidden="true"></span>
    </aside>

    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-sm">
            {{-- School mark (phones and tablets) --}}
            <div class="mb-8 flex flex-col items-center text-center lg:hidden">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" class="h-14 w-auto max-w-40 object-contain">
                @else
                    <span class="grid size-12 place-items-center rounded-(--radius-control) bg-brand text-lg font-bold text-white" aria-hidden="true">{{ $initial }}</span>
                @endif
                <p class="mt-3 text-base font-semibold text-ink">{{ $site['school_name'] }}</p>
                <p class="text-sm text-muted">{{ $areaName }}</p>
            </div>

            <div class="card p-6 shadow-(--shadow-card) sm:p-8">
                @if (session('status'))
                    <div class="mb-5 flex items-start gap-2 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-900" role="status">
                        <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <span>{{ __(session('status')) }}</span>
                    </div>
                @endif
                @yield('content')
            </div>

            @if ($school)
                <p class="mt-6 text-center text-sm">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-ink">
                        <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" /> {{ __('Back to website') }}
                    </a>
                </p>
            @endif
        </div>
    </main>
</body>
</html>
