@extends('layouts.admin')

@section('title', __('Gate Pass & Student Outpass'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Gate Pass')]
    ]" />
@endsection

@section('content')
    @php
        $passTypes = ['day_outpass' => __('Day outpass'), 'homepass' => __('Homepass'), 'medical' => __('Medical'), 'emergency' => __('Emergency')];
    @endphp
    <x-admin.page-header :title="__('Gate Pass & Student Outpass')" :description="__('Digital campus exit permissions, day outpass, homepass, and real-time gate security verification.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.outpass.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Issue Outpass') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ __(session('status')) }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Passes Issued') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_passes']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Pending Verification') }}</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['pending_approval']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Currently Departed') }}</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['currently_departed']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Returned Today') }}</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['returned_today']) }}</p>
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.outpass.index') }}" class="flex flex-1 items-center gap-3 w-full sm:w-auto">
                <div class="relative flex-1 max-w-sm">
                    <label for="outpass-search" class="sr-only">{{ __('Search student name or admission no.') }}</label>
                    <input id="outpass-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search student name or admission no...') }}" class="form-input w-full pl-9">
                    <x-heroicon-o-magnifying-glass class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true" />
                </div>
                <label for="outpass-status" class="sr-only">{{ __('Status') }}</label>
                <select id="outpass-status" name="status" class="form-select text-xs">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>{{ __('Approved / Ready') }}</option>
                    <option value="departed" {{ request('status') === 'departed' ? 'selected' : '' }}>{{ __('Departed Campus') }}</option>
                    <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>{{ __('Returned Safely') }}</option>
                </select>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
            </form>
        </div>

        @if ($outpasses->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-arrow-right-on-rectangle class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No gate passes logged.') }}</p>
                <a href="{{ route('admin.outpass.create') }}" class="btn btn-primary mt-4">{{ __('Issue an Outpass') }}</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">{{ __('Student') }}</th>
                            <th class="py-3 px-4">{{ __('Pass Type & Reason') }}</th>
                            <th class="py-3 px-4">{{ __('Departure Time') }}</th>
                            <th class="py-3 px-4">{{ __('Expected Return') }}</th>
                            <th class="py-3 px-4">{{ __('Guardian Contact') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($outpasses as $pass)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $pass->student?->fullName() }}</div>
                                    <div class="text-xs text-muted">{{ $pass->student?->admission_no }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700 capitalize">
                                        {{ $passTypes[$pass->pass_type] ?? str_replace('_', ' ', $pass->pass_type) }}
                                    </span>
                                    <div class="text-xs text-slate-700 mt-1">{{ $pass->reason }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs tabular-nums">
                                    {{ \App\Support\NepaliDate::format($pass->departure_at, withTime: true) }}
                                </td>
                                <td class="py-3 px-4 text-xs tabular-nums">
                                    {{ \App\Support\NepaliDate::format($pass->expected_return_at, withTime: true) }}
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <div>{{ $pass->guardian_name ?? '—' }}</div>
                                    <div class="font-mono text-muted">{{ $pass->guardian_phone }}</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($pass->status === 'returned')
                                        <span class="badge bg-emerald-50 text-emerald-700">{{ __('Returned') }}</span>
                                    @elseif ($pass->status === 'departed')
                                        <span class="badge bg-rose-50 text-rose-700 animate-pulse">{{ __('Outside') }}</span>
                                    @elseif ($pass->status === 'approved')
                                        <span class="badge bg-sky-50 text-sky-700">{{ __('Approved') }}</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-600">{{ __('Pending') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="{{ route('admin.outpass.slip', $pass) }}" target="_blank" class="link-action text-xs">{{ __('Slip') }}</a>

                                    @if ($pass->status === 'approved')
                                        <form method="POST" action="{{ route('admin.outpass.depart', $pass) }}" class="inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Confirm student has exited gate?')) }})">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-secondary text-rose-700 border-rose-200 hover:bg-rose-50">
                                                {{ __('Mark Exit') }}
                                            </button>
                                        </form>
                                    @elseif ($pass->status === 'departed')
                                        <form method="POST" action="{{ route('admin.outpass.return', $pass) }}" class="inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Confirm student has returned to campus?')) }})">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-secondary text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                                {{ __('Mark Return') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $outpasses->links() }}
            </div>
        @endif
    </div>
@endsection
