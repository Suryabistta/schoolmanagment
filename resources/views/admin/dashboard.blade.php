@extends('layouts.admin')

@section('title', __('Dashboard'))

@section('content')
    <x-admin.page-header :title="__('Namaste, :name', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])" :description="\App\Support\NepaliDate::format(now())">
        @can('manage-content')
            <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View website') }}</a>
        @endcan
    </x-admin.page-header>

    @if ($checklist)
        @include('admin.dashboard.checklist', ['steps' => $checklist, 'allDone' => $checklistDone])
    @endif

    @if ($kpis)
        <div class="mb-8">
            @include('admin.partials.kpis', ['kpis' => $kpis])
            <a href="{{ route('admin.analytics') }}" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-link hover:underline">{{ __('See all analytics') }} <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
    @endif

    @if ($attention)
        <section class="mb-8" aria-labelledby="dash-attention">
            <h2 id="dash-attention" class="text-sm font-semibold text-muted">{{ __('Waiting today') }}</h2>
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($attention as $item)
                    <a href="{{ $item['url'] }}" class="panel flex items-center justify-between gap-3 p-4 hover:border-link">
                        <span class="text-sm text-ink">{{ $item['label'] }}</span>
                        <span @class(['rounded-full px-2.5 py-0.5 text-sm font-semibold tabular-nums', 'bg-amber-50 text-amber-900' => $item['count'], 'bg-surface text-muted' => ! $item['count']])>{{ $item['count'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($teacher)
        @include('admin.dashboard.teacher', ['today' => $teacher])
    @endif

    @if ($accountant)
        @include('admin.dashboard.accountant', ['counter' => $accountant])
    @endif

    @can('manage-content')
        @include('admin.dashboard.website')
    @endcan

    @if ($activity->isNotEmpty())
        <section class="panel mt-10 p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-ink">{{ __('Recent activity') }}</h2>
                <a href="{{ route('admin.audit-logs.index') }}" class="text-sm text-link hover:underline">{{ __('Full log') }}</a>
            </div>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($activity as $log)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span><span class="font-medium text-ink">{{ $log->user?->name ?? __('System') }}</span> <span class="text-muted">{{ str_replace(['_', '.'], ' ', $log->action) }}</span></span>
                        <span class="shrink-0 text-xs text-muted">{{ $log->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
