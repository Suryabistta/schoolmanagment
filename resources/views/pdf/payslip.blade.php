@extends('pdf.layout')
@section('title', 'PAYSLIP · '.mb_strtoupper($monthName).' '.$payroll->year_bs)
@php($rs = fn ($v) => \App\Services\Fees\Money::format((int) round((float) $v * 100)))
@section('content')
    <table class="info">
        <tr><td><b>Name</b> {{ $payroll->staff->name }}</td><td class="right"><b>Month</b> {{ $monthName }} {{ $payroll->year_bs }} BS</td></tr>
        <tr><td><b>Designation</b> {{ $payroll->staff->designation ?: '–' }}</td><td class="right"><b>Status</b> {{ ucfirst($payroll->payment_status) }}@if ($payroll->paid_at) · {{ \App\Support\NepaliDate::bs($payroll->paid_at, 'Y-m-d') }} BS @endif</td></tr>
        @if ($payroll->payment_mode)<tr><td><b>Paid by</b> {{ ucfirst(str_replace('_', ' ', $payroll->payment_mode)) }}</td><td></td></tr>@endif
    </table>
    <br>
    <table>
        <thead><tr><th>Earnings</th><th class="right">Amount</th><th>Deductions</th><th class="right">Amount</th></tr></thead>
        <tbody>
            <tr><td>Basic salary</td><td class="right">{{ $rs($payroll->basic_salary) }}</td>
                <td>Provident fund</td><td class="right">{{ $structure && (float) $structure->pf_deduction ? $rs($structure->pf_deduction) : '–' }}</td></tr>
            @if ($structure)
                <tr><td>Dearness allowance</td><td class="right">{{ (float) $structure->dearness_allowance ? $rs($structure->dearness_allowance) : '–' }}</td><td></td><td></td></tr>
                <tr><td>House rent allowance</td><td class="right">{{ (float) $structure->hra_allowance ? $rs($structure->hra_allowance) : '–' }}</td><td></td><td></td></tr>
                <tr><td>Other allowances</td><td class="right">{{ (float) $structure->other_allowance ? $rs($structure->other_allowance) : '–' }}</td><td></td><td></td></tr>
            @endif
            <tr class="total"><td>Gross ({{ $rs($payroll->total_allowance) }} allowances)</td><td class="right">{{ $rs((float) $payroll->basic_salary + (float) $payroll->total_allowance) }}</td>
                <td>Total deductions</td><td class="right">{{ $rs($payroll->total_deduction) }}</td></tr>
            <tr class="total"><td colspan="3">Net pay</td><td class="right">{{ $rs($payroll->net_salary) }}</td></tr>
        </tbody>
    </table>
    <table class="sign"><tr><td><div>Employee</div></td><td></td><td><div>Accounts</div></td></tr></table>
@endsection
