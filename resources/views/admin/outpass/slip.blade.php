<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Gate Pass Slip - :name', ['name' => $outpass->student?->fullName()]) }}</title>
    <style>
        @page { size: 100mm 150mm; margin: 5mm; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; margin: 0; padding: 15px; font-size: 12px; line-height: 1.4; background: #fff; }
        .slip-box { border: 2px dashed #0284c7; padding: 16px; border-radius: 8px; max-width: 360px; margin: 0 auto; background: #f0f9ff; }
        .header { text-align: center; border-bottom: 2px solid #0284c7; padding-bottom: 8px; margin-bottom: 12px; }
        .school-name { font-size: 15px; font-weight: 800; color: #0369a1; text-transform: uppercase; margin: 0; }
        .pass-badge { display: inline-block; background: #0284c7; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 4px; margin-top: 5px; text-transform: uppercase; }
        .meta-row { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 6px; font-size: 11px; }
        .meta-label { color: #64748b; font-weight: 500; }
        .meta-val { font-weight: 700; color: #0f172a; text-align: right; }
        .reason-box { background: #fff; border: 1px solid #bae6fd; border-radius: 4px; padding: 8px; margin: 10px 0; font-size: 11px; }
        .qr-center { text-align: center; margin: 12px 0; }
        .footer-signs { display: flex; justify-content: space-between; margin-top: 25px; font-size: 10px; color: #64748b; text-align: center; }
        .sign-line { border-top: 1px solid #94a3b8; width: 45%; padding-top: 4px; font-weight: 600; }
        .no-print { text-align: center; margin-bottom: 15px; }
        .btn { background: #0284c7; color: #fff; border: none; padding: 6px 14px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button data-print class="btn">{{ __('Print Gate Slip') }}</button>
    </div>

    <div class="slip-box">
        <div class="header">
            <h1 class="school-name">{{ current_school()?->name ?? __('School Name') }}</h1>
            <div style="font-size: 10px; color: #64748b;">{{ __('CAMPUS SECURITY • GATE PASS SLIP') }}</div>
            <div class="pass-badge">{{ ['day_outpass' => __('Day outpass'), 'homepass' => __('Homepass'), 'medical' => __('Medical'), 'emergency' => __('Emergency')][$outpass->pass_type] ?? str_replace('_', ' ', $outpass->pass_type) }}</div>
        </div>

        <div class="meta-row">
            <span class="meta-label">{{ __('Pass ID:') }}</span>
            <span class="meta-val">#GP-{{ str_pad((string)$outpass->id, 5, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">{{ __('Student Name:') }}</span>
            <span class="meta-val">{{ $outpass->student?->fullName() }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">{{ __('Admission No:') }}</span>
            <span class="meta-val font-mono">{{ $outpass->student?->admission_no }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">{{ __('Departure:') }}</span>
            <span class="meta-val font-mono">{{ \App\Support\NepaliDate::format($outpass->departure_at, withTime: true) }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">{{ __('Expected Return:') }}</span>
            <span class="meta-val font-mono" style="color: #dc2626;">{{ \App\Support\NepaliDate::format($outpass->expected_return_at, withTime: true) }}</span>
        </div>

        <div class="reason-box">
            <div style="font-weight: 700; color: #0369a1; margin-bottom: 2px;">{{ __('Reason / Purpose:') }}</div>
            <div>{{ $outpass->reason }}</div>
            @if ($outpass->guardian_name)
                <div style="margin-top: 4px; color: #64748b;">{{ __('Escort: :name (:phone)', ['name' => $outpass->guardian_name, 'phone' => $outpass->guardian_phone]) }}</div>
            @endif
        </div>

        <div class="qr-center">
            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(70)->margin(0)->generate('OUTPASS:'.$outpass->id.':'.$outpass->student?->admission_no) !!}
            <div style="font-size: 9px; color: #64748b; margin-top: 4px; font-family: monospace;">{{ __('Scan at Security Gate to verify') }}</div>
        </div>

        <div class="footer-signs">
            <div class="sign-line">{{ __('Warden / Authorized Sign') }}</div>
            <div class="sign-line">{{ __('Security Guard Exit Sign') }}</div>
        </div>
    </div>
<x-page-hooks />
</body>
</html>
