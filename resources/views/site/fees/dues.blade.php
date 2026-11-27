@extends('layouts.site')

@section('title', 'Outstanding Dues: ' . $student->fullName())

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

            {{-- Dues Breakdown Table --}}
            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) mb-6">
                <h2 class="text-lg font-bold text-ink mb-4">{{ __('Fee Invoices Breakdown') }}</h2>

                @if ($dues->isEmpty())
                    <div class="rounded-(--radius-control) bg-emerald-50 p-6 text-center">
                        <x-heroicon-o-check-circle class="mx-auto size-12 text-emerald-600" aria-hidden="true" />
                        <h3 class="mt-2 text-base font-bold text-emerald-900">{{ __('All Fees Paid Up!') }}</h3>
                        <p class="mt-1 text-sm text-emerald-700">{{ __('There are no outstanding invoices or pending dues for this student.') }}</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-semibold uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-3">{{ __('Invoice') }}</th>
                                    <th scope="col" class="py-3">{{ __('Period') }}</th>
                                    <th scope="col" class="py-3">{{ __('Due Date') }}</th>
                                    <th scope="col" class="py-3 text-right">{{ __('Fee (Rs)') }}</th>
                                    <th scope="col" class="py-3 text-right">{{ __('Fine (Rs)') }}</th>
                                    <th scope="col" class="py-3 text-right">{{ __('Total Payable') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($dues as $inv)
                                    <tr>
                                        <td class="py-3 font-mono font-medium text-ink">{{ $inv->invoice_no }}</td>
                                        <td class="py-3 text-muted">{{ \App\Services\Fees\BsCalendar::monthLabel($inv->bs_year, $inv->bs_month) }}</td>
                                        <td class="py-3 text-xs text-muted">{{ $inv->due_on->format('Y-m-d') }}</td>
                                        <td class="py-3 text-right text-muted">{{ \App\Services\Fees\Money::format($inv->balance()) }}</td>
                                        <td class="py-3 text-right text-muted">
                                            {{ $inv->pending_fine > 0 ? \App\Services\Fees\Money::format($inv->pending_fine) : '—' }}
                                        </td>
                                        <td class="py-3 text-right font-bold text-ink">Rs {{ \App\Services\Fees\Money::format($inv->due) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line">
                                <tr class="text-base font-extrabold">
                                    <td colspan="5" class="py-4 text-right text-ink">{{ __('Grand Total Due Now:') }}</td>
                                    <td class="py-4 text-right text-amber-700">Rs {{ \App\Services\Fees\Money::format($total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Payment Gateways Options --}}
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
                                    <form method="POST" action="{{ route('fees.pay.start', ['gateway' => $key]) }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center justify-between rounded-(--radius-control) border-2 border-line p-4 transition-all hover:border-brand hover:bg-brand-50/30 group text-left">
                                            <div>
                                                <span class="block text-base font-bold text-ink group-hover:text-brand">
                                                    {{ $driver->label() }}
                                                    @if (in_array($driver->label(), $testGateways, true))
                                                        <span class="ml-1 rounded bg-amber-50 border border-amber-300 px-1.5 py-0.5 text-xs font-bold uppercase text-amber-800">{{ __('TEST') }}</span>
                                                    @endif
                                                </span>
                                                <span class="block text-xs text-muted mt-0.5">{{ __('Pay Rs :amount via :gateway', ['amount' => \App\Services\Fees\Money::format($total), 'gateway' => $driver->label()]) }}</span>
                                            </div>
                                            <x-heroicon-o-chevron-right class="size-5 text-muted group-hover:text-brand" aria-hidden="true" />
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="text-center text-xs text-muted">
                {{ __('Receipts are generated immediately after online payment confirmation. You can print or download your receipt at any time.') }}
            </div>
        </div>
    </div>
@endsection
