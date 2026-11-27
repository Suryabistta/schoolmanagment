@extends('layouts.admin')

@section('title', __('Fee Collection'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Counter collect')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Collection')" :description="__('Counter fee collection: search for a student by name, admission number, or class to collect fees.')" />
    @include('admin.fees._nav')

    {{-- Today's Cash & Counter Summary Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Today\'s Cash Collected') }}</span>
            <span class="mt-1 block text-2xl font-bold text-ink">{{ \App\Services\Fees\Money::format($todayCash) }}</span>
            <span class="mt-0.5 block text-xs text-muted">{{ __('Received by you today') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Receipts Issued') }}</span>
            <span class="mt-1 block text-2xl font-bold text-ink">{{ $todayCount }}</span>
            <span class="mt-0.5 block text-xs text-muted">{{ __('Total valid receipts today') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Receipts Awaiting Approval') }}</span>
            <span class="mt-1 block text-2xl font-bold text-ink {{ $pendingApprovals > 0 ? 'text-amber-600' : '' }}">{{ $pendingApprovals }}</span>
            <span class="mt-0.5 block text-xs text-muted">
                @if ($pendingApprovals > 0)
                    <a href="{{ route('admin.fees.receipts.index', ['state' => 'pending']) }}" class="text-link hover:underline">{{ __('Review pending receipts') }}</a>
                @else
                    {{ __('Nothing awaiting approval') }}
                @endif
            </span>
        </div>
    </div>

    {{-- Search / Class Filter --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-64 flex-1">
                <label for="search-input" class="sr-only">{{ __('Student name or admission number') }}</label>
                <input type="search" id="search-input" name="q" value="{{ $q }}" placeholder="{{ __('Search by student name or admission number...') }}" class="form-input w-full" autofocus>
            </div>
            <div class="w-auto">
                <label for="class-select" class="sr-only">{{ __('Class') }}</label>
                <select id="class-select" name="class" class="form-input w-auto">
                    <option value="">{{ __('All classes') }}</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Find student') }}</button>
            @if ($q !== '' || $classId)
                <a href="{{ route('admin.fees.index') }}" class="btn btn-secondary">{{ __('Clear') }}</a>
            @endif
        </form>
    </div>

    {{-- Results Table --}}
    @if ($students->isNotEmpty())
        <div class="panel overflow-hidden table-stack relative">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Admission No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Student Name') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Class & Section') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Outstanding Dues') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Action') }}</th>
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
                                        <span class="text-xs">· {{ __('Roll :number', ['number' => $student->currentEnrollment->roll_no]) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-medium">
                                    @if ($due > 0)
                                        <span class="text-amber-700">{{ \App\Services\Fees\Money::format((int) $due) }}</span>
                                    @else
                                        <span class="text-emerald-700">{{ __('Paid up') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.collect', $student) }}" class="btn btn-primary btn-sm">{{ __('Collect fees') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($q !== '' || $classId)
        <x-admin.empty :title="__('No students found')" icon="magnifying-glass">
            {{ __('No active students matched your search criteria. Try a different name or admission number.') }}
        </x-admin.empty>
    @else
        <div class="panel p-8 text-center">
            <x-heroicon-o-magnifying-glass class="mx-auto size-10 text-muted" aria-hidden="true" />
            <h2 class="mt-2 text-base font-semibold text-ink">{{ __('Search for a student to collect fees') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Type an admission number, student name, or select a class above to get started.') }}</p>
        </div>
    @endif
@endsection
