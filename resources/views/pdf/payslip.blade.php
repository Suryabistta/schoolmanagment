@extends('pdf.layout')
@section('title', 'PAYSLIP · '.mb_strtoupper($monthName).' '.$payroll->year_bs)
@php
    $rs = fn ($v) => \App\Services\Fees\Money::rupees($v);
    $earnings = array_filter([
        'Dearness allowance' => $payroll->dearness_allowance,
        'House rent allowance' => $payroll->hra_allowance,
        'Other allowances' => $payroll->other_allowance,
    ], fn ($amount) => (float) $amount > 0);
    $deductions = array_filter([
        'Provident fund' => $payroll->pf_deduction,
        'Citizen Investment Trust' => $payroll->cit_deduction,
        'SSF (employee share)' => $payroll->ssf_employee,
        'Income tax (TDS)' => $payroll->tds,
        'Other deductions' => $payroll->other_deduction,
    ], fn ($amount) => (float) $amount > 0);
    $lines = max(count($earnings) + 1, count($deductions), 1);
    $earningRows = array_pad(array_merge(['Basic salary' => $payroll->basic_salary], $earnings), $lines, null);
    $deductionRows = array_pad($deductions, $lines, null);
@endphp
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
            @foreach (array_map(null, array_keys($earningRows), array_values($earningRows), array_keys($deductionRows), array_values($deductionRows)) as [$earningLabel, $earning, $deductionLabel, $deduction])
                <tr>
                    <td>{{ $earning === null ? '' : $earningLabel }}</td><td class="right">{{ $earning === null ? '' : $rs($earning) }}</td>
                    <td>{{ $deduction === null ? '' : $deductionLabel }}</td><td class="right">{{ $deduction === null ? '' : $rs($deduction) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td>Gross</td><td class="right">{{ $rs($payroll->grossSalary()) }}</td>
                <td>Total deductions</td><td class="right">{{ $rs($payroll->total_deduction) }}</td></tr>
            <tr class="total"><td colspan="3">Net pay</td><td class="right">{{ $rs($payroll->net_salary) }}</td></tr>
        </tbody>
    </table>
    @if ($payroll->ssf_enrolled)
        <p class="muted">Employer SSF contribution: {{ $rs($payroll->ssf_employer) }}, paid by the school to the Social Security Fund in addition to salary (not deducted). Total SSF this month: {{ $rs($payroll->ssfTotal()) }}.</p>
    @endif
    <table class="sign"><tr><td><div>Employee</div></td><td></td><td><div>Accounts</div></td></tr></table>
@endsection
