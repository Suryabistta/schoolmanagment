@extends('pdf.layout')
@section('title', 'FEE RECEIPT')
@section('content')
    <table class="info">
        <tr><td><b>Receipt no.</b> {{ $payment->receipt_no }}</td><td class="right"><b>Date</b> {{ \App\Support\NepaliDate::bs($payment->paid_on, 'Y-m-d') }} BS ({{ $payment->paid_on->format('d M Y') }})</td></tr>
        <tr><td><b>Student</b> {{ $student->fullName() }} @if ($student->name_np)({{ $student->name_np }})@endif</td><td class="right"><b>Admission no.</b> {{ $student->admission_no }}</td></tr>
        <tr><td><b>Class</b> {{ $class }}</td><td class="right"><b>Paid by</b> {{ $payment->method?->label() }}@if ($payment->reference) · {{ $payment->reference }}@endif</td></tr>
    </table>
    <br>
    <table>
        <thead><tr><th>Invoice</th><th>Period</th><th class="right">Fee</th><th class="right">Fine</th><th class="right">Total</th></tr></thead>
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
                <tr><td colspan="4">Kept as advance (pays the next fees)</td><td class="right">{{ \App\Services\Fees\Money::format($payment->unallocated) }}</td></tr>
            @endif
            <tr class="total"><td colspan="4">Amount received</td><td class="right">{{ \App\Services\Fees\Money::format($payment->amount) }}</td></tr>
        </tbody>
    </table>
    <p><b>In words:</b> {{ \App\Services\Fees\Money::inWords($payment->amount) }}</p>
    @if ($payment->isTest())<p><b>TEST PAYMENT:</b> made in the gateway's test mode. No real money was received; this is not a valid fee receipt.</p>@endif
    @if ($payment->isPending())<p><b>Note:</b> this payment is awaiting approval by the school.</p>@endif
    <table class="sign"><tr><td></td><td></td><td><div>Accountant</div></td></tr></table>
@endsection
