@extends('layouts.console')

@section('title', $school->name)

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $school->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-3 text-sm text-muted">
                @include('console.schools.status', ['status' => $school->status])
                <a href="{{ $school->url() }}" target="_blank" class="text-link hover:underline">{{ $school->canonicalHost() }}</a>
                <span>Plan: {{ $school->plan?->name ?? 'None' }}</span>
                @if ($school->trial_ends_at)<span>Trial ends {{ \App\Support\NepaliDate::format($school->trial_ends_at) }}</span>@endif
            </p>
        </div>
        <a href="{{ route('console.schools.edit', $school) }}" class="btn btn-secondary">Edit school</a>
    </div>

    {{-- Modules --}}
    <form method="POST" action="{{ route('console.schools.modules.update', $school) }}" class="panel mt-8 p-5 sm:p-6">
        @csrf
        @method('PUT')
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-ink">Modules</h2>
                <p class="mt-1 text-sm text-muted">"Plan" follows the school's plan. "On" or "Off" overrides it for this school only. Turning a module off hides it but keeps its data.</p>
            </div>
            <button type="submit" class="btn btn-primary">Save modules</button>
        </div>

        @foreach ($catalogue as $group => $modules)
            <h3 class="mt-6 text-sm font-semibold text-muted">{{ $group }}</h3>
            <ul class="mt-2 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($modules as $key => $module)
                    @php
                        $isOn = in_array($key, $enabled, true);
                        $locked = ($module['core'] ?? false) || ($module['available'] ?? true) === false;
                        $choice = isset($overrides[$key]) ? ($overrides[$key] ? 'on' : 'off') : 'plan';
                        $inPlan = in_array($key, $school->plan?->modules ?? [], true);
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $module['name'] }}</p>
                            <p class="text-xs text-muted">
                                @if ($module['core'] ?? false) Always on
                                @elseif (($module['available'] ?? true) === false) Coming soon
                                @else {{ $inPlan ? 'Included in plan' : 'Not in plan' }}@if (! empty($module['depends'])), needs {{ collect($module['depends'])->map(fn ($d) => config("modules.$d.name"))->join(', ') }}@endif
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span @class(['text-xs font-medium', 'text-emerald-700' => $isOn, 'text-slate-400' => ! $isOn])>{{ $isOn ? 'Enabled' : 'Disabled' }}</span>
                            @unless ($locked)
                                <fieldset class="flex overflow-hidden rounded-(--radius-control) border border-slate-300 text-xs">
                                    <legend class="sr-only">{{ $module['name'] }}</legend>
                                    @foreach (['plan' => 'Plan', 'on' => 'On', 'off' => 'Off'] as $value => $label)
                                        <label class="cursor-pointer has-[:checked]:bg-brand has-[:checked]:text-white">
                                            <input type="radio" name="modules[{{ $key }}]" value="{{ $value }}" class="sr-only" @checked($choice === $value)>
                                            <span class="block px-3 py-1.5">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </form>

    {{-- Domains --}}
    <section class="panel mt-8 p-5 sm:p-6">
        <h2 class="font-semibold text-ink">Web addresses</h2>
        <p class="mt-1 text-sm text-muted">
            Always available at <strong class="text-ink">{{ $school->subdomainHost() }}</strong>.
            For a custom domain, add a CNAME record pointing to <code class="rounded bg-surface px-1">{{ config('tenancy.cname_target') }}</code>@if (config('tenancy.server_ip')), or an A record to <code class="rounded bg-surface px-1">{{ config('tenancy.server_ip') }}</code> for a domain without "www"@endif.
        </p>

        @if ($school->domains->isNotEmpty())
            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($school->domains as $domain)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="font-medium text-ink">{{ $domain->domain }} @if ($domain->is_primary)<span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand">Main address</span>@endif</p>
                            <p class="text-xs {{ $domain->isVerified() ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $domain->isVerified() ? 'Verified' : 'Waiting for DNS' }}@if ($domain->last_checked_at), last checked {{ $domain->last_checked_at->diffForHumans() }}@endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @unless ($domain->isVerified())
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">Check DNS</button></form>
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<input type="hidden" name="manual" value="1"><button class="btn btn-secondary">Mark verified</button></form>
                            @endunless
                            @if ($domain->isVerified() && ! $domain->is_primary)
                                <form method="POST" action="{{ route('console.schools.domains.primary', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">Make main address</button></form>
                            @endif
                            <form method="POST" action="{{ route('console.schools.domains.destroy', [$school, $domain]) }}" onsubmit="return confirm('Remove {{ $domain->domain }}? Visitors using it will no longer reach this school.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-secondary text-red-700">Remove</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('console.schools.domains.store', $school) }}" class="mt-5 flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-64 flex-1"><x-admin.field name="domain" label="Add a custom domain" placeholder="www.school.edu.np" /></div>
            <button type="submit" class="btn btn-primary">Add domain</button>
        </form>
    </section>
@endsection
