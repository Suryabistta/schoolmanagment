@extends('layouts.admin')

@section('title', __('SMS Delivery Logs'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')],
        ['label' => __('Delivery Logs')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('SMS Delivery Logs')" :description="__('Audit trail of all sent messages, delivery confirmations, and recipient logs.')">
        <a href="{{ route('admin.messaging.compose') }}" class="btn btn-primary">
            <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
            <span>{{ __('Compose SMS') }}</span>
        </a>
    </x-admin.page-header>

    {{-- One broadcast: per-recipient progress while the queue worker sends it --}}
    @if ($batchCounts !== null)
        @php($waiting = ($batchCounts['queued'] ?? 0) + ($batchCounts['sending'] ?? 0))
        <div class="card mb-6 p-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
            <div class="font-semibold text-ink">{{ __('This broadcast') }}</div>
            <div><span class="font-bold text-emerald-700">{{ number_format($batchCounts['sent'] ?? 0) }}</span> {{ __('sent') }}</div>
            <div><span class="font-bold text-slate-700">{{ number_format($waiting) }}</span> {{ __('waiting') }}</div>
            <div><span class="font-bold text-rose-700">{{ number_format(($batchCounts['failed'] ?? 0) + ($batchCounts['skipped'] ?? 0)) }}</span> {{ __('not sent') }}</div>
            <div class="ml-auto flex items-center gap-3 text-xs">
                @if ($waiting > 0)
                    <span class="text-muted">{{ __('Still sending in the background.') }}</span>
                    <a href="{{ request()->fullUrl() }}" class="font-semibold text-primary hover:underline">{{ __('Refresh') }}</a>
                @endif
                <a href="{{ route('admin.messaging.logs') }}" class="font-semibold text-primary hover:underline">{{ __('All logs') }}</a>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.messaging.logs') }}" class="flex flex-wrap items-end gap-3">
            @if (request()->filled('batch'))
                <input type="hidden" name="batch" value="{{ request('batch') }}">
            @endif
            <div class="w-full sm:w-44">
                <label for="status" class="form-label">{{ __('Status') }}</label>
                <select name="status" id="status" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="queued" @selected(request('status') === 'queued')>{{ __('Queued') }}</option>
                    <option value="sent" @selected(request('status') === 'sent')>{{ __('Sent') }}</option>
                    <option value="failed" @selected(request('status') === 'failed')>{{ __('Failed') }}</option>
                    <option value="skipped" @selected(request('status') === 'skipped')>{{ __('Not sent (no gateway)') }}</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label for="purpose" class="form-label">{{ __('Purpose') }}</label>
                <select name="purpose" id="purpose" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">{{ __('All Categories') }}</option>
                    <option value="absence_alert" @selected(request('purpose') === 'absence_alert')>{{ __('Absence Alert') }}</option>
                    <option value="fee_due" @selected(request('purpose') === 'fee_due')>{{ __('Fee Due') }}</option>
                    <option value="emergency" @selected(request('purpose') === 'emergency')>{{ __('Emergency') }}</option>
                    <option value="announcement" @selected(request('purpose') === 'announcement')>{{ __('Announcement') }}</option>
                    <option value="custom" @selected(request('purpose') === 'custom')>{{ __('Custom') }}</option>
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="search" class="form-label">{{ __('Search phone or content') }}</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="9841..." class="form-input w-full">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
                @if (request()->hasAny(['status', 'purpose', 'search', 'batch']))
                    <a href="{{ route('admin.messaging.logs') }}" class="btn btn-ghost btn-sm">{{ __('Clear') }}</a>
                @endif
            </div>
        </form>
    </div>

    @if ($logs->isEmpty())
        <x-admin.empty :title="__('No SMS logs match criteria')" icon="chat-bubble-left-ellipsis" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-muted uppercase text-2xs font-semibold tracking-wider">
                            <th class="px-4 py-3">{{ __('Timestamp') }}</th>
                            <th class="px-4 py-3">{{ __('Recipient') }}</th>
                            <th class="px-4 py-3">{{ __('Category') }}</th>
                            <th class="px-4 py-3">{{ __('Message') }}</th>
                            <th class="px-4 py-3">{{ __('Gateway') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-muted">
                                    {{ \App\Support\NepaliDate::format($log->created_at, withTime: true) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-ink">{{ $log->recipient_phone }}</div>
                                    @if ($log->recipient_name)
                                        <div class="text-2xs text-muted">{{ $log->recipient_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-2xs font-medium text-slate-700 capitalize">
                                        {{ __(\Illuminate\Support\Str::headline($log->purpose)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 max-w-sm">
                                    <div class="line-clamp-2">{{ $log->message }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs uppercase text-muted">
                                    {{ $log->gateway }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @include('admin.messaging.partials.status-badge', ['log' => $log])
                                    @if ($log->error_message && in_array($log->status, ['failed', 'skipped'], true))
                                        <div class="text-3xs text-rose-600 truncate max-w-32">{{ $log->error_message }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-border px-4 py-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
