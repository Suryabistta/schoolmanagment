@extends('layouts.admin')

@section('title', 'SMS Delivery Logs')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'SMS & Alerts', 'url' => route('admin.messaging.index')],
        ['label' => 'Delivery Logs']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="SMS Delivery Logs" description="Audit trail of all sent messages, delivery confirmations, and recipient logs.">
        <a href="{{ route('admin.messaging.compose') }}" class="btn btn-primary">
            <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
            <span>Compose SMS</span>
        </a>
    </x-admin.page-header>

    {{-- Filters --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.messaging.logs') }}" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-44">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="sent" @selected(request('status') === 'sent')>Delivered (Sent)</option>
                    <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label for="purpose" class="form-label">Purpose</label>
                <select name="purpose" id="purpose" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="absence_alert" @selected(request('purpose') === 'absence_alert')>Absence Alert</option>
                    <option value="fee_due" @selected(request('purpose') === 'fee_due')>Fee Due</option>
                    <option value="emergency" @selected(request('purpose') === 'emergency')>Emergency</option>
                    <option value="announcement" @selected(request('purpose') === 'announcement')>Announcement</option>
                    <option value="custom" @selected(request('purpose') === 'custom')>Custom</option>
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="search" class="form-label">Search phone or content</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="9841..." class="form-input w-full">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if (request()->hasAny(['status', 'purpose', 'search']))
                    <a href="{{ route('admin.messaging.logs') }}" class="btn btn-ghost text-xs">Clear</a>
                @endif
            </div>
        </form>
    </div>

    @if ($logs->isEmpty())
        <x-admin.empty title="No SMS logs match criteria" icon="chat-bubble-left-ellipsis" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-muted uppercase text-2xs font-semibold tracking-wider">
                            <th class="px-4 py-3">Timestamp</th>
                            <th class="px-4 py-3">Recipient</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Message</th>
                            <th class="px-4 py-3">Gateway</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-muted">
                                    {{ $log->created_at->format('Y-m-d g:i A') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-ink">{{ $log->recipient_phone }}</div>
                                    @if ($log->recipient_name)
                                        <div class="text-2xs text-muted">{{ $log->recipient_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-2xs font-medium text-slate-700 capitalize">
                                        {{ str_replace('_', ' ', $log->purpose) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 max-w-sm">
                                    <div class="line-clamp-2">{{ $log->message }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs uppercase text-muted">
                                    {{ $log->gateway }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($log->status === 'sent')
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-2xs font-bold text-emerald-700 border border-emerald-200">
                                            Delivered
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-2xs font-bold text-rose-700 border border-rose-200" title="{{ $log->error_message }}">
                                            Failed
                                        </span>
                                        @if ($log->error_message)
                                            <div class="text-3xs text-rose-600 truncate max-w-32">{{ $log->error_message }}</div>
                                        @endif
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
