@extends('pdf.layout')
@section('title', __('FEE RECEIPT'))
@section('content')
    <table class="info">
        <tr><td><b>{{ __('Receipt no.') }}</b> {{ $payment->receipt_no }}</td><td class="right"><b>{{ __('Date') }}</b> {{ \App\Support\NepaliDate::format($payment->paid_on, 'both') }}</td></tr>
        <tr><td><b>{{ __('Student') }}</b> {{ $student->fullName() }} @if ($student->name_np)({{ $student->name_np }})@endif</td><td class="right"><b>{{ __('Admission no.') }}</b> {{ $student->admission_no }}</td></tr>
        <tr><td><b>{{ __('Class') }}</b> {{ $class }}</td><td class="right"><b>{{ __('Paid by') }}</b> {{ $payment->method?->label() }}@if ($payment->reference) · {{ $payment->reference }}@endif</td></tr>
    </table>
    <br>
    <table>
        <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Period') }}</th><th class="right">{{ __('Fee') }}</th><th class="right">{{ __('Fine') }}</th><th class="right">{{ __('Total') }}</th></tr></thead>
        <tbody>
            @foreach ($payment->allocations->where('from_advance', false) as $a)
                <tr>
                    <td>{{ $a->invoice?->invoice_no }}</td>
                    <td>{{ $a->invoice?->periodLabel() }}</td>
                    <td class="right">{{ \App\Services\Fees\Money::format($a->amount - $a->fine) }}</td>
                    <td class="right">{{ $a->fine ? \App\Services\Fees\Money::format($a->fine) : '–' }}</td>
                    <td class="right">{{ \App\Services\Fees\Money::format($a->amount) }}</td>
                </tr>
            @endforeach
            @if ($payment->hasExcess())
                <tr><td colspan="4">{{ __('Kept as advance (pays the next fees)') }}</td><td class="right">{{ \App\Services\Fees\Money::format($payment->unallocated) }}</td></tr>
            @endif
            <tr class="total"><td colspan="4">{{ __('Amount received') }}</td><td class="right">{{ \App\Services\Fees\Money::format($payment->amount) }}</td></tr>
        </tbody>
    </table>
    <p><b>{{ __('In words:') }}</b> {{ \App\Services\Fees\Money::inWords($payment->amount) }}</p>
    @if ($payment->isTest())<p><b>{{ __('TEST PAYMENT:') }}</b> {{ __('made in the gateway\'s test mode. No real money was received; this is not a valid fee receipt.') }}</p>@endif
    @if ($payment->isPending())<p><b>{{ __('Note:') }}</b> {{ __('this payment is awaiting approval by the school.') }}</p>@endif
    <table class="sign"><tr><td></td><td></td><td><div>{{ __('Accountant') }}</div></td></tr></table>
@endsection
