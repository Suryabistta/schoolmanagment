@extends('pdf.layout')
@section('title', __('PAYSLIP · :month :year', ['month' => mb_strtoupper(__($monthName)), 'year' => $payroll->year_bs]))
@php
    $rs = fn ($v) => \App\Services\Fees\Money::rupees($v);
    $earnings = array_filter([
        __('Dearness allowance') => $payroll->dearness_allowance,
        __('House rent allowance') => $payroll->hra_allowance,
        __('Other allowances') => $payroll->other_allowance,
    ], fn ($amount) => (float) $amount > 0);
    $deductions = array_filter([
        __('Provident fund') => $payroll->pf_deduction,
        __('Citizen Investment Trust') => $payroll->cit_deduction,
        __('SSF (employee share)') => $payroll->ssf_employee,
        __('Income tax (TDS)') => $payroll->tds,
        __('Other deductions') => $payroll->other_deduction,
    ], fn ($amount) => (float) $amount > 0);
    $lines = max(count($earnings) + 1, count($deductions), 1);
    $earningRows = array_pad(array_merge([__('Basic salary') => $payroll->basic_salary], $earnings), $lines, null);
    $deductionRows = array_pad($deductions, $lines, null);
@endphp
@section('content')
    <table class="info">
        <tr><td><b>{{ __('Name') }}</b> {{ $payroll->staff->name }}</td><td class="right"><b>{{ __('Month') }}</b> {{ __(':month :year BS', ['month' => __($monthName), 'year' => $payroll->year_bs]) }}</td></tr>
        <tr><td><b>{{ __('Designation') }}</b> {{ $payroll->staff->designation ?: '–' }}</td><td class="right"><b>{{ __('Status') }}</b> {{ __(ucfirst($payroll->payment_status)) }}@if ($payroll->paid_at) · {{ \App\Support\NepaliDate::format($payroll->paid_at, 'both') }} @endif</td></tr>
        @if ($payroll->payment_mode)<tr><td><b>{{ __('Paid by') }}</b> {{ __(ucfirst(str_replace('_', ' ', $payroll->payment_mode))) }}</td><td></td></tr>@endif
    </table>
    <br>
    <table>
        <thead><tr><th>{{ __('Earnings') }}</th><th class="right">{{ __('Amount') }}</th><th>{{ __('Deductions') }}</th><th class="right">{{ __('Amount') }}</th></tr></thead>
        <tbody>
            @foreach (array_map(null, array_keys($earningRows), array_values($earningRows), array_keys($deductionRows), array_values($deductionRows)) as [$earningLabel, $earning, $deductionLabel, $deduction])
                <tr>
                    <td>{{ $earning === null ? '' : $earningLabel }}</td><td class="right">{{ $earning === null ? '' : $rs($earning) }}</td>
                    <td>{{ $deduction === null ? '' : $deductionLabel }}</td><td class="right">{{ $deduction === null ? '' : $rs($deduction) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td>{{ __('Gross') }}</td><td class="right">{{ $rs($payroll->grossSalary()) }}</td>
                <td>{{ __('Total deductions') }}</td><td class="right">{{ $rs($payroll->total_deduction) }}</td></tr>
            <tr class="total"><td colspan="3">{{ __('Net pay') }}</td><td class="right">{{ $rs($payroll->net_salary) }}</td></tr>
        </tbody>
    </table>
    @if ($payroll->ssf_enrolled)
        <p class="muted">{{ __('Employer SSF contribution: :employer, paid by the school to the Social Security Fund in addition to salary (not deducted). Total SSF this month: :total.', ['employer' => $rs($payroll->ssf_employer), 'total' => $rs($payroll->ssfTotal())]) }}</p>
    @endif
    <table class="sign"><tr><td><div>{{ __('Employee') }}</div></td><td></td><td><div>{{ __('Accounts') }}</div></td></tr></table>
@endsection
