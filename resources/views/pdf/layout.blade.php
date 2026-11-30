<html>
<head>
<style>
    body { font-family: freesans; font-size: 10.5pt; color: #111827; }
    .head { text-align: center; border-bottom: 2px solid {{ setting('color_primary', '#1d4ed8') }}; padding-bottom: 8px; margin-bottom: 14px; }
    .school { font-size: 17pt; font-weight: bold; color: {{ setting('color_primary', '#1d4ed8') }}; }
    .muted { color: #6b7280; font-size: 9pt; }
    .title { margin-top: 6px; font-size: 12pt; font-weight: bold; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 5px 7px; border: 1px solid #d1d5db; text-align: left; }
    th { background: #f3f4f6; font-size: 9.5pt; }
    .right { text-align: right; }
    .info td { border: none; padding: 2px 0; }
    .total td { font-weight: bold; background: #f9fafb; }
    .sign { margin-top: 48px; }
    .sign td { border: none; text-align: center; width: 33%; padding-top: 30px; }
    .sign div { border-top: 1px solid #111827; width: 70%; margin: 0 auto; padding-top: 4px; }
</style>
</head>
<body>
    <div class="head">
        <div class="school">{{ setting('school_name') ?: current_school()?->name }}</div>
        @if (setting('school_name_np'))<div>{{ setting('school_name_np') }}</div>@endif
        <div class="muted">{{ collect([setting('address'), setting('phone') ? __('Tel: :phone', ['phone' => setting('phone')]) : null])->filter()->implode(' · ') }}</div>
        <div class="title">@yield('title')</div>
    </div>
    @yield('content')
    <p class="muted" style="margin-top: 24px;">{{ __('Generated on :date.', ['date' => \App\Support\NepaliDate::format(now(), 'both')]) }}</p>
</body>
</html>
