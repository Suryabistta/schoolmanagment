@extends('layouts.admin')

@section('title', __('SMS'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('SMS & Alerts')]]" />
@endsection

@section('content')
    {{-- Dates in table cells: the AD date on one line, the BS date in brackets under it (when both are shown). --}}
    @php
        $dateLines = fn ($date, bool $withTime = false) => str_replace(' (', '<br>(', e(\App\Support\NepaliDate::format($date, withTime: $withTime)));
    @endphp
    @php($gatewayNames = ['mock' => __('Test'), 'sparrow' => 'Sparrow', 'aakash' => 'Aakash'])
    <x-admin.page-header :title="__('SMS')" :description="__('Text messages to parents and staff, sent through your SMS gateway.')">
        <a href="{{ route('admin.messaging.compose') }}" class="btn btn-primary"><x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> {{ __('Send SMS') }}</a>
    </x-admin.page-header>

    @unless ($gatewayReady)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
            <span class="flex items-start gap-2"><x-heroicon-o-exclamation-triangle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ __('No SMS gateway is configured, so no SMS can be sent.') }}</span>
            <a href="{{ route('admin.messaging.settings') }}" class="font-medium underline">{{ __('Configure provider') }}</a>
        </div>
    @endunless

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Today') }}</p>
            <p class="kpi-value">{{ number_format($todayCount) }}</p>
            <p class="kpi-note">{{ __('Messages sent or queued today') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Sent') }}</p>
            <p class="kpi-value">{{ number_format($sentCount) }}</p>
            <p class="kpi-note">{{ __('Accepted by the gateway') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Failed') }}</p>
            <p class="kpi-value">{{ number_format($failedCount) }}</p>
            <p class="kpi-note">{{ __('Invalid numbers or errors') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Gateway') }}</p>
            <p class="kpi-value truncate">{{ $gatewayNames[$activeGateway] ?? \Illuminate\Support\Str::headline($activeGateway) }}</p>
            <p class="kpi-note">{{ match (true) { $activeGateway === 'mock' => __('Test mode: no real SMS is sent'), $gatewayReady => __('Ready to send'), default => __('Not set up yet') } }}</p>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ([
            [__('Emergency closure alert'), __('One SMS to every parent, for a closure or an urgent notice.'), route('admin.messaging.compose', ['template' => 'emergency']), __('Write the alert')],
            [__('Absence alerts'), __('Parents get an SMS when their child is marked absent, once switched on in Gateway settings.'), route('admin.attendance.index'), __('Take attendance')],
            [__('Fee due reminders'), __('An SMS before and after an invoice is due, once switched on in Gateway settings.'), route('admin.fees.reports.dues'), __('See outstanding dues')],
        ] as [$heading, $hint, $url, $action])
            <section class="card flex flex-col p-5">
                <h2 class="card-title">{{ $heading }}</h2>
                <p class="mt-1 flex-1 text-sm text-muted">{{ $hint }}</p>
                <a href="{{ $url }}" class="card-link mt-3">{{ $action }} <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" /></a>
            </section>
        @endforeach
    </div>

    <div class="mb-3 flex items-center justify-between gap-4">
        <h2 class="card-title">{{ __('Recent messages') }}</h2>
        @if ($recentLogs->isNotEmpty())
            <a href="{{ route('admin.messaging.logs') }}" class="card-link">{{ __('See all') }} <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" /></a>
        @endif
    </div>
    @if ($recentLogs->isEmpty())
        <x-admin.empty :title="__('No SMS sent yet')" icon="chat-bubble-left-ellipsis" :action="route('admin.messaging.compose')" :action-label="__('Send SMS')" action-icon="paper-airplane" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Time') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Recipient') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Purpose') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Message') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($recentLogs as $log)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($log->created_at, true) !!}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="block text-ink tabular-nums">{{ $log->recipient_phone }}</span>
                        @if ($log->recipient_name)<span class="block max-w-40 truncate text-xs text-muted">{{ $log->recipient_name }}</span>@endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap"><span class="badge badge-neutral">{{ __(\Illuminate\Support\Str::headline($log->purpose)) }}</span></td>
                    <td class="px-4 py-3 text-muted"><span class="line-clamp-2 max-w-md">{{ $log->message }}</span></td>
                    <td class="px-4 py-3 whitespace-nowrap">@include('admin.messaging.partials.status-badge', ['log' => $log])</td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
