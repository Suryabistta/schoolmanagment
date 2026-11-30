<html>
<head>
<style>
    body { font-family: freesans; font-size: 9.5pt; color: #111827; }
    .card { border: 1.5px solid {{ setting('color_primary', '#1d4ed8') }}; padding: 10px 12px; margin-bottom: 14px; page-break-inside: avoid; }
    .head { text-align: center; border-bottom: 1px solid #d1d5db; padding-bottom: 5px; margin-bottom: 7px; }
    .school { font-size: 13pt; font-weight: bold; color: {{ setting('color_primary', '#1d4ed8') }}; }
    .title { font-size: 10.5pt; font-weight: bold; letter-spacing: 1px; margin-top: 2px; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 1.5px 0; vertical-align: top; }
    .sched th, .sched td { border: 1px solid #d1d5db; padding: 3px 5px; font-size: 8.5pt; text-align: left; }
    .sched th { background: #f3f4f6; }
    .photo { width: 70px; height: 84px; border: 1px solid #d1d5db; text-align: center; color: #9ca3af; font-size: 8pt; }
    .muted { color: #6b7280; font-size: 8pt; }
    .sign td { padding-top: 22px; text-align: center; font-size: 8pt; }
    .sign div { border-top: 1px solid #111827; width: 70%; margin: 0 auto; padding-top: 2px; }
</style>
</head>
<body>
@foreach ($cards as $i => $card)
    @php($e = $card['enrollment'])
    @php($s = $e->student)
    <div class="card">
        <div class="head">
            <div class="school">{{ setting('school_name') ?: current_school()?->name }}</div>
            <div class="muted">{{ collect([setting('address'), setting('phone') ? __('Tel: :phone', ['phone' => setting('phone')]) : null])->filter()->implode(' · ') }}</div>
            <div class="title">{{ __('ADMIT CARD · :term', ['term' => mb_strtoupper($term->name)]) }}@if ($term->name_np) ({{ $term->name_np }})@endif</div>
        </div>
        <table class="info">
            <tr>
                <td style="width: 80px;">
                    @if ($photo = $s->photoDataUri())<img src="{{ $photo }}" class="photo">@else<div class="photo"><br><br>{{ __('Photo') }}</div>@endif
                </td>
                <td>
                    <b style="font-size: 11pt;">{{ $s->fullName() }}</b>@if ($s->name_np) ({{ $s->name_np }})@endif<br>
                    {{ __('Class:') }} <b>{{ $e->section->label() }}</b> &nbsp; {{ __('Roll no.:') }} <b>{{ $e->roll_no ?? '–' }}</b><br>
                    {{ __('Admission no.:') }} <b>{{ $s->admission_no }}</b>
                </td>
                <td style="width: 74px; text-align: right;">
                    <img src="data:image/svg+xml;base64,{{ base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)->generate($card['qr'])) }}" style="width: 70px; height: 70px;">
                </td>
            </tr>
        </table>
        @php($papers = $card['schedule'] ?? $schedule)
        @if ($papers->isNotEmpty())
            <table class="sched" style="margin-top: 6px;">
                <thead><tr><th>{{ __('Date (BS)') }}</th><th>{{ __('Day') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Time') }}</th><th>{{ __('Room') }}</th></tr></thead>
                <tbody>
                @foreach ($papers as $p)
                    <tr>
                        <td>{{ \App\Support\NepaliDate::bs($p->exam_date, 'Y-m-d') }}</td>
                        <td>{{ $p->exam_date->translatedFormat('D') }}</td>
                        <td>{{ $p->subject->name }}</td>
                        <td>{{ $p->startTime() }}–{{ $p->endTime() }}</td>
                        <td>{{ $p->room ?: '–' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted" style="margin: 5px 0 0;">{{ __('Bring this card to every exam. Arrive 15 minutes early. Phones and notes are not allowed in the hall.') }}</p>
        <table class="sign"><tr><td><div>{{ __('Class teacher') }}</div></td><td><div>{{ __('Exam coordinator') }}</div></td><td><div>{{ __('Principal') }}</div></td></tr></table>
    </div>
@endforeach
</body>
</html>
