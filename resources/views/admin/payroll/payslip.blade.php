<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Salary Payslip - :name (:month :year BS)', ['name' => $payroll->staff?->name, 'month' => __($monthName), 'year' => $payroll->year_bs]) }}</title>
    <style>
        @page { size: A4 portrait; margin: 15mm; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #1e293b; margin: 0; padding: 20px; font-size: 13px; line-height: 1.5; background: #fff; }
        .payslip-container { max-width: 750px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 25px; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 12px; margin-bottom: 15px; }
        .school-name { font-size: 20px; font-weight: 800; color: #1e3a8a; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .school-address { font-size: 12px; color: #64748b; margin-top: 2px; }
        .title-badge { display: inline-block; background: #f1f5f9; padding: 4px 12px; border-radius: 4px; font-weight: 700; font-size: 13px; color: #0f172a; margin-top: 6px; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; font-size: 12px; background: #f8fafc; padding: 10px 14px; border-radius: 6px; }
        .meta-item { display: flex; justify-content: space-between; padding: 2px 0; }
        .meta-label { color: #64748b; font-weight: 500; }
        .meta-val { font-weight: 600; color: #0f172a; }
        .salary-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .salary-table th { background: #f1f5f9; color: #475569; font-weight: 600; font-size: 12px; text-transform: uppercase; padding: 8px 12px; border: 1px solid #cbd5e1; }
        .salary-table td { padding: 8px 12px; border: 1px solid #cbd5e1; vertical-align: top; }
        .amount-col { text-align: right; font-family: monospace; font-size: 13px; }
        .total-row { font-weight: 700; background: #f8fafc; }
        .info-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 10px 14px; font-size: 12px; color: #166534; margin-bottom: 16px; }
        .net-pay-box { background: #eff6ff; border: 2px solid #3b82f6; border-radius: 6px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .net-pay-amount { font-size: 18px; font-weight: 800; color: #1e40af; font-family: monospace; }
        .sign-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; text-align: center; margin-top: 40px; }
        .sign-line { border-top: 1px dashed #94a3b8; padding-top: 6px; font-size: 11px; color: #64748b; font-weight: 600; }
        .no-print { margin-bottom: 15px; text-align: right; max-width: 750px; margin: 0 auto 15px; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; }
        /* Phones: one column for the details and signatures, so nothing scrolls sideways (printing keeps A4). */
        @media screen and (max-width: 640px) {
            body { padding: 12px; font-size: 12px; }
            .payslip-container { padding: 14px; }
            .meta-grid { grid-template-columns: 1fr; gap: 0; }
            .salary-table th, .salary-table td { padding: 6px 8px; }
            .salary-table table td { padding: 5px 6px !important; }
            .amount-col { font-size: 11.5px; white-space: nowrap; }
            .net-pay-box { flex-wrap: wrap; gap: 6px; }
            .sign-grid { grid-template-columns: 1fr; gap: 28px; margin-top: 28px; }
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .payslip-container { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button data-print class="btn">{{ __('Print / Save as PDF') }}</button>
    </div>

    <div class="payslip-container">
        <div class="header">
            <h1 class="school-name">{{ setting('school_name') ?: current_school()?->name }}</h1>
            @php
                $contactLine = collect([setting('address'), filled(setting('phone')) ? __('Tel: :phone', ['phone' => setting('phone')]) : null])->filter()->implode(' | ');
            @endphp
            @if ($contactLine !== '')
                <div class="school-address">{{ $contactLine }}</div>
            @endif
            <div class="title-badge">{{ __('SALARY PAYSLIP') }} &bull; {{ strtoupper(__(':month :year BS', ['month' => __($monthName), 'year' => $payroll->year_bs])) }}</div>
        </div>

        <div class="meta-grid">
            <div>
                <div class="meta-item"><span class="meta-label">{{ __('Employee Name:') }}</span> <span class="meta-val">{{ $payroll->staff?->name }}</span></div>
                <div class="meta-item"><span class="meta-label">{{ __('Designation:') }}</span> <span class="meta-val">{{ $payroll->staff?->designation }}</span></div>
                <div class="meta-item"><span class="meta-label">{{ __('Department:') }}</span> <span class="meta-val">{{ $payroll->staff?->department ?? __('Academic') }}</span></div>
            </div>
            <div>
                <div class="meta-item"><span class="meta-label">{{ __('Pay Period:') }}</span> <span class="meta-val">{{ __(':month :year BS', ['month' => __($monthName), 'year' => $payroll->year_bs]) }}</span></div>
                <div class="meta-item"><span class="meta-label">{{ __('Payment Status:') }}</span> <span class="meta-val" style="color: {{ $payroll->payment_status === 'paid' ? '#16a34a' : '#d97706' }}; text-transform: uppercase;">{{ $payroll->payment_status === 'paid' ? __('Paid') : __('Unpaid') }}</span></div>
                <div class="meta-item"><span class="meta-label">{{ __('Disbursement Date:') }}</span> <span class="meta-val">{{ $payroll->paid_at ? \App\Support\NepaliDate::format($payroll->paid_at) : __('Pending') }}</span></div>
            </div>
        </div>

        @php
            $rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount);
            $earnings = array_filter([
                __('Basic Salary') => $payroll->basic_salary,
                __('Dearness Allowance') => $payroll->dearness_allowance,
                __('House Rent Allowance (HRA)') => $payroll->hra_allowance,
                __('Other Allowances') => $payroll->other_allowance,
            ], fn ($amount) => (float) $amount > 0);
            $deductions = array_filter([
                __('Provident Fund (PF)') => $payroll->pf_deduction,
                __('Citizen Inv. Trust (CIT)') => $payroll->cit_deduction,
                __('Social Security Fund (SSF), employee share') => $payroll->ssf_employee,
                __('Income Tax / TDS') => $payroll->tds,
                __('Other Deductions') => $payroll->other_deduction,
            ], fn ($amount) => (float) $amount > 0);
        @endphp
        <table class="salary-table">
            <thead>
                <tr>
                    <th style="width: 50%;">{{ __('Earnings') }}</th>
                    <th style="width: 50%;">{{ __('Deductions') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            @forelse ($earnings as $label => $amount)
                                <tr><td style="border:none; padding: 6px 12px; {{ $loop->first ? '' : 'color: #64748b;' }}">{{ $label }}</td><td class="amount-col" style="border:none; padding: 6px 12px;">{{ $rupees($amount) }}</td></tr>
                            @empty
                                <tr><td style="border:none; padding: 6px 12px;">{{ __('Basic Salary') }}</td><td class="amount-col" style="border:none; padding: 6px 12px;">{{ $rupees($payroll->basic_salary) }}</td></tr>
                            @endforelse
                        </table>
                    </td>
                    <td style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            @forelse ($deductions as $label => $amount)
                                <tr><td style="border:none; padding: 6px 12px; color: #64748b;">{{ $label }}</td><td class="amount-col" style="border:none; padding: 6px 12px;">{{ $rupees($amount) }}</td></tr>
                            @empty
                                <tr><td style="border:none; padding: 6px 12px; color: #94a3b8; font-style: italic;">{{ __('No deductions recorded') }}</td><td class="amount-col" style="border:none; padding: 6px 12px;">{{ $rupees(0) }}</td></tr>
                            @endforelse
                        </table>
                    </td>
                </tr>
                <tr class="total-row">
                    <td>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Total Gross Earnings') }}:</span>
                            <span class="amount-col">{{ $rupees($payroll->grossSalary()) }}</span>
                        </div>
                    </td>
                    <td>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Total Deductions') }}:</span>
                            <span class="amount-col">{{ $rupees($payroll->total_deduction) }}</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        @if ($payroll->ssf_enrolled)
            <div class="info-box">
                <strong>{{ __('Employer SSF contribution') }}: {{ $rupees($payroll->ssf_employer) }}</strong>
                &middot; {{ __('paid by the school to the Social Security Fund in addition to your salary (not deducted from it). Total SSF this month: :total.', ['total' => $rupees($payroll->ssfTotal())]) }}
            </div>
        @endif

        <div class="net-pay-box">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #1e3a8a;">{{ __('Net Salary Disbursed / Payable') }}</div>
                <div style="font-size: 12px; color: #475569; margin-top: 2px;">{{ __('Paid via :mode', ['mode' => strtoupper(str_replace('_', ' ', $payroll->payment_mode))]) }}</div>
            </div>
            <div class="net-pay-amount">
                {{ $rupees($payroll->net_salary) }}
            </div>
        </div>

        @if (filled($payroll->notes))
            <p style="font-size: 12px; color: #475569; margin: -18px 0 24px;">{{ __('Notes') }}: {{ $payroll->notes }}</p>
        @endif

        <div class="sign-grid">
            <div class="sign-line">{{ __('Prepared By (Accountant)') }}</div>
            <div class="sign-line">{{ __('Checked & Approved By (Principal)') }}</div>
            <div class="sign-line">{{ __('Employee Signature') }}</div>
        </div>
    </div>
<x-page-hooks />
</body>
</html>
