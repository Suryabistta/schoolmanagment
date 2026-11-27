@extends('layouts.admin')

@section('title', 'Collect Fees: ' . $student->fullName())
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Collect: ' . $student->fullName()]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ $student->fullName() }}</h1>
            <p class="text-sm text-muted">
                Admission: <span class="font-mono font-medium text-ink">{{ $student->admission_no }}</span>
                · {{ $student->currentEnrollment?->section?->label() ?? 'No class' }}
                @if ($student->currentEnrollment?->roll_no) · Roll {{ $student->currentEnrollment->roll_no }} @endif
            </p>
        </div>
        <a href="{{ route('admin.fees.index') }}" class="btn btn-secondary">← Back to search</a>
    </div>

    @include('admin.fees._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Dues Summary & Invoices Table (2 Cols) --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-dues">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="h-dues" class="font-semibold text-ink">Outstanding Dues</h2>
                    <span class="text-sm font-bold text-amber-700">Total: Rs {{ \App\Services\Fees\Money::format($total) }}</span>
                </div>

                @if ($pendingDeposits->isNotEmpty())
                    <div class="mb-4 rounded-(--radius-control) border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900" role="alert">
                        <strong>{{ $pendingDeposits->count() }} bank deposit(s) of {{ \App\Services\Fees\Money::format($pendingDeposits->sum('amount')) }} await admin approval</strong>
                        and are not in the dues above yet. Check with the payer before taking the same money again:
                        @foreach ($pendingDeposits as $deposit)
                            <a href="{{ route('admin.fees.receipts.show', $deposit) }}" class="text-link hover:underline font-mono">{{ $deposit->receipt_no }}</a>@if (! $loop->last), @endif
                        @endforeach
                    </div>
                @endif

                @if ($dues->isEmpty())
                    <div class="rounded-(--radius-control) bg-emerald-50 p-4 text-sm text-emerald-800">
                        All invoices are fully paid! No fees are currently outstanding for this student.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2.5">Invoice</th>
                                    <th scope="col" class="py-2.5">Period / Due Date</th>
                                    <th scope="col" class="py-2.5 text-right">Fee Due</th>
                                    <th scope="col" class="py-2.5 text-right">Late Fine</th>
                                    <th scope="col" class="py-2.5 text-right">Total Due</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($dues as $invoice)
                                    <tr>
                                        <td class="py-2.5 font-mono font-medium text-ink">
                                            <a href="{{ route('admin.fees.invoices.show', $invoice) }}" class="text-link hover:underline" target="_blank">{{ $invoice->invoice_no }}</a>
                                        </td>
                                        <td class="py-2.5 text-muted">
                                            {{ \App\Services\Fees\BsCalendar::monthName($invoice->bs_month) }} {{ $invoice->bs_year }}
                                            <span class="block text-xs">Due {{ $invoice->due_on->format('Y-m-d') }}</span>
                                        </td>
                                        <td class="py-2.5 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($invoice->balance()) }}</td>
                                        <td class="py-2.5 text-right text-muted">
                                            @if ($invoice->pending_fine > 0)
                                                <span class="text-amber-700">Rs {{ \App\Services\Fees\Money::format($invoice->pending_fine) }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-ink">Rs {{ \App\Services\Fees\Money::format($invoice->due) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line font-bold">
                                <tr>
                                    <td colspan="4" class="py-3 text-right text-ink">Grand Total Due:</td>
                                    <td class="py-3 text-right text-amber-700">Rs {{ \App\Services\Fees\Money::format($total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Recent Receipts --}}
            <section class="panel p-5 sm:p-6" aria-labelledby="h-receipts">
                <h2 id="h-receipts" class="mb-4 font-semibold text-ink">Past Receipts for {{ $student->first_name }}</h2>
                @if ($receipts->isEmpty())
                    <p class="text-sm text-muted">No receipts recorded yet for this student.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2">Receipt No</th>
                                    <th scope="col" class="py-2">Date</th>
                                    <th scope="col" class="py-2">Method</th>
                                    <th scope="col" class="py-2 text-right">Amount</th>
                                    <th scope="col" class="py-2 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($receipts as $receipt)
                                    <tr>
                                        <td class="py-2 font-mono font-medium text-ink">{{ $receipt->receipt_no }}</td>
                                        <td class="py-2 text-muted">{{ $receipt->paid_on->format('Y-m-d') }}</td>
                                        <td class="py-2 uppercase text-xs font-medium text-muted">
                                            {{ $receipt->method }}
                                            @include('admin.fees.receipts._flags', ['receipt' => $receipt])
                                        </td>
                                        <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($receipt->amount) }}</td>
                                        <td class="py-2 text-right">
                                            <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="text-link hover:underline text-xs" target="_blank">View / Print</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Payment Collection Form (1 Col) --}}
        <div>
            <section class="panel p-5 sm:p-6 sticky top-20" aria-labelledby="h-collect"
                     x-data="{
                         amount: '{{ \App\Services\Fees\Money::decimal($total) }}',
                         tendered: '{{ \App\Services\Fees\Money::decimal($total) }}',
                         method: 'cash',
                         get change() {
                             const a = parseFloat(this.amount) || 0;
                             const t = parseFloat(this.tendered) || 0;
                             return t >= a ? (t - a).toFixed(2) : '0.00';
                         }
                     }">
                <h2 id="h-collect" class="mb-4 font-semibold text-ink">Take Payment</h2>

                @if ($total <= 0)
                    <p class="text-sm text-muted">No outstanding dues to collect.</p>
                @else
                    <form method="POST" action="{{ route('admin.fees.collect.store', $student) }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="amount" class="form-label">Amount to collect (Rs) <span class="text-red-500">*</span></label>
                            <input type="text" id="amount" name="amount" x-model="amount" class="form-input font-bold text-lg" required>
                            @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="method" class="form-label">Payment Method <span class="text-red-500">*</span></label>
                            <select id="method" name="method" x-model="method" class="form-input" required>
                                @foreach ($methods as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('method') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div x-show="method === 'cash'">
                            <label for="tendered" class="form-label">Cash Tendered by Payer (Rs)</label>
                            <input type="text" id="tendered" name="tendered" x-model="tendered" class="form-input">
                            <p class="mt-1 text-xs text-muted">Change to return: <span class="font-bold text-ink" x-text="'Rs ' + change"></span></p>
                            @error('tendered') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div x-show="method !== 'cash'" x-cloak>
                            <label for="reference" class="form-label">Reference / Voucher / Cheque No. <span class="text-red-500">*</span></label>
                            <input type="text" id="reference" name="reference" value="{{ old('reference') }}" class="form-input" placeholder="e.g. Bank slip or cheque number">
                            @error('reference') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-admin.date-field name="paid_on" label="Payment Date" :value="today()->format('Y-m-d')" max="{{ today()->format('Y-m-d') }}" />
                        </div>

                        @can('administer-fees')
                            @if ($fines > 0)
                                <div class="rounded-(--radius-control) border border-amber-200 bg-amber-50 p-3">
                                    <label class="flex items-center gap-2 text-xs font-medium text-amber-900 cursor-pointer">
                                        <input type="checkbox" name="waive_fine" value="1" class="rounded border-amber-300 text-brand">
                                        <span>Waive late fine (Rs {{ \App\Services\Fees\Money::format($fines) }})</span>
                                    </label>
                                </div>
                            @endif
                        @endcan

                        <button type="submit" class="btn btn-primary w-full py-2.5 text-base">
                            <x-heroicon-o-printer class="size-5" aria-hidden="true" />
                            <span>Save & Print Receipt</span>
                        </button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
