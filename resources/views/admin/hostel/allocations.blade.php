@extends('layouts.admin')

@section('title', 'Hostel Bed Allocations')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Hostel', 'url' => route('admin.hostel.index')],
        ['label' => 'Bed Allocations']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Student Bed Allocations" description="Manage boarding student bed allotments, check-ins, and departures.">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.hostel.index') }}" class="btn btn-secondary">Back to Hostels</a>
            <a href="{{ route('admin.hostel.allocations.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>Allocate Bed</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <x-admin.filters :search="$search" :placeholder="__('Search student name or admission no.')">
        <label for="filter-building" class="sr-only">{{ __('Hostel') }}</label>
        <select id="filter-building" name="building" class="form-select w-auto">
            <option value="">{{ __('All hostels') }}</option>
            @foreach ($buildings as $value => $label)
                <option value="{{ $value }}" @selected((string) request('building') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select w-auto">
            @foreach (['allocated' => __('Living there now'), 'vacated' => __('Left (vacated)'), 'all' => __('Everyone')] as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    <div class="card p-6">
        @if ($allocations->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-user-group class="size-12 mx-auto text-slate-300 mb-3" aria-hidden="true" />
                @if (request()->hasAny(['q', 'building', 'status']))
                    <p class="font-medium text-slate-700">{{ __('No bed allocations match these filters.') }}</p>
                @else
                    <p class="font-medium text-slate-700">No students allocated to hostel beds yet.</p>
                    <a href="{{ route('admin.hostel.allocations.create') }}" class="btn btn-primary mt-4">Allocate First Student</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Hostel &amp; Room</th>
                            <th class="py-3 px-4">Bed No</th>
                            <th class="py-3 px-4">Allocated Date</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($allocations as $a)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $a->student?->fullName() }}</div>
                                    <div class="text-xs text-muted">{{ $a->student?->admission_no }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $a->room?->building?->name }}</div>
                                    <div class="text-xs text-muted font-mono">Room {{ $a->room?->room_no }} ({{ $a->room?->room_type }})</div>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-xs text-slate-800">
                                    Bed {{ $a->bed_no }}
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $a->allocated_at->format('Y-m-d') }}
                                    <div class="text-2xs text-muted">{{ \App\Support\NepaliDate::bs($a->allocated_at) }} BS</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($a->status === 'allocated')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">Allocated</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">Vacated</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if ($a->status === 'allocated')
                                        <form method="POST" action="{{ route('admin.hostel.allocations.vacate', $a) }}" class="inline" onsubmit="return confirm('Mark this bed vacated by the student?')">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary text-2xs py-1 px-2.5 text-rose-700 border-rose-200 hover:bg-rose-50">
                                                Vacate Bed
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">Vacated on {{ $a->vacated_at?->format('Y-m-d') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $allocations->links() }}
            </div>
        @endif
    </div>
@endsection
