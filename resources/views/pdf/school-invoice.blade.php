<html><head><style>
    body { font-family: freesans; font-size: 10.5pt; color: #111827; }
    h1 { font-size: 18pt; margin: 0; }
    .muted { color: #6b7280; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 6px 8px; border: 1px solid #d1d5db; text-align: left; }
    th { background: #f3f4f6; }
    .right { text-align: right; }
    .info td { border: none; padding: 2px 0; }
    .stamp { font-size: 14pt; font-weight: bold; color: {{ $invoice->status === 'paid' ? '#15803d' : '#b45309' }}; }
</style></head><body>
    <table class="info"><tr>
        <td><h1>{{ config('app.name') }}</h1><div class="muted">{{ __('School management platform') }}</div></td>
        <td class="right"><div style="font-size: 14pt; font-weight: bold;">{{ __('INVOICE') }}</div><div>{{ $invoice->invoice_no }}</div>
            <div class="stamp">{{ __(strtoupper($invoice->status)) }}</div></td>
    </tr></table>
    <br>
    <table class="info">
        <tr><td><b>{{ __('Bill to') }}</b><br>{{ $school->name }}<br>{{ $school->contact_email }}<br>{{ $school->contact_phone }}</td>
            <td class="right">{{ __('Issued :date', ['date' => \App\Support\NepaliDate::format($invoice->issued_on, 'both')]) }}<br>
                {{ __('Due :date', ['date' => \App\Support\NepaliDate::format($invoice->due_on, 'both')]) }}
                @if ($invoice->paid_on)<br>{{ __('Paid :date', ['date' => \App\Support\NepaliDate::format($invoice->paid_on, 'both')]) }} · {{ __(\App\Models\SchoolInvoice::METHODS[$invoice->payment_method] ?? '') }} {{ $invoice->reference }}@endif</td></tr>
    </table>
    <br>
    <table>
        <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Period') }}</th><th class="right">{{ __('Amount') }}</th></tr></thead>
        <tbody>
            <tr><td>{{ $invoice->description }}</td><td>{{ \App\Support\NepaliDate::format($invoice->period_start) }} – {{ \App\Support\NepaliDate::format($invoice->period_end) }}</td><td class="right">{{ \App\Services\Fees\Money::format($invoice->amount) }}</td></tr>
            <tr><td colspan="2"><b>{{ __('Total') }}</b></td><td class="right"><b>{{ \App\Services\Fees\Money::format($invoice->amount) }}</b></td></tr>
        </tbody>
    </table>
    @if ($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
</body></html>
