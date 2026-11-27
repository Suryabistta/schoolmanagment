@extends('layouts.admin')

@section('title', __('SMS & Messaging Gateway'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('SMS & Alerts')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Nepal SMS & Communication Gateway')" :description="__('Send bulk broadcasts, emergency school closure alerts, and automated absence/fee notifications.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.messaging.compose') }}" class="btn btn-primary">
                <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
                <span>{{ __('Compose SMS') }}</span>
            </a>
            <a href="{{ route('admin.messaging.settings') }}" class="btn btn-secondary">
                <x-heroicon-o-cog-6-tooth class="size-4" aria-hidden="true" />
                <span>{{ __('Gateway Settings') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Metrics Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <div class="text-xs text-muted uppercase tracking-wider font-semibold">{{ __('Today\'s Messages') }}</div>
            <div class="text-2xl font-bold text-ink mt-1">{{ number_format($todayCount) }}</div>
            <div class="text-2xs text-muted mt-1">{{ __('Dispatched today') }}</div>
        </div>

        <div class="card p-4">
            <div class="text-xs text-muted uppercase tracking-wider font-semibold">{{ __('Total Sent') }}</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($sentCount) }}</div>
            <div class="text-2xs text-emerald-700 mt-1">{{ __('Accepted by the gateway') }}</div>
        </div>

        <div class="card p-4">
            <div class="text-xs text-muted uppercase tracking-wider font-semibold">{{ __('Failed Dispatches') }}</div>
            <div class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($failedCount) }}</div>
            <div class="text-2xs text-rose-700 mt-1">{{ __('Invalid numbers or errors') }}</div>
        </div>

        <div class="card p-4">
            <div class="text-xs text-muted uppercase tracking-wider font-semibold">{{ __('Active Gateway') }}</div>
            <div class="text-xl font-bold text-primary mt-1 uppercase">{{ $activeGateway }}</div>
            <div class="text-2xs text-muted mt-1">
                @unless ($gatewayReady)
                    <span class="font-semibold text-rose-700">{{ __('Not configured: no SMS will be sent.') }}</span>
                @endunless
                <a href="{{ route('admin.messaging.settings') }}" class="underline hover:text-primary">{{ __('Configure provider') }}</a>
            </div>
        </div>
    </div>

    {{-- Quick Action Banners --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="card p-4 bg-gradient-to-br from-amber-50 to-orange-50 border-amber-200">
            <h3 class="font-bold text-amber-900 text-sm">{{ __('Emergency Closure Alert') }}</h3>
            <p class="text-xs text-amber-800 mt-1">{{ __('Instant broadcast to all parents.') }}</p>
            <div class="mt-3">
                <a href="{{ route('admin.messaging.compose', ['template' => 'emergency']) }}" class="btn btn-secondary btn-sm bg-white">
                    {{ __('Send Closure Alert') }}
                </a>
            </div>
        </div>

        <div class="card p-4 bg-gradient-to-br from-blue-50 to-indigo-50 border-blue-200">
            <h3 class="font-bold text-blue-900 text-sm">{{ __('Absence Auto-Alerts') }}</h3>
            <p class="text-xs text-blue-800 mt-1">{{ __('Instant parent alert on roll call absence.') }}</p>
            <div class="mt-3">
                <a href="{{ route('admin.attendance.index') }}" class="btn btn-secondary btn-sm bg-white">
                    {{ __('Take Morning Attendance') }}
                </a>
            </div>
        </div>

        <div class="card p-4 bg-gradient-to-br from-emerald-50 to-teal-50 border-emerald-200">
            <h3 class="font-bold text-emerald-900 text-sm">{{ __('Fee Due Reminders') }}</h3>
            <p class="text-xs text-emerald-800 mt-1">{{ __('Automated fee invoice reminders.') }}</p>
            <div class="mt-3">
                <a href="{{ route('admin.fees.reports.dues') }}" class="btn btn-secondary btn-sm bg-white">
                    {{ __('View Pending Invoices') }}
                </a>
            </div>
        </div>
    </div>

    {{-- Recent Logs --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-border bg-slate-50 flex items-center justify-between">
            <h3 class="font-bold text-ink text-sm">{{ __('Recent Dispatches') }}</h3>
            <a href="{{ route('admin.messaging.logs') }}" class="text-xs font-semibold text-primary hover:underline">
                {{ __('View All Logs →') }}
            </a>
        </div>

        @if ($recentLogs->isEmpty())
            <div class="p-8 text-center text-muted text-xs">{{ __('No SMS messages sent yet.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-100 text-muted uppercase text-2xs font-semibold tracking-wider">
                            <th class="px-4 py-3">{{ __('Time') }}</th>
                            <th class="px-4 py-3">{{ __('Recipient') }}</th>
                            <th class="px-4 py-3">{{ __('Purpose') }}</th>
                            <th class="px-4 py-3">{{ __('Message Preview') }}</th>
                            <th class="px-4 py-3">{{ __('Gateway') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($recentLogs as $log)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-muted">
                                    {{ \App\Support\NepaliDate::format($log->created_at, withTime: true) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-mono font-medium text-ink">{{ $log->recipient_phone }}</div>
                                    @if ($log->recipient_name)
                                        <div class="text-2xs text-muted truncate max-w-36">{{ $log->recipient_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-2xs font-medium text-slate-700 capitalize">
                                        {{ __(\Illuminate\Support\Str::headline($log->purpose)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 max-w-xs truncate">
                                    {{ $log->message }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs uppercase text-muted">
                                    {{ $log->gateway }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @include('admin.messaging.partials.status-badge', ['log' => $log])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
