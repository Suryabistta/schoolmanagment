{{-- Receipt print layout (no admin chrome): A5, A4 with office + student copies, or 80 mm thermal. Expects $payment, $paper, $papers, $copies, $advanceBalance, $autoPrint. --}}
@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $student = $payment->student;
    $enrollment = $student?->currentEnrollment;
    $schoolName = setting('school_name') ?: current_school()->name;
    $contact = collect([setting('address'), filled(setting('phone')) ? 'Tel: '.setting('phone') : null])->filter()->implode(' · ');
    $logo = setting('logo') ? \App\Services\MediaService::url(setting('logo')) : null;
    $bsDate = \App\Support\NepaliDate::bs($payment->paid_on);
    $allocations = $payment->allocations->where('from_advance', false);
    $thermal = $paper === \App\Enums\Fees\ReceiptPaper::Thermal;
    $stamp = match (true) {
        $payment->isCancelled() => 'CANCELLED',
        $payment->isTest() => 'TEST – NOT A REAL PAYMENT',
        $payment->isPending() => 'PENDING APPROVAL',
        $payment->approval === 'rejected' => 'REJECTED',
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->receipt_no }} – {{ $student?->fullName() }}</title>
    <style>
        @page { size: {{ match ($paper) { \App\Enums\Fees\ReceiptPaper::A4 => 'A4 portrait', \App\Enums\Fees\ReceiptPaper::Thermal => '80mm 297mm', default => 'A5 portrait' } }}; margin: {{ $thermal ? '2mm' : '8mm' }}; }
        * { box-sizing: border-box; }
        html { color-scheme: light; }
        body { margin: 0; background: #e2e8f0; color: #0f172a; font-family: "Noto Sans", "Mukta", -apple-system, "Segoe UI", Roboto, Arial, sans-serif; font-size: 12px; line-height: 1.4; }
        .toolbar { position: sticky; top: 0; z-index: 1; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 16px; background: #0f172a; color: #fff; font-size: 13px; }
        .toolbar form { display: flex; align-items: center; gap: 6px; margin: 0; }
        .toolbar select, .toolbar button, .toolbar a { font: inherit; border-radius: 6px; padding: 6px 12px; border: 1px solid #475569; background: #1e293b; color: #fff; text-decoration: none; cursor: pointer; }
        .toolbar .primary { background: #2563eb; border-color: #2563eb; font-weight: 600; }
        .toolbar .flash { flex-basis: 100%; color: #bbf7d0; }
        .toolbar .spacer { flex: 1; }
        .sheet { background: #fff; margin: 16px auto; padding: 8mm; width: 148mm; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        .paper-a4 .sheet { width: 210mm; }
        .paper-thermal .sheet { width: 80mm; padding: 3mm; font-size: 11px; }
        .copy { position: relative; }
        .paper-a4 .copy { min-height: 128mm; }
        .copy + .copy { border-top: 1px dashed #64748b; margin-top: 6mm; padding-top: 6mm; }
        .head { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 8px; }
        .head img { max-height: 48px; max-width: 120px; display: block; margin: 0 auto 4px; }
        .school { font-size: 16px; font-weight: 800; color: #1e3a8a; margin: 0; }
        .paper-thermal .school { font-size: 13px; color: #000; }
        .paper-thermal .head { border-bottom: 1px dashed #000; }
        .muted { color: #475569; font-size: 10.5px; }
        .title { display: inline-block; margin-top: 4px; padding: 2px 10px; border: 1px solid #0f172a; border-radius: 3px; font-weight: 700; letter-spacing: 1px; font-size: 11px; }
        .copy-label { position: absolute; top: 0; right: 0; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #475569; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 12px; margin-bottom: 8px; }
        .paper-thermal .meta { grid-template-columns: 1fr; }
        .meta div span { color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-size: 10.5px; }
        .paper-thermal th, .paper-thermal td { border: none; border-bottom: 1px dashed #94a3b8; padding: 3px 0; background: none; }
        .right { text-align: right; white-space: nowrap; }
        .total td { font-weight: 700; background: #f8fafc; }
        .advance td { color: #5b21b6; }
        .words { margin: 6px 0; font-style: italic; }
        .foot { display: flex; justify-content: space-between; gap: 12px; margin-top: 10px; }
        .paper-thermal .foot { flex-direction: column; }
        .sign { margin-top: 28px; border-top: 1px solid #0f172a; padding-top: 3px; text-align: center; min-width: 40mm; }
        .stamp { margin: 6px 0; padding: 4px; border: 2px solid #b91c1c; color: #b91c1c; text-align: center; font-weight: 800; letter-spacing: 1px; }
        .printed { margin-top: 8px; font-size: 9.5px; color: #64748b; text-align: center; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; padding: 0; width: auto; box-shadow: none; }
        }
    </style>
</head>
<body class="paper-{{ $paper->value }}">
    <div class="toolbar">
        @if (session('success'))<p class="flash" role="status">{{ session('success') }}</p>@endif
        <form method="POST" action="{{ route('admin.fees.receipts.paper', $payment) }}">
            @csrf
            <label for="paper">Paper</label>
            <select id="paper" name="paper" onchange="this.form.submit()">
                @foreach ($papers as $value => $label)
                    <option value="{{ $value }}" @selected($paper->value === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button type="submit">Use this paper</button></noscript>
        </form>
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <span class="spacer"></span>
        <a href="{{ route('admin.fees.receipts.show', $payment) }}">Receipt details</a>
        @if ($student)<a href="{{ route('admin.fees.collect', $student) }}">Back to {{ $student->first_name }}</a>@endif
        <a href="{{ route('admin.fees.index') }}">Next student</a>
    </div>

    <main class="sheet">
        @foreach ($copies as $copy)
            <section class="copy" aria-label="{{ $copy ?? 'Receipt' }}">
                @if ($copy)<span class="copy-label">{{ $copy }}</span>@endif
                <div class="head">
                    @if ($logo && ! $thermal)<img src="{{ $logo }}" alt="">@endif
                    <p class="school">{{ $schoolName }}</p>
                    @if (setting('school_name_np'))<div lang="ne">{{ setting('school_name_np') }}</div>@endif
                    @if ($contact !== '')<div class="muted">{{ $contact }}</div>@endif
                    <span class="title">FEE RECEIPT</span>
                </div>

                <div class="meta">
                    <div><span>Receipt no:</span> <strong>{{ $payment->receipt_no }}</strong></div>
                    <div><span>Date:</span> <strong>{{ $bsDate ? $bsDate.' BS' : '' }}</strong> ({{ $payment->paid_on->format('j M Y') }})</div>
                    <div><span>Student:</span> <strong>{{ $student?->fullName() }}</strong>@if ($student?->name_np) <span lang="ne">({{ $student->name_np }})</span>@endif</div>
                    <div><span>Admission no:</span> <strong>{{ $student?->admission_no }}</strong></div>
                    <div><span>Class:</span> {{ $enrollment?->section?->label() ?? '—' }}@if ($enrollment?->roll_no) · Roll {{ $enrollment->roll_no }}@endif</div>
                    <div><span>Fiscal year:</span> {{ $payment->fiscal_year }}</div>
                </div>

                @if ($stamp)<div class="stamp">{{ $stamp }}</div>@endif

                <table>
                    <thead>
                        <tr>
                            <th>Particulars</th>
                            @unless ($thermal)<th class="right">Fine</th>@endunless
                            <th class="right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allocations as $allocation)
                            <tr>
                                <td>
                                    {{ $allocation->invoice?->periodLabel() }}
                                    <span class="muted">· {{ $allocation->invoice?->invoice_no }}</span>
                                    @if ($allocation->invoice && $allocation->invoice->items->isNotEmpty() && ! $allocation->invoice->isCharge())
                                        <div class="muted">{{ $allocation->invoice->items->pluck('description')->implode(', ') }}</div>
                                    @endif
                                    @if ($thermal && $allocation->fine > 0)<div class="muted">incl. late fine {{ $money($allocation->fine) }}</div>@endif
                                </td>
                                @unless ($thermal)<td class="right">{{ $allocation->fine > 0 ? $money($allocation->fine) : '–' }}</td>@endunless
                                <td class="right">{{ $money($allocation->amount) }}</td>
                            </tr>
                        @endforeach
                        @if ($payment->hasExcess())
                            <tr class="advance">
                                <td @unless ($thermal) colspan="2" @endunless>Kept as advance (for the next invoices)</td>
                                <td class="right">{{ $money($payment->unallocated) }}</td>
                            </tr>
                        @endif
                        <tr class="total">
                            <td @unless ($thermal) colspan="2" @endunless>Total received</td>
                            <td class="right">{{ $money($payment->amount) }}</td>
                        </tr>
                    </tbody>
                </table>

                <p class="words">{{ \App\Services\Fees\Money::inWords($payment->amount) }}</p>

                <div class="foot">
                    <div>
                        <div><span class="muted">Paid by:</span> {{ $payment->method->label() }}@if ($payment->reference) · {{ $payment->reference }}@endif</div>
                        @if ($payment->tendered)
                            <div><span class="muted">Cash received:</span> {{ $money($payment->tendered) }} · <span class="muted">Change:</span> {{ $money($payment->change()) }}</div>
                        @endif
                        @if ($advanceBalance > 0)
                            <div><span class="muted">Advance held on {{ \App\Support\NepaliDate::format(today()) }}:</span> {{ $money($advanceBalance) }}</div>
                        @endif
                        <div><span class="muted">Received by:</span> {{ $payment->receiver?->name ?? 'Online payment' }}</div>
                    </div>
                    <div class="sign">Accountant</div>
                </div>
                <p class="printed">Printed {{ \App\Support\NepaliDate::format(now(), 'both', withTime: true) }}</p>
            </section>
        @endforeach
    </main>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
        </script>
    @endif
</body>
</html>
