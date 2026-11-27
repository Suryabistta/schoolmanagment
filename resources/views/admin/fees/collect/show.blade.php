@extends('layouts.admin')

@section('title', __('Collect Fees: :name', ['name' => $student->fullName()]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Collect: :name', ['name' => $student->fullName()])]]" />
@endsection

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $enrollment = $student->currentEnrollment;
    $studentLine = collect([
        __('Admission:').' '.$student->admission_no,
        $enrollment?->section?->label() ?? __('No class'),
        $enrollment?->roll_no ? __('Roll :number', ['number' => $enrollment->roll_no]) : null,
    ])->filter()->implode(' · ');
@endphp

@section('content')
    <x-admin.page-header :title="$student->fullName()" :description="$studentLine" />

    {{-- Two columns from 1280 px (dues and history | payment and charge). Narrower, one column in the order a
         cashier works: dues, take payment, advance, past receipts, one-off charge. --}}
    <div class="flex flex-col gap-6 xl:grid xl:grid-cols-[minmax(0,1fr)_24rem] xl:items-start">
        <div class="contents xl:block xl:min-w-0 xl:space-y-6">
            <section @class(['card relative order-1', 'table-stack' => $dues->isNotEmpty()]) aria-labelledby="h-dues">
                <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0">
                    <h2 id="h-dues" class="card-title">{{ __('Outstanding Dues') }}</h2>
                    <span class="text-sm font-semibold whitespace-nowrap tabular-nums text-ink">{{ __('Total: :amount', ['amount' => $money($total)]) }}</span>
                </div>

                @if ($pendingDeposits->isNotEmpty())
                    <div class="mx-5 mt-4 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 max-sm:mx-0" role="alert">
                        {!! __('<strong>:count receipt(s) of :amount await admin approval</strong> (bank deposits, cheques or QR payments) and are not in the dues above yet. Check with the payer before taking the same money again:', ['count' => e($pendingDeposits->count()), 'amount' => e($money($pendingDeposits->sum('amount')))]) !!}
                        @foreach ($pendingDeposits as $deposit)
                            <a href="{{ route('admin.fees.receipts.show', $deposit) }}" class="font-medium text-link hover:underline">{{ $deposit->receipt_no }}</a>@if (! $loop->last), @endif
                        @endforeach
                    </div>
                @endif

                @if ($dues->isEmpty())
                    <p class="m-5 flex items-start gap-2 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        {{ __('All invoices are fully paid! No fees are currently outstanding for this student.') }}
                    </p>
                @else
                    <div @class(['overflow-x-auto', 'mt-4 border-t border-line-soft max-sm:border-0' => $pendingDeposits->isNotEmpty()])>
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-medium">{{ __('Invoice') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium">{{ __('Period / Due Date') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Fee Due') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium whitespace-nowrap">{{ __('Late Fine') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Total Due') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($dues as $invoice)
                                    <tr>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <a href="{{ route('admin.fees.invoices.show', $invoice) }}" class="link-action tabular-nums" target="_blank">{{ $invoice->invoice_no }}</a>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="text-ink">{{ $invoice->periodLabel() }}</span>
                                            @if ($invoice->isCharge())<span class="badge badge-info ml-1">{{ __('One-off') }}</span>@endif
                                            <span class="block text-xs text-muted">{{ __('Due :date', ['date' => \App\Support\NepaliDate::format($invoice->due_on)]) }}</span>
                                        </td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $money($invoice->balance()) }}</td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums text-muted">{{ $invoice->pending_fine > 0 ? $money($invoice->pending_fine) : '—' }}</td>
                                        <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($invoice->due) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Advance (credit) held for this student --}}
            <section class="card order-3" aria-labelledby="h-advance">
                <div class="card-header">
                    <h2 id="h-advance" class="card-title">{{ __('Advance held') }}</h2>
                    <span @class(['text-sm font-semibold whitespace-nowrap tabular-nums', 'text-ink' => $advance > 0, 'text-muted' => $advance === 0])>{{ $money($advance) }}</span>
                </div>
                <div class="p-5">
                <p class="text-sm text-muted">{{ __('Money paid above the dues is kept here. It pays the student\'s next invoices automatically when they are generated.') }}</p>

                @if ($advance > 0 && $total > 0)
                    <form method="POST" action="{{ route('admin.fees.collect.apply-advance', $student) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn btn-secondary">{{ __('Apply :amount of the advance to the dues now', ['amount' => $money(min($advance, $total))]) }}</button>
                    </form>
                @endif

                @can('administer-fees')
                    @if ($advance > 0)
                        <details class="group mt-5 border-t border-line-soft pt-4" @if ($errors->hasAny(['refund_amount', 'refund_method', 'refund_reference', 'refund_note'])) open @endif>
                            <summary class="flex cursor-pointer items-center gap-1.5 text-sm font-medium text-ink">
                                <x-heroicon-m-chevron-right class="size-4 text-muted transition-transform duration-150 group-open:rotate-90" aria-hidden="true" />
                                {{ __('Refund advance to the payer…') }}
                            </summary>
                            <form method="POST" action="{{ route('admin.fees.collect.refund', $student) }}" class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2" x-data="{ method: @js(old('refund_method', 'cash')) }">
                                @csrf
                                <div>
                                    <label for="refund_amount" class="form-label required">{{ __('Amount (Rs)') }}</label>
                                    <input type="text" id="refund_amount" name="refund_amount" value="{{ old('refund_amount', \App\Services\Fees\Money::decimal($advance)) }}" class="form-input tabular-nums" inputmode="decimal" required>
                                    @error('refund_amount') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="refund_method" class="form-label required">{{ __('Paid back by') }}</label>
                                    <select id="refund_method" name="refund_method" x-model="method" class="form-input" required>
                                        @foreach ($refundMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2" x-show="method !== 'cash'" x-cloak x-transition:enter.opacity.duration.150ms>
                                    <label for="refund_reference" class="form-label">{{ __('Cheque / transfer / wallet no.') }}</label>
                                    <input type="text" id="refund_reference" name="refund_reference" value="{{ old('refund_reference') }}" class="form-input">
                                    @error('refund_reference') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="refund_note" class="form-label required">{{ __('Reason') }}</label>
                                    <input type="text" id="refund_note" name="refund_note" value="{{ old('refund_note') }}" class="form-input" placeholder="{{ __('e.g. Student left the school') }}" required>
                                    @error('refund_note') <p class="form-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="btn btn-danger" data-confirm="{{ __('Record this refund? It cannot be undone.') }}">{{ __('Record refund') }}</button>
                                </div>
                            </form>
                        </details>
                    @endif
                @endcan

                @if ($advanceEntries->isNotEmpty())
                    <div class="mt-5 overflow-x-auto border-t border-line-soft">
                        <table class="w-full min-w-[30rem] text-left text-sm">
                            <caption class="sr-only">{{ __('Advance history') }}</caption>
                            <thead class="border-b border-line-soft text-xs text-muted">
                                <tr>
                                    <th scope="col" class="py-3 pr-3 font-medium">{{ __('Date') }}</th>
                                    <th scope="col" class="px-3 py-3 font-medium">{{ __('Movement') }}</th>
                                    <th scope="col" class="px-3 py-3 font-medium">{{ __('Receipt') }}</th>
                                    <th scope="col" class="py-3 pl-3 text-right font-medium">{{ __('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($advanceEntries as $entry)
                                    <tr>
                                        <td class="py-3 pr-3 text-muted">{{ \App\Support\NepaliDate::format($entry->entry_on) }}</td>
                                        <td class="px-3 py-3 text-ink">
                                            {{ $entry->type->label() }}
                                            @if ($entry->invoice) <span class="text-muted">· {{ $entry->invoice->invoice_no }} ({{ $entry->invoice->periodLabel() }})</span>@endif
                                            @if ($entry->method) <span class="text-muted">· {{ $entry->method->shortLabel() }}@if ($entry->reference) {{ $entry->reference }}@endif</span>@endif
                                            @if ($entry->note) <span class="block text-xs text-muted">{{ $entry->note }}</span>@endif
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            @if ($entry->payment)<a href="{{ route('admin.fees.receipts.show', $entry->payment) }}" class="link-action tabular-nums">{{ $entry->payment->receipt_no }}</a>@endif
                                        </td>
                                        <td class="py-3 pl-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">
                                            {{ $entry->amount > 0 ? '+' : '−' }}{{ $money(abs($entry->amount)) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                </div>
            </section>

            {{-- Past receipts --}}
            <section @class(['card relative order-4', 'table-stack' => $receipts->isNotEmpty()]) aria-labelledby="h-receipts">
                <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0">
                    <h2 id="h-receipts" class="card-title">{{ __('Past Receipts for :name', ['name' => $student->first_name]) }}</h2>
                </div>
                @if ($receipts->isEmpty())
                    <p class="p-5 text-sm text-muted">{{ __('No receipts recorded yet for this student.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-medium">{{ __('Receipt No') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium">{{ __('Date') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium">{{ __('Method') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Amount') }}</th>
                                    <th scope="col" class="px-5 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($receipts as $receipt)
                                    <tr>
                                        <td class="px-5 py-3 font-medium whitespace-nowrap tabular-nums text-ink">{{ $receipt->receipt_no }}</td>
                                        <td class="px-5 py-3 text-muted">{{ \App\Support\NepaliDate::format($receipt->paid_on) }}</td>
                                        <td class="px-5 py-3">
                                            <span class="inline-flex flex-wrap items-center gap-1.5">
                                                <span class="text-ink">{{ $receipt->method->shortLabel() }}</span>
                                                @include('admin.fees.receipts._flags', ['receipt' => $receipt])
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">{{ $money($receipt->amount) }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="link-action whitespace-nowrap" target="_blank">{{ __('View / Print') }}</a></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="contents xl:block xl:space-y-6">
            <section class="card order-2" aria-labelledby="h-collect"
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
                <div class="card-header"><h2 id="h-collect" class="card-title">{{ __('Take Payment') }}</h2></div>

                @if ($total <= 0)
                    <p class="mx-5 mt-5 rounded-(--radius-control) bg-surface px-4 py-3 text-sm text-muted">{{ __('No dues now. Anything taken is kept as advance for the next invoices.') }}</p>
                @endif

                <form method="POST" action="{{ route('admin.fees.collect.store', $student) }}" class="space-y-4 p-5">
                    @csrf

                    <div>
                        <label for="amount" class="form-label required">{{ __('Amount to collect (Rs)') }}</label>
                        <input type="text" id="amount" name="amount" x-model="amount" inputmode="decimal" class="form-input text-base font-semibold tabular-nums" required>
                        @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="extra > 0" x-cloak x-transition:enter.opacity.duration.150ms class="rounded-(--radius-control) border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900" role="status">
                        <p>
                            {!! __('<strong>रु :amount will be kept as advance</strong>: it is more than the dues and pays the next invoices.', ['amount' => '<span x-text="rupees(extra)"></span>']) !!}
                        </p>
                        <label class="mt-2 flex cursor-pointer items-center gap-2 font-medium">
                            <input type="checkbox" name="keep_advance" value="1" @checked(old('keep_advance')) class="size-4 accent-brand">
                            <span>{{ __('Keep the extra as advance') }}</span>
                        </label>
                    </div>

                    <div>
                        <label for="method" class="form-label required">{{ __('Payment Method') }}</label>
                        <select id="method" name="method" x-model="method" class="form-input" required>
                            @foreach ($methods as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('method') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="method === 'cash'" x-transition:enter.opacity.duration.150ms>
                        <label for="tendered" class="form-label">{{ __('Cash Tendered by Payer (Rs)') }}</label>
                        <input type="text" id="tendered" name="tendered" x-model="tendered" inputmode="decimal" class="form-input tabular-nums">
                        <p class="form-help">{{ __('Change to return:') }} <span class="font-semibold tabular-nums text-ink" x-text="'रु ' + change"></span></p>
                        @error('tendered') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="method !== 'cash'" x-cloak x-transition:enter.opacity.duration.150ms>
                        <label for="reference" class="form-label required">
                            <span x-text="method === 'qr' ? @js(__('QR / wallet transaction ID')) : @js(__('Reference / Voucher / Cheque No.'))">{{ __('Reference / Voucher / Cheque No.') }}</span>
                        </label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}" class="form-input" :placeholder="method === 'qr' ? @js(__('Transaction ID shown on the payer\'s phone')) : @js(__('e.g. Bank slip or cheque number'))">
                        <p x-show="method === 'qr'" class="form-help">{{ __('Check the payment arrived in the school\'s merchant app before saving. It is recorded at once and is not counted as cash.') }}</p>
                        @error('reference') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <x-admin.date-field name="paid_on" :label="__('Payment Date')" :value="today()->format('Y-m-d')" />

                    @can('administer-fees')
                        @if ($fines > 0)
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-ink">
                                <input type="checkbox" name="waive_fine" value="1" class="mt-0.5 size-4 accent-brand">
                                <span>{{ __('Waive late fine (:amount)', ['amount' => $money($fines)]) }}</span>
                            </label>
                        @endif
                    @endcan

                    <button type="submit" class="btn btn-primary w-full">
                        <x-heroicon-o-printer class="size-4" aria-hidden="true" /> {{ __('Save & Print Receipt') }}
                    </button>
                </form>
            </section>

            {{-- One-off charge for this student --}}
            <section class="card order-5" aria-labelledby="h-charge">
                <div class="card-header">
                    <div class="min-w-0">
                        <h2 id="h-charge" class="card-title">{{ __('Add a one-off charge') }}</h2>
                        <p class="card-subtitle">{{ __('Exam form fee, uniform, tour, fine… It is added to this student\'s dues.') }}</p>
                    </div>
                </div>
                @if (! $student->currentEnrollment)
                    <p class="p-5 text-sm text-muted">{{ __('The student is not placed in a class this academic year.') }}</p>
                @elseif ($heads === [])
                    <p class="p-5 text-sm text-muted">{!! __('Create a fee head first (:link).', ['link' => '<a href="'.e(route('admin.fees.heads.create')).'" class="text-link hover:underline">'.e(__('Fee heads')).'</a>']) !!}</p>
                @else
                    <form method="POST" action="{{ route('admin.fees.charges.store') }}" class="space-y-4 p-5">
                        @csrf
                        <input type="hidden" name="target" value="student">
                        <input type="hidden" name="admission_no" value="{{ $student->admission_no }}">
                        <x-admin.select name="fee_head_id" :label="__('Fee head')" :options="$heads" required />
                        <x-admin.field name="charge_amount" :label="__('Amount (Rs)')" inputmode="decimal" required />
                        <div class="grid grid-cols-2 gap-4">
                            <x-admin.select name="bs_month" :label="__('BS month')" :options="$months" :value="$bsMonth" required />
                            <x-admin.field name="bs_year" type="number" :label="__('BS year')" :value="$bsYear" min="2070" max="2100" required />
                        </div>
                        <x-admin.field name="note" :label="__('Note')" maxlength="100" :placeholder="__('e.g. First terminal exam')" />
                        <button type="submit" class="btn btn-secondary w-full"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add charge') }}</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
