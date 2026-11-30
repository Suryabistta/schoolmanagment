@extends('layouts.admin')

@section('title', __('Invoice :number', ['number' => $invoice->invoice_no]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Fees'), 'url' => route('admin.fees.index')],
        ['label' => __('Invoices'), 'url' => route('admin.fees.invoices.index')],
        ['label' => $invoice->invoice_no]
    ]" />
@endsection

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $canRemove = auth()->user()->can('administer-fees') && $invoice->isCharge() && $invoice->paid === 0 && $invoice->allocations->isEmpty();
@endphp

@section('content')
    <x-admin.page-header :title="__('Invoice #:number', ['number' => $invoice->invoice_no])" :description="__('Period: :period', ['period' => $invoice->periodLabel()]).' · '.__('Due on :date', ['date' => \App\Support\NepaliDate::format($invoice->due_on)])">
        @if ($canRemove)
            <x-slot:more>
                <form method="POST" action="{{ route('admin.fees.charges.destroy', $invoice) }}" data-confirm="{{ __('Remove this charge? It was added by mistake and nothing has been paid against it.') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="menu-item text-red-700"><x-heroicon-o-trash class="size-4" aria-hidden="true" /> {{ __('Remove this charge') }}</button>
                </form>
            </x-slot:more>
        @endif
        @if ($invoice->student)
            <a href="{{ route('admin.fees.collect', $invoice->student) }}" class="btn btn-primary"><x-heroicon-o-banknotes class="size-4" aria-hidden="true" /> {{ __('Collect payment') }}</a>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <section class="card" aria-labelledby="h-items">
                <div class="card-header"><h2 id="h-items" class="card-title">{{ __('Fee Breakdown') }}</h2></div>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Item Description') }}</th>
                            <th scope="col" class="hidden px-5 py-3 text-right font-medium whitespace-nowrap sm:table-cell">{{ __('Standard Amount') }}</th>
                            <th scope="col" class="hidden px-5 py-3 text-right font-medium whitespace-nowrap sm:table-cell">{{ __('Discount') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium whitespace-nowrap">{{ __('Net Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-ink">{{ $item->description }}</span>
                                    @if ($item->discount > 0)<span class="block text-xs text-muted sm:hidden">{{ $money($item->amount) }} − {{ $money($item->discount) }}</span>@endif
                                </td>
                                <td class="hidden px-5 py-3 text-right whitespace-nowrap tabular-nums text-muted sm:table-cell">{{ $money($item->amount) }}</td>
                                <td class="hidden px-5 py-3 text-right whitespace-nowrap tabular-nums text-muted sm:table-cell">{{ $item->discount > 0 ? $money($item->discount) : '—' }}</td>
                                <td class="px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">{{ $money($item->amount - $item->discount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="border-t border-line-soft px-5 py-4">
                <dl class="ml-auto max-w-sm space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Subtotal:') }}</dt><dd class="tabular-nums text-ink">{{ $money($invoice->subtotal) }}</dd></div>
                    @if ($invoice->discount > 0)
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Total Discounts Concession:') }}</dt><dd class="tabular-nums text-ink">− {{ $money($invoice->discount) }}</dd></div>
                    @endif
                    @if ($invoice->fine > 0)
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Late Fine Charged:') }}</dt><dd class="tabular-nums text-ink">+ {{ $money($invoice->fine) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 border-t border-line-soft pt-2 font-semibold"><dt class="text-ink">{{ __('Net Payable:') }}</dt><dd class="tabular-nums text-ink">{{ $money($invoice->amount + $invoice->fine) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Total Paid:') }}</dt><dd class="tabular-nums text-ink">{{ $money($invoice->paid) }}</dd></div>
                    <div class="-mx-3 flex justify-between gap-4 rounded-(--radius-control) bg-surface px-3 py-2 font-semibold">
                        <dt class="text-ink">{{ __('Outstanding Balance Due:') }}</dt>
                        <dd class="tabular-nums text-ink">{{ $money($invoice->balance()) }}</dd>
                    </div>
                </dl>
                </div>
            </section>

            <section @class(['card relative', 'table-stack' => $invoice->allocations->isNotEmpty()]) aria-labelledby="h-allocations">
                <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0"><h2 id="h-allocations" class="card-title">{{ __('Payments on this Invoice') }}</h2></div>
                @if ($invoice->allocations->isEmpty())
                    <p class="p-5 text-sm text-muted">{{ __('No payments allocated to this invoice yet.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-medium whitespace-nowrap">{{ __('Receipt No') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium whitespace-nowrap">{{ __('Paid On') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium whitespace-nowrap">{{ __('Method') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium whitespace-nowrap">{{ __('Fee Portion') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium whitespace-nowrap">{{ __('Fine Portion') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium whitespace-nowrap">{{ __('Total Applied') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($invoice->allocations as $alloc)
                                    <tr>
                                        <td class="px-5 py-3">
                                            @if ($alloc->payment)
                                                <a href="{{ route('admin.fees.receipts.show', $alloc->payment) }}" class="link-action whitespace-nowrap tabular-nums">{{ $alloc->payment->receipt_no }}</a>
                                                @if ($alloc->payment->isCancelled())
                                                    <span class="block text-xs text-red-700">{{ __('(cancelled, not applied)') }}</span>
                                                @elseif ($alloc->payment->isPending())
                                                    <span class="block text-xs text-amber-800">{{ __('(awaiting approval, not applied yet)') }}</span>
                                                @elseif ($alloc->payment->approval === 'rejected')
                                                    <span class="block text-xs text-red-700">{{ __('(rejected, not applied)') }}</span>
                                                @endif
                                                @if ($alloc->from_advance)
                                                    <span class="block text-xs text-muted">{{ __('(from advance)') }}</span>
                                                @endif
                                                @include('admin.fees.receipts._flags', ['receipt' => $alloc->payment])
                                            @else
                                                {{ __('Receipt #:id', ['id' => $alloc->fee_payment_id]) }}
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-muted">{{ $alloc->payment?->paid_on ? \App\Support\NepaliDate::format($alloc->payment->paid_on) : '—' }}</td>
                                        <td class="px-5 py-3 text-muted">{{ $alloc->payment?->method?->shortLabel() ?? '—' }}</td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $money($alloc->amount - $alloc->fine) }}</td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums text-muted">{{ $alloc->fine > 0 ? $money($alloc->fine) : '—' }}</td>
                                        <td class="px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">{{ $money($alloc->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="card" aria-labelledby="h-student">
            <div class="card-header"><h2 id="h-student" class="card-title">{{ __('Student Information') }}</h2></div>
            <div class="p-5">
            <p class="font-semibold text-ink">{{ $invoice->student?->fullName() }}</p>
            @if ($invoice->student?->name_np)<p class="text-sm text-muted">{{ $invoice->student->name_np }}</p>@endif
            <dl class="mt-4 divide-y divide-line-soft border-t border-line-soft text-sm">
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Admission No') }}</dt><dd class="tabular-nums text-ink">{{ $invoice->student?->admission_no }}</dd></div>
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Class') }}</dt><dd class="text-right text-ink">{{ $invoice->enrollment?->section?->label() ?? '—' }}</dd></div>
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Roll') }}</dt><dd class="tabular-nums text-ink">{{ $invoice->enrollment?->roll_no ?? '—' }}</dd></div>
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Academic Year') }}</dt><dd class="text-ink">{{ $invoice->academicYear?->name }}</dd></div>
                <div class="flex items-center justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Status') }}</dt><dd><span class="badge {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span></dd></div>
                @if ($invoice->isCharge())
                    <div class="flex items-center justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Kind') }}</dt><dd><span class="badge badge-info">{{ __('One-off charge') }}</span></dd></div>
                @endif
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Issued') }}</dt><dd class="text-right text-ink">{{ \App\Support\NepaliDate::format($invoice->issued_on) }}</dd></div>
                @if ($invoice->creator)
                    <div class="flex justify-between gap-3 py-2.5 last:pb-0"><dt class="text-muted">{{ __('Added by') }}</dt><dd class="text-right text-ink">{{ $invoice->creator->name }}</dd></div>
                @endif
            </dl>
            </div>
        </aside>
    </div>
@endsection
