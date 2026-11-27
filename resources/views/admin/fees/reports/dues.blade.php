@extends('layouts.admin')

@section('title', __('Outstanding Fee Dues Report'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Outstanding Dues')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Outstanding Fee Dues') }}</h1>
            <p class="text-sm text-muted">{{ __('Summary and student list of all unpaid and partially paid fee invoices.') }}</p>
        </div>
        <div>
            <a href="{{ route('admin.fees.reports.dues', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary">
                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                <span>{{ __('Export CSV') }}</span>
            </a>
        </div>
    </div>

    @include('admin.fees._nav')

    {{-- Total Due Banner --}}
    <div class="panel p-5 mb-6 flex flex-wrap items-center justify-between gap-4 bg-amber-50/50 border-amber-200">
        <div>
            <span class="block text-xs font-semibold uppercase tracking-wider text-amber-800">{{ __('Total Outstanding Balance') }}</span>
            <span class="mt-1 block text-3xl font-extrabold text-amber-900">{{ \App\Services\Fees\Money::format((int) $totalDue) }}</span>
            <span class="text-xs text-amber-700">{{ __('Across active unpaid invoices') }}</span>
        </div>
        <div class="text-right">
            <span class="text-sm font-semibold text-ink">{{ trans_choice(':count unpaid invoice record|:count unpaid invoice records', $invoices->total()) }}</span>
        </div>
    </div>

    @if ($advanceStudents->isNotEmpty())
        <section class="panel mb-6 overflow-hidden border-violet-200" aria-labelledby="h-advance">
            <div class="border-b border-line bg-violet-50 p-4">
                <h2 id="h-advance" class="font-semibold text-violet-900 text-sm">{{ __('Advance held: :amount for :count student(s)', ['amount' => \App\Services\Fees\Money::format($advanceTotal), 'count' => $advanceBalances->count()]) }}</h2>
                <p class="text-xs text-violet-800">{{ __('Money received above the dues, kept per student. It pays their next invoices automatically when they are generated, or is refunded from the student\'s collect page.') }}</p>
            </div>
            <div class="overflow-x-auto table-stack relative">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Class') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Advance held') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($advanceStudents as $holder)
                            <tr>
                                <td class="px-4 py-2">
                                    <span class="font-medium text-ink">{{ $holder->fullName() }}</span>
                                    <span class="block text-xs font-mono text-muted">{{ $holder->admission_no }}</span>
                                </td>
                                <td class="px-4 py-2 text-xs text-muted">{{ $holder->currentEnrollment?->section?->label() ?? '—' }}</td>
                                <td class="px-4 py-2 text-right font-bold text-violet-800">{{ \App\Services\Fees\Money::format($advanceBalances[$holder->id]) }}</td>
                                <td class="px-4 py-2 text-right"><a href="{{ route('admin.fees.collect', $holder) }}" class="text-link hover:underline text-xs">{{ __('Open') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.reports.dues') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <label for="dues-q" class="sr-only">{{ __('Search student name, admission number or invoice number') }}</label>
                <input type="search" id="dues-q" name="q" value="{{ $q }}" placeholder="{{ __('Search student name or admission number...') }}" class="form-input w-full">
            </div>
            <div class="w-auto">
                <label for="dues-class" class="sr-only">{{ __('Class') }}</label>
                <select id="dues-class" name="class" class="form-input w-auto">
                    <option value="">{{ __('All classes') }}</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Filter') }}</button>
            @if ($q !== '' || $classId)
                <a href="{{ route('admin.fees.reports.dues') }}" class="btn btn-secondary">{{ __('Reset') }}</a>
            @endif
        </form>
    </div>

    @if ($invoices->isEmpty())
        <x-admin.empty :title="__('No outstanding dues found')" icon="check-badge">
            {{ __('No students have overdue invoices matching your filter criteria.') }}
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden table-stack relative">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Admission No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Student Name') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Class') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Invoice No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Due Date') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Fee') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Fine') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Paid') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Due Balance') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($invoices as $inv)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-medium text-ink">{{ $inv->student?->admission_no }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $inv->student?->fullName() }}</td>
                                <td class="px-4 py-3 text-muted">{{ $inv->enrollment?->section?->label() ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="text-link hover:underline">{{ $inv->invoice_no }}</a>
                                    <span class="block font-sans text-muted">{{ $inv->periodLabel() }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">{{ \App\Support\NepaliDate::format($inv->due_on) }}</td>
                                <td class="px-4 py-3 text-right text-muted">{{ \App\Services\Fees\Money::format($inv->amount) }}</td>
                                <td class="px-4 py-3 text-right text-muted">
                                    {{ $inv->fine > 0 ? \App\Services\Fees\Money::format($inv->fine) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ \App\Services\Fees\Money::format($inv->paid) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-amber-700">
                                    {{ \App\Services\Fees\Money::format($inv->balance()) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.collect', $inv->student) }}" class="btn btn-primary btn-sm">{{ __('Collect') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($invoices->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $invoices->links() }}</div>
            @endif
        </div>
    @endif
@endsection
