@extends('layouts.site')

@section('title', 'Outstanding Dues: ' . $student->fullName())

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    // Ticked by default: every overdue month, and at least the oldest (payments always clear the oldest dues first).
    $preselected = max(1, $dues->filter(fn ($inv) => $inv->due_on->lt(today()))->count());
    $oldMonths = collect(old('invoices', []))->map(fn ($id) => (int) $id);
    $selected = $oldMonths->isNotEmpty() ? $dues->takeWhile(fn ($inv) => $oldMonths->contains($inv->id))->count() : $preselected;
    $canPay = ! empty($gateways);
@endphp

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-3xl">
            {{-- Student Header Card --}}
            <div class="rounded-(--radius-card) border border-line bg-white p-6 shadow-(--shadow-card) mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="block text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Student Profile') }}</span>
                    <h1 class="text-2xl font-bold text-ink mt-0.5">{{ $student->fullName() }}</h1>
                    <p class="text-xs text-muted mt-1">
                        {{ __('Admission No:') }} <strong class="font-mono text-ink">{{ $student->admission_no }}</strong>
                        · {{ __('Class:') }} <strong class="text-ink">{{ $student->currentEnrollment?->section?->label() ?? '—' }}</strong>
                        @if ($student->currentEnrollment?->roll_no) · {{ __('Roll No:') }} <strong class="text-ink">{{ $student->currentEnrollment->roll_no }}</strong> @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('fees.pay.forget') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary text-xs">{{ __('Switch Student') }}</button>
                </form>
            </div>

            @include('site.fees._test-mode')

            @if (session('info'))
                <div class="mb-6 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    {{ session('info') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) mb-6">
                <h2 class="text-lg font-bold text-ink mb-4">{{ __('Fee Invoices Breakdown') }}</h2>

                @if ($dues->isEmpty())
                    <div class="rounded-(--radius-control) bg-emerald-50 p-6 text-center">
                        <x-heroicon-o-check-circle class="mx-auto size-12 text-emerald-600" aria-hidden="true" />
                        <h3 class="mt-2 text-base font-bold text-emerald-900">{{ __('All Fees Paid Up!') }}</h3>
                        <p class="mt-1 text-sm text-emerald-700">{{ __('There are no outstanding invoices or pending dues for this student.') }}</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('fees.pay.start', ['gateway' => array_key_first($gateways) ?? 'esewa']) }}"
                          x-data="{
                              mode: @js(old('pay', 'months')),
                              selected: {{ $selected }},
                              dues: @js($dues->pluck('due')->values()),
                              amount: @js(old('amount', \App\Services\Fees\Money::decimal($minimum))),
                              toggle(index) { this.selected = index < this.selected ? index : index + 1; },
                              get monthsTotal() { return this.dues.slice(0, this.selected).reduce((sum, due) => sum + due, 0); },
                              rupees(paisa) { return 'रु ' + (paisa / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                          }">
                        @csrf
                        <fieldset>
                            <legend class="sr-only">{{ __('Months to pay') }}</legend>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="border-b border-line text-xs font-semibold uppercase text-muted">
                                        <tr>
                                            @if ($canPay)<th scope="col" class="py-3 pr-2"><span class="sr-only">{{ __('Pay') }}</span></th>@endif
                                            <th scope="col" class="py-3">{{ __('Period') }}</th>
                                            <th scope="col" class="py-3">{{ __('Due Date') }}</th>
                                            <th scope="col" class="py-3 text-right">{{ __('Fee (Rs)') }}</th>
                                            <th scope="col" class="py-3 text-right">{{ __('Fine (Rs)') }}</th>
                                            <th scope="col" class="py-3 text-right">{{ __('Total Payable') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($dues as $index => $inv)
                                            <tr>
                                                @if ($canPay)
                                                    <td class="py-3 pr-2">
                                                        <input type="checkbox" id="pay-invoice-{{ $inv->id }}" name="invoices[]" value="{{ $inv->id }}"
                                                               @checked($index < $selected) :checked="{{ $index }} < selected" @change="toggle({{ $index }})"
                                                               :disabled="mode !== 'months'" class="size-4 rounded border-line text-brand">
                                                    </td>
                                                @endif
                                                <td class="py-3 text-ink">
                                                    <label for="pay-invoice-{{ $inv->id }}">{{ $inv->periodLabel() }}</label>
                                                    <span class="block font-mono text-xs text-muted">{{ $inv->invoice_no }}</span>
                                                </td>
                                                <td class="py-3 text-xs text-muted">{{ \App\Support\NepaliDate::format($inv->due_on) }}</td>
                                                <td class="py-3 text-right text-muted">{{ $money($inv->balance()) }}</td>
                                                <td class="py-3 text-right text-muted">{{ $inv->pending_fine > 0 ? $money($inv->pending_fine) : '—' }}</td>
                                                <td class="py-3 text-right font-bold text-ink">{{ $money($inv->due) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="border-t-2 border-line">
                                        <tr class="text-base font-extrabold">
                                            <td colspan="{{ $canPay ? 5 : 4 }}" class="py-4 text-right text-ink">{{ __('Grand Total Due Now:') }}</td>
                                            <td class="py-4 text-right text-amber-700">{{ $money($total) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </fieldset>
                        @error('invoices') <p class="form-error" role="alert">{{ $message }}</p> @enderror

                        @if ($canPay)
                        <div class="mt-6 rounded-(--radius-control) border border-line bg-surface p-4">
                            <fieldset>
                                <legend class="text-sm font-bold text-ink">{{ __('How much to pay') }}</legend>
                                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="pay" value="months" x-model="mode" @checked(old('pay', 'months') === 'months') class="text-brand">
                                        <span>{{ __('The months ticked above') }}</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="pay" value="amount" x-model="mode" @checked(old('pay') === 'amount') class="text-brand">
                                        <span>{{ __('An amount') }}</span>
                                    </label>
                                </div>
                            </fieldset>
                            <p x-show="mode === 'months'" class="mt-3 text-xs text-muted">{{ __('Fees are paid oldest first: ticking a month also ticks the months before it.') }}</p>
                            <div x-show="mode === 'amount'" x-cloak class="mt-3">
                                <label for="pay-amount" class="form-label">{{ __('Amount to pay (Rs)') }}</label>
                                <input type="text" id="pay-amount" name="amount" x-model="amount" inputmode="decimal" class="form-input max-w-48" aria-describedby="pay-amount-hint">
                                <p id="pay-amount-hint" class="mt-1 text-xs text-muted">{{ __('From :min up to :max. It pays the oldest months first.', ['min' => $money($minimum), 'max' => $money($total)]) }}</p>
                                @error('amount') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <p class="mt-3 text-sm text-ink" aria-live="polite">
                                {{ __('You will pay') }}:
                                <strong x-text="mode === 'months' ? rupees(monthsTotal) : (amount ? 'रु ' + amount : '—')">{{ $money($dues->take($selected)->sum('due')) }}</strong>
                            </p>
                        </div>
                        @endif

                        <div class="mt-8 border-t border-line pt-6">
                            <h3 class="text-base font-bold text-ink mb-2">{{ __('Select Payment Method to Pay Now') }}</h3>
                            <p class="text-xs text-muted mb-4">{{ __('You will be redirected to the secure payment portal to complete payment.') }}</p>

                            @if (empty($gateways))
                                <div class="rounded-(--radius-control) border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                    {{ __('Online payment gateways are not configured or currently inactive for this school. Please visit the school account counter to pay in person.') }}
                                </div>
                            @else
                                <div class="grid gap-4 sm:grid-cols-2">
                                    @foreach ($gateways as $key => $driver)
                                        <button type="submit" formaction="{{ route('fees.pay.start', ['gateway' => $key]) }}" :disabled="mode === 'months' && selected === 0"
                                                class="flex w-full items-center justify-between rounded-(--radius-control) border-2 border-line p-4 transition-all hover:border-brand hover:bg-brand-50/30 group text-left disabled:opacity-50">
                                            <span>
                                                <span class="block text-base font-bold text-ink group-hover:text-brand">
                                                    {{ __('Pay via :gateway', ['gateway' => $driver->label()]) }}
                                                    @if (in_array($driver->label(), $testGateways, true))
                                                        <span class="ml-1 rounded bg-amber-50 border border-amber-300 px-1.5 py-0.5 text-xs font-bold uppercase text-amber-800">{{ __('TEST') }}</span>
                                                    @endif
                                                </span>
                                                <span class="block text-xs text-muted mt-0.5">{{ __('The amount is checked against your dues before you are sent to :gateway.', ['gateway' => $driver->label()]) }}</span>
                                            </span>
                                            <x-heroicon-o-chevron-right class="size-5 text-muted group-hover:text-brand" aria-hidden="true" />
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </form>
                @endif
            </div>

            <div class="text-center text-xs text-muted">
                {{ __('Receipts are generated immediately after online payment confirmation. You can print or download your receipt at any time.') }}
            </div>
        </div>
    </div>
@endsection
