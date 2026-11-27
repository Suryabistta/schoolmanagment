@extends('layouts.admin')

@section('title', __('Sent messages'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')],
        ['label' => __('Sent messages')]
    ]" />
@endsection

@section('content')
    {{-- Dates in table cells: the AD date on one line, the BS date in brackets under it (when both are shown). --}}
    @php
        $dateLines = fn ($date, bool $withTime = false) => str_replace(' (', '<br>(', e(\App\Support\NepaliDate::format($date, withTime: $withTime)));
    @endphp
    <x-admin.page-header :title="__('Sent messages')" :description="__('Every SMS the school sent, with its delivery status. Newest first.')" />

    {{-- One broadcast: per-recipient progress while the queue worker sends it --}}
    @if ($batchCounts !== null)
        @php($waiting = ($batchCounts['queued'] ?? 0) + ($batchCounts['sending'] ?? 0))
        <section class="card mb-6 flex flex-wrap items-center gap-x-6 gap-y-3 p-5" aria-labelledby="batch-heading">
            <h2 id="batch-heading" class="card-title">{{ __('This broadcast') }}</h2>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="badge badge-success tabular-nums">{{ number_format($batchCounts['sent'] ?? 0) }} {{ __('sent') }}</span>
                <span class="badge badge-neutral tabular-nums">{{ number_format($waiting) }} {{ __('waiting') }}</span>
                <span class="badge badge-danger tabular-nums">{{ number_format(($batchCounts['failed'] ?? 0) + ($batchCounts['skipped'] ?? 0)) }} {{ __('not sent') }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm sm:ml-auto">
                @if ($waiting > 0)
                    <span class="text-muted">{{ __('Still sending in the background.') }}</span>
                    <a href="{{ request()->fullUrl() }}" class="link-action">{{ __('Refresh') }}</a>
                @endif
                <a href="{{ route('admin.messaging.logs') }}" class="link-action">{{ __('All logs') }}</a>
            </div>
        </section>
    @endif

    <form method="GET" action="{{ route('admin.messaging.logs') }}" class="toolbar" role="search">
        @if (request()->filled('batch'))
            <input type="hidden" name="batch" value="{{ request('batch') }}">
        @endif
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="search" class="sr-only">{{ __('Search phone or content') }}</label>
            <input type="search" name="search" id="search" value="{{ request('search') }}" maxlength="100" placeholder="{{ __('Search phone or content') }}" class="form-input">
        </div>
        <label for="status" class="sr-only">{{ __('Status') }}</label>
        <select name="status" id="status" class="form-select" data-auto-submit>
            <option value="">{{ __('All statuses') }}</option>
            <option value="queued" @selected(request('status') === 'queued')>{{ __('Queued') }}</option>
            <option value="sent" @selected(request('status') === 'sent')>{{ __('Sent') }}</option>
            <option value="failed" @selected(request('status') === 'failed')>{{ __('Failed') }}</option>
            <option value="skipped" @selected(request('status') === 'skipped')>{{ __('Not sent (no gateway)') }}</option>
        </select>
        <label for="purpose" class="sr-only">{{ __('Purpose') }}</label>
        <select name="purpose" id="purpose" class="form-select" data-auto-submit>
            <option value="">{{ __('All purposes') }}</option>
            <option value="absence_alert" @selected(request('purpose') === 'absence_alert')>{{ __('Absence Alert') }}</option>
            <option value="fee_due" @selected(request('purpose') === 'fee_due')>{{ __('Fee Due') }}</option>
            <option value="emergency" @selected(request('purpose') === 'emergency')>{{ __('Emergency') }}</option>
            <option value="announcement" @selected(request('purpose') === 'announcement')>{{ __('Announcement') }}</option>
            <option value="custom" @selected(request('purpose') === 'custom')>{{ __('Custom') }}</option>
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['status', 'purpose', 'search', 'batch']))
            <a href="{{ route('admin.messaging.logs') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        @if (request()->hasAny(['status', 'purpose', 'search', 'batch']))
            <x-admin.empty :title="__('No SMS logs match criteria')" icon="chat-bubble-left-ellipsis" />
        @else
            <x-admin.empty :title="__('No SMS sent yet')" icon="chat-bubble-left-ellipsis" :action="route('admin.messaging.compose')" :action-label="__('Send SMS')" action-icon="paper-airplane" />
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Time') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Recipient') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Purpose') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Message') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Gateway') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($logs as $log)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($log->created_at, true) !!}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="block text-ink tabular-nums">{{ $log->recipient_phone }}</span>
                        @if ($log->recipient_name)<span class="block text-xs text-muted">{{ $log->recipient_name }}</span>@endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap"><span class="badge badge-neutral">{{ __(\Illuminate\Support\Str::headline($log->purpose)) }}</span></td>
                    <td class="px-4 py-3 text-muted"><span class="line-clamp-2 max-w-md">{{ $log->message }}</span></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ \Illuminate\Support\Str::headline($log->gateway) }}</td>
                    <td class="px-4 py-3">
                        @include('admin.messaging.partials.status-badge', ['log' => $log])
                        @if ($log->error_message && in_array($log->status, ['failed', 'skipped'], true))
                            <span class="mt-1 block max-w-48 truncate text-xs text-red-700">{{ $log->error_message }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
@endsection
