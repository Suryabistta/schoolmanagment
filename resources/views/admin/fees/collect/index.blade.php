@extends('layouts.admin')

@section('title', 'Fee Collection')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Counter collect']]" />@endsection

@section('content')
    <x-admin.page-header title="Fee Collection" description="Counter fee collection: search for a student by name, admission number, or class to collect fees." />
    @include('admin.fees._nav')

    {{-- Today's Cash & Counter Summary Cards --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Today's Cash Collected</span>
            <span class="mt-1 block text-2xl font-bold text-ink">{{ \App\Services\Fees\Money::format($todayCash) }}</span>
            <span class="mt-0.5 block text-xs text-muted">Received by you today</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Receipts Issued</span>
            <span class="mt-1 block text-2xl font-bold text-ink">{{ $todayCount }}</span>
            <span class="mt-0.5 block text-xs text-muted">Total valid receipts today</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Pending Bank Deposits</span>
            <span class="mt-1 block text-2xl font-bold text-ink {{ $pendingApprovals > 0 ? 'text-amber-600' : '' }}">{{ $pendingApprovals }}</span>
            <span class="mt-0.5 block text-xs text-muted">
                @if ($pendingApprovals > 0)
                    <a href="{{ route('admin.fees.receipts.index', ['state' => 'pending']) }}" class="text-link hover:underline">Review pending deposits</a>
                @else
                    All deposits approved
                @endif
            </span>
        </div>
    </div>

    {{-- Search / Class Filter --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-64 flex-1">
                <label for="search-input" class="sr-only">Student name or admission number</label>
                <input type="search" id="search-input" name="q" value="{{ $q }}" placeholder="Search by student name or admission number..." class="form-input w-full" autofocus>
            </div>
            <div class="w-auto">
                <label for="class-select" class="sr-only">Class</label>
                <select id="class-select" name="class" class="form-input w-auto">
                    <option value="">All classes</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Find student</button>
            @if ($q !== '' || $classId)
                <a href="{{ route('admin.fees.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
    </div>

    {{-- Results Table --}}
    @if ($students->isNotEmpty())
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Admission No</th>
                            <th scope="col" class="px-4 py-3">Student Name</th>
                            <th scope="col" class="px-4 py-3">Class & Section</th>
                            <th scope="col" class="px-4 py-3 text-right">Outstanding Dues</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($students as $student)
                            @php $due = $dues[$student->id] ?? 0; @endphp
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-medium text-ink">{{ $student->admission_no }}</td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $student->fullName() }}
                                    @if ($student->name_np)<span class="block text-xs text-muted">{{ $student->name_np }}</span>@endif
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    {{ $student->currentEnrollment?->section?->label() ?? '—' }}
                                    @if ($student->currentEnrollment?->roll_no)
                                        <span class="text-xs">· Roll {{ $student->currentEnrollment->roll_no }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-medium">
                                    @if ($due > 0)
                                        <span class="text-amber-700">{{ \App\Services\Fees\Money::format((int) $due) }}</span>
                                    @else
                                        <span class="text-emerald-700">Paid up</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.collect', $student) }}" class="btn btn-primary text-xs">Collect fees</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($q !== '' || $classId)
        <x-admin.empty title="No students found" icon="magnifying-glass">
            No active students matched your search criteria. Try a different name or admission number.
        </x-admin.empty>
    @else
        <div class="panel p-8 text-center">
            <x-heroicon-o-magnifying-glass class="mx-auto size-10 text-muted" aria-hidden="true" />
            <h2 class="mt-2 text-base font-semibold text-ink">Search for a student to collect fees</h2>
            <p class="mt-1 text-sm text-muted">Type an admission number, student name, or select a class above to get started.</p>
        </div>
    @endif
@endsection
