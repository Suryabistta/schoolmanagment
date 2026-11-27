@extends('layouts.admin')

@section('title', 'Gate Pass & Student Outpass')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Gate Pass']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Gate Pass &amp; Student Outpass" description="Digital campus exit permissions, day outpass, homepass, and real-time gate security verification.">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.outpass.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>Issue Outpass</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Total Passes Issued</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_passes']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Pending Verification</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['pending_approval']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Currently Departed</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['currently_departed']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Returned Today</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['returned_today']) }}</p>
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.outpass.index') }}" class="flex flex-1 items-center gap-3 w-full sm:w-auto">
                <div class="relative flex-1 max-w-sm">
                    <label for="outpass-search" class="sr-only">{{ __('Search student name or admission no.') }}</label>
                    <input id="outpass-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search student name or admission no..." class="form-input w-full pl-9">
                    <x-heroicon-o-magnifying-glass class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true" />
                </div>
                <label for="outpass-status" class="sr-only">{{ __('Status') }}</label>
                <select id="outpass-status" name="status" class="form-select text-xs">
                    <option value="">All Statuses</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved / Ready</option>
                    <option value="departed" {{ request('status') === 'departed' ? 'selected' : '' }}>Departed Campus</option>
                    <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Returned Safely</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
            </form>
        </div>

        @if ($outpasses->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-arrow-right-on-rectangle class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">No gate passes logged.</p>
                <a href="{{ route('admin.outpass.create') }}" class="btn btn-primary mt-4">Issue an Outpass</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Pass Type &amp; Reason</th>
                            <th class="py-3 px-4">Departure Time</th>
                            <th class="py-3 px-4">Expected Return</th>
                            <th class="py-3 px-4">Guardian Contact</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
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
                                        {{ str_replace('_', ' ', $pass->pass_type) }}
                                    </span>
                                    <div class="text-xs text-slate-700 mt-1">{{ $pass->reason }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $pass->departure_at->format('Y-m-d H:i') }}
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $pass->expected_return_at->format('Y-m-d H:i') }}
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <div>{{ $pass->guardian_name ?? '—' }}</div>
                                    <div class="font-mono text-muted">{{ $pass->guardian_phone }}</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($pass->status === 'returned')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">Returned</span>
                                    @elseif ($pass->status === 'departed')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 animate-pulse">Outside</span>
                                    @elseif ($pass->status === 'approved')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-sky-50 text-sky-700">Approved</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">Pending</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="{{ route('admin.outpass.slip', $pass) }}" target="_blank" class="text-primary hover:underline text-xs font-medium">Slip</a>

                                    @if ($pass->status === 'approved')
                                        <form method="POST" action="{{ route('admin.outpass.depart', $pass) }}" class="inline" onsubmit="return confirm('Confirm student has exited gate?')">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary text-2xs py-1 px-2 text-rose-700 border-rose-200 hover:bg-rose-50">
                                                Mark Exit
                                            </button>
                                        </form>
                                    @elseif ($pass->status === 'departed')
                                        <form method="POST" action="{{ route('admin.outpass.return', $pass) }}" class="inline" onsubmit="return confirm('Confirm student has returned to campus?')">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary text-2xs py-1 px-2 text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                                Mark Return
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
