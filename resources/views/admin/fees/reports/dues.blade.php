@extends('layouts.admin')

@section('title', __('Outstanding Fee Dues Report'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Outstanding Dues')]]" />
@endsection

@php $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa); @endphp

@section('content')
    <x-admin.page-header :title="__('Outstanding Fee Dues')" :description="__('Summary and student list of all unpaid and partially paid fee invoices.')">
        <a href="{{ route('admin.fees.reports.dues', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Outstanding Balance') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $money((int) $totalDue) }}</p>
            <p class="kpi-note">{{ trans_choice(':count unpaid invoice record|:count unpaid invoice records', $invoices->total()) }}</p>
        </div>
        @if ($advanceStudents->isNotEmpty())
            <div class="card kpi">
                <p class="kpi-label">{{ __('Advance held') }}</p>
                <p class="kpi-value whitespace-nowrap">{{ $money($advanceTotal) }}</p>
                <p class="kpi-note"><a href="#h-advance" class="text-link hover:underline">{{ trans_choice(':count student|:count students', $advanceBalances->count(), ['count' => $advanceBalances->count()]) }}</a></p>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.fees.reports.dues') }}" class="toolbar" role="search">
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="dues-q" class="sr-only">{{ __('Search student name, admission number or invoice number') }}</label>
            <input type="search" id="dues-q" name="q" value="{{ $q }}" placeholder="{{ __('Student name or admission number') }}" class="form-input">
        </div>
        <label for="dues-class" class="sr-only">{{ __('Class') }}</label>
        <select id="dues-class" name="class" class="form-select">
            <option value="">{{ __('All classes') }}</option>
            @foreach ($classes as $id => $label)
                <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if ($q !== '' || $classId)
            <a href="{{ route('admin.fees.reports.dues') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($invoices->isEmpty())
        <x-admin.empty :title="__('No outstanding dues found')" icon="check-badge">
            {{ __('No students have overdue invoices matching your filter criteria.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Invoice No') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Fee') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Fine') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Paid') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Due Balance') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($invoices as $inv)
                <tr>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $inv->student?->fullName() }}</span>
                        <span class="block text-xs text-muted"><span class="tabular-nums">{{ $inv->student?->admission_no }}</span> · {{ $inv->enrollment?->section?->label() ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="link-action whitespace-nowrap tabular-nums">{{ $inv->invoice_no }}</a>
                        <span class="block text-xs text-muted">{{ $inv->periodLabel() }} · {{ __('Due :date', ['date' => \App\Support\NepaliDate::format($inv->due_on)]) }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums text-muted">{{ $money($inv->amount) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums text-muted">{{ $inv->fine > 0 ? $money($inv->fine) : '—' }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums text-muted">{{ $money($inv->paid) }}</td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($inv->balance()) }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.collect', $inv->student) }}" class="link-action">{{ __('Collect') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($invoices->hasPages())
            <div class="mt-6">{{ $invoices->links() }}</div>
        @endif
    @endif

    @if ($advanceStudents->isNotEmpty())
        <section class="card table-stack relative mt-8" aria-labelledby="h-advance">
            <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0">
                <div class="min-w-0">
                    <h2 id="h-advance" class="card-title">{{ __('Advance held: :amount for :count student(s)', ['amount' => $money($advanceTotal), 'count' => $advanceBalances->count()]) }}</h2>
                    <p class="card-subtitle max-w-3xl">{{ __('Money received above the dues, kept per student. It pays their next invoices automatically when they are generated, or is refunded from the student\'s collect page.') }}</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Student') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Class') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Advance held') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($advanceStudents as $holder)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-ink">{{ $holder->fullName() }}</span>
                                    <span class="block text-xs text-muted tabular-nums">{{ $holder->admission_no }}</span>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $holder->currentEnrollment?->section?->label() ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($advanceBalances[$holder->id]) }}</td>
                                <td class="px-5 py-3"><div class="flex justify-end gap-3"><a href="{{ route('admin.fees.collect', $holder) }}" class="link-action">{{ __('Open') }}</a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
