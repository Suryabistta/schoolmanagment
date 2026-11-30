<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Gate Pass Slip - :name', ['name' => $outpass->student?->fullName()]) }}</title>
    <x-brand-style :site="$site ?? []" />
    <style>
        @page { size: 100mm 150mm; margin: 5mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: #f3f5f8; color: #0f172a; font: 12px/1.45 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans Devanagari", sans-serif; }
        .toolbar { max-width: 360px; margin: 0 auto 16px; display: flex; justify-content: flex-end; }
        .btn { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 0 14px; border: 0; border-radius: 8px; background: var(--brand-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn:hover { filter: brightness(1.1); }
        .slip { max-width: 360px; margin: 0 auto; padding: 18px; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; }
        .header { text-align: center; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
        .school { margin: 0; font-size: 15px; font-weight: 700; color: var(--brand-primary); }
        .kicker { margin-top: 2px; font-size: 10px; letter-spacing: 0.04em; color: #64748b; }
        .type { display: inline-block; margin-top: 8px; padding: 2px 10px; border-radius: 999px; background: #eef2f7; color: var(--brand-primary); font-size: 11px; font-weight: 600; }
        .rows { margin: 0; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0; font-size: 11.5px; }
        .row dt { flex-shrink: 0; color: #64748b; }
        .row dd { margin: 0; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; }
        .row dd.due { color: #b91c1c; }
        .reason { margin: 12px 0; padding: 10px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 11.5px; }
        .reason-label { margin-bottom: 2px; font-weight: 600; color: #334155; }
        .escort { margin-top: 4px; color: #64748b; }
        .qr { margin: 14px 0 4px; text-align: center; }
        .qr-note { margin-top: 4px; font-size: 9.5px; color: #64748b; }
        .signs { display: flex; justify-content: space-between; gap: 16px; margin-top: 28px; font-size: 10px; color: #64748b; text-align: center; }
        .sign { flex: 1; padding-top: 4px; border-top: 1px solid #94a3b8; font-weight: 500; }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
            .slip { border-color: #94a3b8; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" data-print class="btn">{{ __('Print Gate Slip') }}</button>
    </div>

    <main class="slip">
        <div class="header">
            <h1 class="school">{{ current_school()?->name ?? __('School Name') }}</h1>
            <div class="kicker">{{ __('CAMPUS SECURITY • GATE PASS SLIP') }}</div>
            <div class="type">{{ ['day_outpass' => __('Day outpass'), 'homepass' => __('Homepass'), 'medical' => __('Medical'), 'emergency' => __('Emergency')][$outpass->pass_type] ?? str_replace('_', ' ', $outpass->pass_type) }}</div>
        </div>

        <dl class="rows">
            <div class="row"><dt>{{ __('Pass ID:') }}</dt><dd>#GP-{{ str_pad((string) $outpass->id, 5, '0', STR_PAD_LEFT) }}</dd></div>
            <div class="row"><dt>{{ __('Student Name:') }}</dt><dd>{{ $outpass->student?->fullName() }}</dd></div>
            <div class="row"><dt>{{ __('Admission No:') }}</dt><dd>{{ $outpass->student?->admission_no }}</dd></div>
            <div class="row"><dt>{{ __('Departure:') }}</dt><dd>{{ \App\Support\NepaliDate::format($outpass->departure_at, withTime: true) }}</dd></div>
            <div class="row"><dt>{{ __('Expected Return:') }}</dt><dd class="due">{{ \App\Support\NepaliDate::format($outpass->expected_return_at, withTime: true) }}</dd></div>
        </dl>

        <div class="reason">
            <div class="reason-label">{{ __('Reason / Purpose:') }}</div>
            <div>{{ $outpass->reason }}</div>
            @if ($outpass->guardian_name)
                <div class="escort">{{ __('Escort: :name (:phone)', ['name' => $outpass->guardian_name, 'phone' => $outpass->guardian_phone]) }}</div>
            @endif
        </div>

        <div class="qr">
            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(84)->margin(0)->generate('OUTPASS:'.$outpass->id.':'.$outpass->student?->admission_no) !!}
            <div class="qr-note">{{ __('Scan at Security Gate to verify') }}</div>
        </div>

        <div class="signs">
            <div class="sign">{{ __('Warden / Authorized Sign') }}</div>
            <div class="sign">{{ __('Security Guard Exit Sign') }}</div>
        </div>
    </main>
<x-page-hooks />
</body>
</html>
