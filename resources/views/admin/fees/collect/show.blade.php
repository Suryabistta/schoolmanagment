@extends('layouts.admin')

@section('title', 'Collect Fees: ' . $student->fullName())
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Collect: ' . $student->fullName()]]" />
@endsection

@php $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa); @endphp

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
        {{-- Dues, advance and receipts (2 cols) --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-dues">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="h-dues" class="font-semibold text-ink">Outstanding Dues</h2>
                    <span class="text-sm font-bold text-amber-700">Total: {{ $money($total) }}</span>
                </div>

                @if ($pendingDeposits->isNotEmpty())
                    <div class="mb-4 rounded-(--radius-control) border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900" role="alert">
                        <strong>{{ $pendingDeposits->count() }} bank deposit(s) of {{ $money($pendingDeposits->sum('amount')) }} await admin approval</strong>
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
                                            {{ $invoice->periodLabel() }}
                                            @if ($invoice->isCharge())<span class="ml-1 inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-800">One-off</span>@endif
                                            <span class="block text-xs">Due {{ \App\Support\NepaliDate::format($invoice->due_on) }}</span>
                                        </td>
                                        <td class="py-2.5 text-right text-ink">{{ $money($invoice->balance()) }}</td>
                                        <td class="py-2.5 text-right text-muted">
                                            @if ($invoice->pending_fine > 0)
                                                <span class="text-amber-700">{{ $money($invoice->pending_fine) }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-right font-bold text-ink">{{ $money($invoice->due) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line font-bold">
                                <tr>
                                    <td colspan="4" class="py-3 text-right text-ink">Grand Total Due:</td>
                                    <td class="py-3 text-right text-amber-700">{{ $money($total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Advance (credit) held for this student --}}
            <section class="panel p-5 sm:p-6" aria-labelledby="h-advance">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="h-advance" class="font-semibold text-ink">Advance held</h2>
                    <span @class(['text-sm font-bold', 'text-violet-800' => $advance > 0, 'text-muted' => $advance === 0])>{{ $money($advance) }}</span>
                </div>
                <p class="text-xs text-muted">Money paid above the dues is kept here. It pays the student's next invoices automatically when they are generated.</p>

                @if ($advance > 0 && $total > 0)
                    <form method="POST" action="{{ route('admin.fees.collect.apply-advance', $student) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-secondary text-xs">Apply {{ $money(min($advance, $total)) }} of the advance to the dues now</button>
                    </form>
                @endif

                @can('administer-fees')
                    @if ($advance > 0)
                        <details class="mt-4 rounded-(--radius-control) border border-line p-3" @if ($errors->hasAny(['refund_amount', 'refund_method', 'refund_reference', 'refund_note'])) open @endif>
                            <summary class="cursor-pointer text-xs font-medium text-ink">Refund advance to the payer…</summary>
                            <form method="POST" action="{{ route('admin.fees.collect.refund', $student) }}" class="mt-3 grid gap-3 sm:grid-cols-2" x-data="{ method: @js(old('refund_method', 'cash')) }">
                                @csrf
                                <div>
                                    <label for="refund_amount" class="form-label text-xs">Amount (Rs) <span class="text-red-500">*</span></label>
                                    <input type="text" id="refund_amount" name="refund_amount" value="{{ old('refund_amount', \App\Services\Fees\Money::decimal($advance)) }}" class="form-input text-xs" required>
                                    @error('refund_amount') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="refund_method" class="form-label text-xs">Paid back by <span class="text-red-500">*</span></label>
                                    <select id="refund_method" name="refund_method" x-model="method" class="form-input text-xs" required>
                                        @foreach ($refundMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div x-show="method !== 'cash'" x-cloak>
                                    <label for="refund_reference" class="form-label text-xs">Cheque / transfer / wallet no.</label>
                                    <input type="text" id="refund_reference" name="refund_reference" value="{{ old('refund_reference') }}" class="form-input text-xs">
                                    @error('refund_reference') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="refund_note" class="form-label text-xs">Reason <span class="text-red-500">*</span></label>
                                    <input type="text" id="refund_note" name="refund_note" value="{{ old('refund_note') }}" class="form-input text-xs" placeholder="e.g. Student left the school" required>
                                    @error('refund_note') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="btn btn-danger text-xs" onclick="return confirm('Record this refund? It cannot be undone.')">Record refund</button>
                                </div>
                            </form>
                        </details>
                    @endif
                @endcan

                @if ($advanceEntries->isNotEmpty())
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <caption class="sr-only">Advance history</caption>
                            <thead class="border-b border-line font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2">Date</th>
                                    <th scope="col" class="py-2">Movement</th>
                                    <th scope="col" class="py-2">Receipt</th>
                                    <th scope="col" class="py-2 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($advanceEntries as $entry)
                                    <tr>
                                        <td class="py-2 text-muted">{{ \App\Support\NepaliDate::format($entry->entry_on) }}</td>
                                        <td class="py-2 text-ink">
                                            {{ $entry->type->label() }}
                                            @if ($entry->invoice) <span class="text-muted">· {{ $entry->invoice->invoice_no }} ({{ $entry->invoice->periodLabel() }})</span>@endif
                                            @if ($entry->method) <span class="text-muted">· {{ $entry->method->shortLabel() }}@if ($entry->reference) {{ $entry->reference }}@endif</span>@endif
                                            @if ($entry->note) <span class="block text-muted">{{ $entry->note }}</span>@endif
                                        </td>
                                        <td class="py-2 font-mono">
                                            @if ($entry->payment)<a href="{{ route('admin.fees.receipts.show', $entry->payment) }}" class="text-link hover:underline">{{ $entry->payment->receipt_no }}</a>@endif
                                        </td>
                                        <td @class(['py-2 text-right font-medium', 'text-violet-800' => $entry->amount > 0, 'text-ink' => $entry->amount < 0])>
                                            {{ $entry->amount > 0 ? '+' : '−' }}{{ $money(abs($entry->amount)) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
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
                                        <td class="py-2 text-muted">{{ \App\Support\NepaliDate::format($receipt->paid_on) }}</td>
                                        <td class="py-2 text-xs font-medium text-muted">
                                            {{ $receipt->method->shortLabel() }}
                                            @include('admin.fees.receipts._flags', ['receipt' => $receipt])
                                        </td>
                                        <td class="py-2 text-right font-medium text-ink">{{ $money($receipt->amount) }}</td>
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

        {{-- Payment and charge forms (1 col) --}}
        <div class="space-y-6">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-collect"
                     x-data="{
                         amount: @js(old('amount', \App\Services\Fees\Money::decimal($total))),
                         tendered: @js(old('tendered', \App\Services\Fees\Money::decimal($total))),
                         method: @js(old('method', 'cash')),
                         dues: {{ $total }},
                         paisa(value) {
                             const match = String(value).replace(/[, ]/g, '').match(/^(\d+)(?:\.(\d{1,2}))?$/);
                             return match ? parseInt(match[1], 10) * 100 + parseInt((match[2] || '0').padEnd(2, '0'), 10) : 0;
                         },
                         rupees(paisa) { return (paisa / 100).toFixed(2); },
                         get extra() { return Math.max(0, this.paisa(this.amount) - this.dues); },
                         get change() { return this.rupees(Math.max(0, this.paisa(this.tendered) - this.paisa(this.amount))); }
                     }">
                <h2 id="h-collect" class="mb-4 font-semibold text-ink">Take Payment</h2>

                @if ($total <= 0)
                    <p class="mb-4 rounded-(--radius-control) bg-surface p-3 text-xs text-muted">No dues now. Anything taken is kept as advance for the next invoices.</p>
                @endif

                <form method="POST" action="{{ route('admin.fees.collect.store', $student) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="amount" class="form-label">Amount to collect (Rs) <span class="text-red-500">*</span></label>
                        <input type="text" id="amount" name="amount" x-model="amount" inputmode="decimal" class="form-input font-bold text-lg" required>
                        @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="extra > 0" x-cloak class="rounded-(--radius-control) border border-violet-200 bg-violet-50 p-3" role="status">
                        <p class="text-xs text-violet-900">
                            <strong>रु <span x-text="rupees(extra)"></span> will be kept as advance</strong>: it is more than the dues and pays the next invoices.
                        </p>
                        <label class="mt-2 flex items-center gap-2 text-xs font-medium text-violet-900 cursor-pointer">
                            <input type="checkbox" name="keep_advance" value="1" @checked(old('keep_advance')) class="rounded border-violet-300 text-brand">
                            <span>Keep the extra as advance</span>
                        </label>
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
                        <input type="text" id="tendered" name="tendered" x-model="tendered" inputmode="decimal" class="form-input">
                        <p class="mt-1 text-xs text-muted">Change to return: <span class="font-bold text-ink" x-text="'रु ' + change"></span></p>
                        @error('tendered') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="method !== 'cash'" x-cloak>
                        <label for="reference" class="form-label">
                            <span x-text="method === 'qr' ? 'QR / wallet transaction ID' : 'Reference / Voucher / Cheque No.'">Reference / Voucher / Cheque No.</span>
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}" class="form-input" :placeholder="method === 'qr' ? 'Transaction ID shown on the payer\'s phone' : 'e.g. Bank slip or cheque number'">
                        <p x-show="method === 'qr'" class="mt-1 text-xs text-muted">Check the payment arrived in the school's merchant app before saving. It is recorded at once and is not counted as cash.</p>
                        @error('reference') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-admin.date-field name="paid_on" label="Payment Date" :value="today()->format('Y-m-d')" />
                    </div>

                    @can('administer-fees')
                        @if ($fines > 0)
                            <div class="rounded-(--radius-control) border border-amber-200 bg-amber-50 p-3">
                                <label class="flex items-center gap-2 text-xs font-medium text-amber-900 cursor-pointer">
                                    <input type="checkbox" name="waive_fine" value="1" class="rounded border-amber-300 text-brand">
                                    <span>Waive late fine ({{ $money($fines) }})</span>
                                </label>
                            </div>
                        @endif
                    @endcan

                    <button type="submit" class="btn btn-primary w-full py-2.5 text-base">
                        <x-heroicon-o-printer class="size-5" aria-hidden="true" />
                        <span>Save & Print Receipt</span>
                    </button>
                </form>
            </section>

            {{-- One-off charge for this student --}}
            <section class="panel p-5 sm:p-6" aria-labelledby="h-charge">
                <h2 id="h-charge" class="mb-1 font-semibold text-ink">Add a one-off charge</h2>
                <p class="mb-4 text-xs text-muted">Exam form fee, uniform, tour, fine… It is added to this student's dues.</p>
                @if (! $student->currentEnrollment)
                    <p class="text-xs text-muted">The student is not placed in a class this academic year.</p>
                @elseif ($heads === [])
                    <p class="text-xs text-muted">Create a fee head first (<a href="{{ route('admin.fees.heads.create') }}" class="text-link hover:underline">Fee heads</a>).</p>
                @else
                    <form method="POST" action="{{ route('admin.fees.charges.store') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="target" value="student">
                        <input type="hidden" name="admission_no" value="{{ $student->admission_no }}">
                        <x-admin.select name="fee_head_id" label="Fee head" :options="$heads" required />
                        <x-admin.field name="charge_amount" label="Amount (Rs)" inputmode="decimal" required />
                        <div class="grid grid-cols-2 gap-2">
                            <x-admin.select name="bs_month" label="BS month" :options="$months" :value="$bsMonth" required />
                            <x-admin.field name="bs_year" type="number" label="BS year" :value="$bsYear" min="2070" max="2100" required />
                        </div>
                        <x-admin.field name="note" label="Note" maxlength="100" placeholder="e.g. First terminal exam" />
                        <button type="submit" class="btn btn-secondary w-full">Add charge</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
