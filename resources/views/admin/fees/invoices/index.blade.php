@extends('layouts.admin')

@section('title', __('Fee Invoices'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Invoices')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Invoices')" :description="__('Monthly fee bills and one-off charges per student.')">
        <a href="{{ route('admin.fees.invoices.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Generate Invoices') }}</a>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.fees.invoices.index') }}" class="toolbar" role="search">
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="invoice-q" class="sr-only">{{ __('Search invoice number or student') }}</label>
            <input type="search" id="invoice-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search invoice number or student...') }}" class="form-input">
        </div>
        <label for="invoice-status" class="sr-only">{{ __('Payment status') }}</label>
        <select id="invoice-status" name="status" class="form-select">
            <option value="">{{ __('All payment statuses') }}</option>
            @foreach (\App\Enums\Fees\InvoiceStatus::cases() as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? null) === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <label for="invoice-kind" class="sr-only">{{ __('Kind') }}</label>
        <select id="invoice-kind" name="kind" class="form-select">
            <option value="">{{ __('Monthly bills and charges') }}</option>
            @foreach (\App\Enums\Fees\InvoiceKind::cases() as $kind)
                <option value="{{ $kind->value }}" @selected(($filters['kind'] ?? null) === $kind->value)>{{ $kind === \App\Enums\Fees\InvoiceKind::Monthly ? __('Monthly bills') : __('One-off charges') }}</option>
            @endforeach
        </select>
        <label for="invoice-class" class="sr-only">{{ __('Class') }}</label>
        <select id="invoice-class" name="class" class="form-select">
            <option value="">{{ __('All classes') }}</option>
            @foreach ($classes as $id => $label)
                <option value="{{ $id }}" @selected(($filters['class'] ?? null) == $id)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="invoice-month" class="sr-only">{{ __('BS month') }}</label>
        <select id="invoice-month" name="month" class="form-select">
            <option value="">{{ __('All BS months') }}</option>
            @foreach (\App\Services\Fees\BsCalendar::MONTHS as $mNum => $mName)
                <option value="{{ $mNum }}" @selected(($filters['month'] ?? null) == $mNum)>{{ $mName }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('admin.fees.invoices.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($invoices->isEmpty())
        <x-admin.empty :title="__('No invoices found')" icon="document-text" :action="array_filter($filters) ? null : route('admin.fees.invoices.create')" :action-label="__('Generate Invoices')">
            {{ __('No fee invoices match your search or filter criteria. Click "Generate Invoices" to create bills for a month.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Invoice No') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Period') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Amount') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Balance Due') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($invoices as $inv)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="font-medium tabular-nums text-ink hover:underline">{{ $inv->invoice_no }}</a>
                    </td>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $inv->student?->fullName() }}</span>
                        <span class="block text-xs text-muted"><span class="tabular-nums">{{ $inv->student?->admission_no }}</span> · {{ $inv->enrollment?->section?->label() ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-ink">{{ $inv->periodLabel() }}</span>
                        @if ($inv->isCharge())<span class="badge badge-info ml-1">{{ __('One-off') }}</span>@endif
                        <span class="block text-xs text-muted">{{ __('Due :date', ['date' => \App\Support\NepaliDate::format($inv->due_on)]) }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ \App\Services\Fees\Money::format($inv->amount) }}</td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums {{ $inv->balance() > 0 ? 'text-ink' : 'text-muted' }}">{{ \App\Services\Fees\Money::format($inv->balance()) }}</td>
                    <td class="px-4 py-3"><span class="badge {{ $inv->status->badgeClasses() }}">{{ $inv->status->label() }}</span></td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.invoices.show', $inv) }}" class="link-action">{{ __('View') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($invoices->hasPages())
            <div class="mt-6">{{ $invoices->links() }}</div>
        @endif
    @endif
@endsection
