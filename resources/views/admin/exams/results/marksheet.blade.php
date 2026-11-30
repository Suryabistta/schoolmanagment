{{-- Printable NEB-style grade sheet (one per page). ?lang=ne prints labels and digits in Nepali; dates in BS. --}}
@php
    $ne = $lang === 'ne';
    $t = fn (string $en, string $np) => $ne ? $np : $en;
    $n = fn ($v) => $ne ? strtr((string) $v, ['0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९']) : (string) $v;
    $fmt = fn (?float $v) => $v === null ? '—' : $n(rtrim(rtrim(number_format($v, 2), '0'), '.'));
    $date = $term?->result_on ?? now();
    $bsDate = \App\Support\NepaliDate::bs($date, 'j F Y', $ne ? 'np' : 'en');
    $title = $term ? ($ne && $term->name_np ? $term->name_np : $term->name) : $t('Annual examination', 'वार्षिक परीक्षा');
@endphp
<!doctype html>
<html lang="{{ $ne ? 'ne' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $t('Grade sheet', 'लब्धाङ्क पत्र') }} – {{ $section->label() }} – {{ $year->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Noto Sans", "Noto Sans Devanagari", system-ui, sans-serif; color: #111; margin: 0; background: #f3f4f6; font-size: 13px; }
        .sheet { background: #fff; max-width: 210mm; margin: 16px auto; padding: 14mm; page-break-after: always; }
        .sheet:last-child { page-break-after: auto; }
        h1 { font-size: 20px; margin: 0; text-align: center; }
        h2 { font-size: 15px; margin: 4px 0 12px; text-align: center; font-weight: 600; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 4px 6px; text-align: center; }
        td.l, th.l { text-align: left; }
        tfoot td { font-weight: 600; }
        .sign { display: flex; justify-content: space-between; margin-top: 48px; }
        .sign span { border-top: 1px solid #333; padding-top: 4px; min-width: 140px; text-align: center; }
        .scale { margin-top: 14px; font-size: 11px; }
        .toolbar { text-align: center; margin: 12px; }
        .withheld { font-weight: 600; border: 1px solid #333; padding: 4px 6px; }
        @media print { body { background: #fff; } .sheet { margin: 0; max-width: none; padding: 10mm; } .toolbar { display: none; } }
    </style>
</head>
<body>
<div class="toolbar"><button type="button" data-print>{{ $t('Print', 'प्रिन्ट गर्नुहोस्') }}</button></div>
@foreach ($results as $r)
    @php $student = $r->enrollment->student; @endphp
    <div class="sheet">
        <h1>{{ $school?->name }}</h1>
        <h2>{{ $t('Grade sheet', 'लब्धाङ्क पत्र') }} · {{ $title }} {{ $n($year->name) }}</h2>
        <div class="meta">
            <div>{{ $t('Name', 'नाम') }}: <strong>{{ $ne && $student->name_np ? $student->name_np : $student->fullName() }}</strong></div>
            <div>{{ $t('Admission no.', 'भर्ना नं.') }}: {{ $student->admission_no }}</div>
            <div>{{ $t('Class', 'कक्षा') }}: {{ $section->label() }}</div>
            <div>{{ $t('Roll no.', 'रोल नं.') }}: {{ $r->enrollment->roll_no === null ? '—' : $n($r->enrollment->roll_no) }}</div>
        </div>
        <table>
            <thead>
                <tr>
                    <th class="l" rowspan="2">{{ $t('Subject', 'विषय') }}</th>
                    <th rowspan="2">{{ $t('Credit hour', 'क्रेडिट आवर') }}</th>
                    <th colspan="2">{{ $t('Obtained grade', 'प्राप्त ग्रेड') }}</th>
                    <th rowspan="2">{{ $t('Final grade', 'अन्तिम ग्रेड') }}</th>
                    <th rowspan="2">{{ $t('Grade point', 'ग्रेड बिन्दु') }}</th>
                </tr>
                <tr><th>{{ $t('TH', 'सै.') }}</th><th>{{ $t('PR', 'प्र.') }}</th></tr>
            </thead>
            <tbody>
                @foreach ($subjects as $subject)
                    @continue (! $r->takes($subject->id))
                    @php $g = $r->subjects[$subject->id]['grade']; @endphp
                    <tr>
                        <td class="l">{{ $ne && $subject->name_np ? $subject->name_np : $subject->name }}</td>
                        <td>{{ $fmt($subject->credit_hours) }}</td>
                        <td>{{ $r->subjects[$subject->id]['absent'] ? $t('Abs', 'अनु.') : $g->theoryGrade->letter }}</td>
                        <td>{{ $g->practicalGrade?->letter ?? '—' }}</td>
                        <td>{{ $g->finalGrade->letter }}</td>
                        <td>{{ $n(number_format($g->point(), 1)) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td class="l" colspan="4">{{ $t('Grade point average (GPA)', 'ग्रेड बिन्दु औसत (जीपीए)') }}</td>
                    <td>{{ $r->isWithheld() ? '—' : $r->grade->letter }}</td>
                    <td>{{ $r->isWithheld() ? '—' : ($r->gpa === null ? 'NG' : $n(number_format($r->gpa, 2))) }}</td>
                </tr>
            </tfoot>
        </table>
        @if ($r->isWithheld())
            <p class="withheld">{{ $t('Result withheld: elective subject not chosen yet', 'नतिजा रोकिएको: ऐच्छिक विषय छनोट भइसकेको छैन') }} ({{ implode(', ', array_keys($r->missingElectives)) }}).</p>
        @endif
        <p>
            {{ $t('Percentage', 'प्रतिशत') }}: {{ $n(number_format($r->percent(), 2)) }}%
            @if ($r->rank) · {{ $t('Rank', 'स्थान') }}: {{ $n($r->rank) }} / {{ $n($count) }} @endif
            @unless ($r->isWithheld()) · {{ $t('Remark', 'कैफियत') }}: {{ $ne ? $r->grade->remarkNp : $r->grade->remark }} @endunless
        </p>
        <div class="sign">
            <span>{{ $t('Class teacher', 'कक्षा शिक्षक') }}</span>
            <span>{{ $t('Date', 'मिति') }}: {{ $bsDate ? ($ne ? $bsDate : $bsDate.' BS') : $date->format('Y-m-d') }}</span>
            <span>{{ $t('Principal', 'प्रधानाध्यापक') }}</span>
        </div>
        <div class="scale">
            {{ $t('Grading', 'ग्रेडिङ') }}:
            @foreach (config('exams.grades') as $g){{ $g['grade'] }} {{ $n($g['min']) }}%+ ({{ $n(number_format($g['point'], 1)) }})@if (! $loop->last), @endif @endforeach,
            NG &lt; {{ $n(collect(config('exams.grades'))->min('min')) }}%.
            {{ $t('TH = theory, PR = practical. A component below its pass marks is NG.', 'सै. = सैद्धान्तिक, प्र. = प्रयोगात्मक।') }}
        </div>
    </div>
@endforeach
<x-page-hooks />
</body>
</html>
