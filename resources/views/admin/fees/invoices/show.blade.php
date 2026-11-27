@extends('layouts.admin')

@section('title', 'Invoice ' . $invoice->invoice_no)
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Fees', 'url' => route('admin.fees.index')],
        ['label' => 'Invoices', 'url' => route('admin.fees.invoices.index')],
        ['label' => $invoice->invoice_no]
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Invoice #{{ $invoice->invoice_no }}</h1>
            <p class="text-sm text-muted">
                Period: {{ \App\Services\Fees\BsCalendar::monthName($invoice->bs_month) }} {{ $invoice->bs_year }}
                · Issued on {{ $invoice->issued_on->format('Y-m-d') }}
                · Due on {{ $invoice->due_on->format('Y-m-d') }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.fees.collect', $invoice->student) }}" class="btn btn-primary">
                <x-heroicon-o-banknotes class="size-4" aria-hidden="true" />
                <span>Collect payment</span>
            </a>
            <a href="{{ route('admin.fees.invoices.index') }}" class="btn btn-secondary">All invoices</a>
        </div>
    </div>

    @include('admin.fees._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Invoice Line Items Breakdown (2 Cols) --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-items">
                <h2 id="h-items" class="font-semibold text-ink mb-4">Fee Breakdown</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                            <tr>
                                <th scope="col" class="py-2.5">Item Description</th>
                                <th scope="col" class="py-2.5 text-right">Standard Amount</th>
                                <th scope="col" class="py-2.5 text-right">Discount</th>
                                <th scope="col" class="py-2.5 text-right">Net Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td class="py-2.5 font-medium text-ink">{{ $item->description }}</td>
                                    <td class="py-2.5 text-right text-muted">Rs {{ \App\Services\Fees\Money::format($item->amount) }}</td>
                                    <td class="py-2.5 text-right text-muted">
                                        {{ $item->discount > 0 ? 'Rs ' . \App\Services\Fees\Money::format($item->discount) : '—' }}
                                    </td>
                                    <td class="py-2.5 text-right font-medium text-ink">
                                        Rs {{ \App\Services\Fees\Money::format($item->amount - $item->discount) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line text-sm">
                            <tr>
                                <td colspan="3" class="py-2 text-right text-muted">Subtotal:</td>
                                <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($invoice->subtotal) }}</td>
                            </tr>
                            @if ($invoice->discount > 0)
                                <tr>
                                    <td colspan="3" class="py-1 text-right text-muted">Total Discounts Concession:</td>
                                    <td class="py-1 text-right font-medium text-emerald-700">- Rs {{ \App\Services\Fees\Money::format($invoice->discount) }}</td>
                                </tr>
                            @endif
                            @if ($invoice->fine > 0)
                                <tr>
                                    <td colspan="3" class="py-1 text-right text-muted">Late Fine Charged:</td>
                                    <td class="py-1 text-right font-medium text-amber-700">+ Rs {{ \App\Services\Fees\Money::format($invoice->fine) }}</td>
                                </tr>
                            @endif
                            <tr class="font-bold border-t border-line">
                                <td colspan="3" class="py-2.5 text-right text-ink">Net Payable:</td>
                                <td class="py-2.5 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($invoice->amount + $invoice->fine) }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="py-1 text-right text-muted">Total Paid:</td>
                                <td class="py-1 text-right font-bold text-emerald-700">Rs {{ \App\Services\Fees\Money::format($invoice->paid) }}</td>
                            </tr>
                            <tr class="text-base font-bold bg-surface">
                                <td colspan="3" class="py-2.5 text-right text-ink">Outstanding Balance Due:</td>
                                <td class="py-2.5 text-right {{ $invoice->balance() > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    Rs {{ \App\Services\Fees\Money::format($invoice->balance() + $invoice->fine) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Allocations / Payment Receipts on this invoice --}}
            <section class="panel p-5 sm:p-6" aria-labelledby="h-allocations">
                <h2 id="h-allocations" class="font-semibold text-ink mb-4">Payments on this Invoice</h2>
                @if ($invoice->allocations->isEmpty())
                    <p class="text-sm text-muted">No payments allocated to this invoice yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2">Receipt No</th>
                                    <th scope="col" class="py-2">Paid On</th>
                                    <th scope="col" class="py-2">Method</th>
                                    <th scope="col" class="py-2 text-right">Fee Portion</th>
                                    <th scope="col" class="py-2 text-right">Fine Portion</th>
                                    <th scope="col" class="py-2 text-right">Total Applied</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($invoice->allocations as $alloc)
                                    <tr>
                                        <td class="py-2 font-mono font-medium text-ink">
                                            @if ($alloc->payment)
                                                <a href="{{ route('admin.fees.receipts.show', $alloc->payment) }}" class="text-link hover:underline">{{ $alloc->payment->receipt_no }}</a>
                                                @if ($alloc->payment->isCancelled())
                                                    <span class="font-sans text-xs text-rose-700">(cancelled, not applied)</span>
                                                @elseif ($alloc->payment->isPending())
                                                    <span class="font-sans text-xs text-amber-800">(awaiting approval, not applied yet)</span>
                                                @elseif ($alloc->payment->approval === 'rejected')
                                                    <span class="font-sans text-xs text-rose-700">(rejected, not applied)</span>
                                                @endif
                                                @include('admin.fees.receipts._flags', ['receipt' => $alloc->payment])
                                            @else
                                                Receipt #{{ $alloc->fee_payment_id }}
                                            @endif
                                        </td>
                                        <td class="py-2 text-muted">{{ $alloc->payment?->paid_on?->format('Y-m-d') ?? '—' }}</td>
                                        <td class="py-2 uppercase text-xs text-muted">{{ $alloc->payment?->method ?? '—' }}</td>
                                        <td class="py-2 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($alloc->amount - $alloc->fine) }}</td>
                                        <td class="py-2 text-right text-muted">{{ $alloc->fine > 0 ? 'Rs ' . \App\Services\Fees\Money::format($alloc->fine) : '—' }}</td>
                                        <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($alloc->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Student & Invoice Card (1 Col) --}}
        <div>
            <section class="panel p-5 sm:p-6 space-y-4" aria-labelledby="h-student">
                <h2 id="h-student" class="font-semibold text-ink">Student Information</h2>
                <div>
                    <span class="block text-base font-bold text-ink">{{ $invoice->student?->fullName() }}</span>
                    @if ($invoice->student?->name_np)<span class="block text-xs text-muted">{{ $invoice->student->name_np }}</span>@endif
                    <span class="mt-1 block font-mono text-xs text-muted">Admission No: {{ $invoice->student?->admission_no }}</span>
                </div>
                <div class="border-t border-line pt-3 text-xs space-y-2">
                    <p><span class="text-muted">Class & Section:</span> <strong class="text-ink">{{ $invoice->enrollment?->section?->label() ?? '—' }}</strong></p>
                    <p><span class="text-muted">Roll No:</span> <strong class="text-ink">{{ $invoice->enrollment?->roll_no ?? '—' }}</strong></p>
                    <p><span class="text-muted">Academic Year:</span> <strong class="text-ink">{{ $invoice->academicYear?->name }}</strong></p>
                    <p><span class="text-muted">Payment Status:</span>
                        @if ($invoice->status === 'paid')
                            <span class="font-bold text-emerald-700">PAID</span>
                        @elseif ($invoice->status === 'partial')
                            <span class="font-bold text-amber-700">PARTIAL</span>
                        @else
                            <span class="font-bold text-rose-700">UNPAID</span>
                        @endif
                    </p>
                </div>
                <div class="pt-3 border-t border-line">
                    <a href="{{ route('admin.fees.collect', $invoice->student) }}" class="btn btn-primary w-full text-center">
                        Collect payment for this student
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
