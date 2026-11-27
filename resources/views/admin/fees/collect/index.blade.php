@extends('layouts.admin')

@section('title', __('Fee Collection'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Counter collect')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Collection')" />

    {{-- Today at this counter --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
        <div class="card kpi col-span-2 sm:col-span-1">
            <p class="kpi-label">{{ __('Today\'s Cash Collected') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::format($todayCash) }}</p>
            <p class="kpi-note">{{ __('Received by you today') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Receipts Issued') }}</p>
            <p class="kpi-value">{{ $todayCount }}</p>
            <p class="kpi-note">{{ __('Total valid receipts today') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Receipts Awaiting Approval') }}</p>
            <p class="kpi-value">{{ $pendingApprovals }}</p>
            <p class="kpi-note">
                @if ($pendingApprovals > 0)
                    <a href="{{ route('admin.fees.receipts.index', ['state' => 'pending']) }}" class="text-link hover:underline">{{ __('Review pending receipts') }}</a>
                @else
                    {{ __('Nothing awaiting approval') }}
                @endif
            </p>
        </div>
    </div>

    {{-- Find the student --}}
    <form method="GET" action="{{ route('admin.fees.index') }}" class="toolbar" role="search">
        <div class="toolbar-search sm:w-96">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="search-input" class="sr-only">{{ __('Student name or admission number') }}</label>
            <input type="search" id="search-input" name="q" value="{{ $q }}" placeholder="{{ __('Student name or admission number') }}" class="form-input" autofocus>
        </div>
        <label for="class-select" class="sr-only">{{ __('Class') }}</label>
        <select id="class-select" name="class" class="form-select">
            <option value="">{{ __('All classes') }}</option>
            @foreach ($classes as $id => $label)
                <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">{{ __('Find student') }}</button>
        @if ($q !== '' || $classId)
            <a href="{{ route('admin.fees.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($students->isNotEmpty())
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class & Section') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Outstanding Dues') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($students as $student)
                @php $due = $dues[$student->id] ?? 0; @endphp
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.fees.collect', $student) }}" class="font-medium text-ink hover:underline">{{ $student->fullName() }}</a>
                        <span class="block text-xs text-muted"><span class="tabular-nums">{{ $student->admission_no }}</span>@if ($student->name_np) · {{ $student->name_np }}@endif</span>
                    </td>
                    <td class="px-4 py-3 text-muted">
                        {{ $student->currentEnrollment?->section?->label() ?? '—' }}
                        @if ($student->currentEnrollment?->roll_no)
                            <span class="text-xs">· {{ __('Roll :number', ['number' => $student->currentEnrollment->roll_no]) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if ($due > 0)
                            <span class="font-medium tabular-nums text-ink">{{ \App\Services\Fees\Money::format((int) $due) }}</span>
                        @else
                            <span class="badge badge-success">{{ __('Paid up') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.collect', $student) }}" class="link-action">{{ __('Collect fees') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @elseif ($q !== '' || $classId)
        <x-admin.empty :title="__('No students found')" icon="magnifying-glass">
            {{ __('No active students matched your search criteria. Try a different name or admission number.') }}
        </x-admin.empty>
    @else
        <x-admin.empty :title="__('Search for a student to collect fees')" icon="magnifying-glass">
            {{ __('Type an admission number, student name, or select a class above to get started.') }}
        </x-admin.empty>
    @endif
@endsection
