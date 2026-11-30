{{-- summary.html in "Download this student's data" (StudentDataExporter): a standalone page, readable offline in any browser. --}}
@php
    $value = fn ($v) => is_bool($v) ? ($v ? __('Yes') : __('No')) : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) ($v ?? '—'));
    $sections = [
        'certificates' => __('Certificates'),
        'library' => __('Library'),
        'transport' => __('Transport'),
        'hostel' => __('Hostel'),
        'gate_passes' => __('Gate passes'),
        'leave_requests' => __('Leave requests'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Data held about :name', ['name' => $student->fullName()]) }}</title>
    <style>
        body { margin: 0 auto; max-width: 60rem; padding: 1.5rem 1rem 3rem; font-family: system-ui, "Noto Sans Devanagari", sans-serif; color: #1e293b; line-height: 1.5; background: #fff; }
        h1 { color: #15365b; margin-bottom: .25rem; }
        h2 { color: #15365b; margin-top: 2rem; border-bottom: 1px solid #e2e8f0; padding-bottom: .25rem; font-size: 1.15rem; }
        p.meta { color: #475569; margin-top: 0; }
        table { border-collapse: collapse; width: 100%; font-size: .875rem; margin-top: .5rem; }
        th, td { border: 1px solid #e2e8f0; padding: .35rem .5rem; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-weight: 600; }
        dl { display: grid; grid-template-columns: max-content 1fr; gap: .25rem 1rem; font-size: .9rem; }
        dt { color: #475569; }
        .muted { color: #64748b; font-size: .875rem; }
        .scroll { overflow-x: auto; }
    </style>
</head>
<body>
    <h1>{{ $student->fullName() }}</h1>
    <p class="meta">{{ __('Admission no. :number', ['number' => $student->admission_no]) }} · {{ $data['school']['name'] }} · {{ __('Made on :date', ['date' => \App\Support\NepaliDate::format(now(), withTime: true)]) }}</p>
    <p class="muted">{{ __('Everything the school holds about this student. The same data is in data.json for other software. App PINs and sign-in tokens are not included.') }}</p>

    <h2>{{ __('Profile') }}</h2>
    <dl>
        @foreach ($data['student'] as $key => $v)
            <dt>{{ \Illuminate\Support\Str::headline($key) }}</dt><dd>{{ $value($v) }}</dd>
        @endforeach
    </dl>

    <h2>{{ __('Guardians') }}</h2>
    @forelse ($data['guardians'] as $g)
        <p>{{ $g['name'] }} ({{ $g['relation'] }}{{ $g['is_primary'] ? ', '.__('primary') : '' }}) · {{ $g['phone'] }}{{ $g['email'] ? ' · '.$g['email'] : '' }}{{ $g['occupation'] ? ' · '.$g['occupation'] : '' }}</p>
    @empty
        <p class="muted">{{ __('None.') }}</p>
    @endforelse

    <h2>{{ __('Class history') }}</h2>
    <div class="scroll"><table>
        <tr><th>{{ __('Year') }}</th><th>{{ __('Class') }}</th><th>{{ __('Section') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Optional subjects') }}</th></tr>
        @forelse ($data['enrollments'] as $e)
            <tr><td>{{ $e['academic_year'] }}</td><td>{{ $e['class'] }}</td><td>{{ $e['section'] }}</td><td>{{ $e['roll_no'] ?? '—' }}</td><td>{{ implode(', ', $e['electives']) ?: '—' }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('None.') }}</td></tr>
        @endforelse
    </table></div>

    <h2>{{ __('Attendance') }}</h2>
    @php($byStatus = collect($data['attendance'])->countBy('status'))
    <p>{{ $byStatus->isEmpty() ? __('No attendance recorded.') : $byStatus->map(fn ($n, $status) => \Illuminate\Support\Str::headline((string) $status).': '.$n)->join(' · ') }}</p>
    @if ($data['attendance'])
        <div class="scroll"><table>
            <tr><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th>{{ __('Remark') }}</th></tr>
            @foreach ($data['attendance'] as $a)
                <tr><td>{{ $a['date'] }}</td><td>{{ $a['status'] }}</td><td>{{ $a['remark'] ?? '' }}</td></tr>
            @endforeach
        </table></div>
    @endif

    <h2>{{ __('Marks') }}</h2>
    <div class="scroll"><table>
        <tr><th>{{ __('Year') }}</th><th>{{ __('Exam') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Theory') }}</th><th>{{ __('Practical') }}</th></tr>
        @forelse ($data['marks'] as $m)
            <tr><td>{{ $m['academic_year'] }}</td><td>{{ $m['exam'] }}</td><td>{{ $m['subject'] }}</td><td>{{ $m['absent'] ? __('Absent') : ($m['theory'] ?? '—') }}</td><td>{{ $m['practical'] ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('None.') }}</td></tr>
        @endforelse
    </table></div>

    <h2>{{ __('Fees') }}</h2>
    <p class="muted">{{ __('Amounts in rupees.') }}</p>
    <div class="scroll"><table>
        <tr><th>{{ __('Invoice') }}</th><th>{{ __('Issued') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th></tr>
        @forelse ($data['fees']['invoices'] as $i)
            <tr><td>{{ $i['invoice_no'] ?? $i['charge_no'] ?? $i['id'] }}</td><td>{{ $i['issued_on'] ?? '' }}</td><td>{{ \App\Services\Fees\Money::format((int) ($i['amount'] ?? 0)) }}</td><td>{{ \App\Services\Fees\Money::format((int) ($i['paid'] ?? 0)) }}</td><td>{{ $value($i['status'] ?? null) }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('None.') }}</td></tr>
        @endforelse
    </table></div>
    <div class="scroll"><table>
        <tr><th>{{ __('Receipt') }}</th><th>{{ __('Paid on') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Method') }}</th><th>{{ __('Status') }}</th></tr>
        @forelse ($data['fees']['receipts'] as $p)
            <tr><td>{{ $p['receipt_no'] ?? $p['id'] }}</td><td>{{ $p['paid_on'] ?? '' }}</td><td>{{ \App\Services\Fees\Money::format((int) ($p['amount'] ?? 0)) }}</td><td>{{ $value($p['method'] ?? null) }}</td><td>{{ $value($p['status'] ?? null) }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('No receipts.') }}</td></tr>
        @endforelse
    </table></div>

    @foreach ($sections as $key => $title)
        <h2>{{ $title }}</h2>
        @if (empty($data[$key]))
            <p class="muted">{{ __('None.') }}</p>
        @else
            @php($columns = array_keys($data[$key][0]))
            <div class="scroll"><table>
                <tr>@foreach ($columns as $column)<th>{{ \Illuminate\Support\Str::headline($column) }}</th>@endforeach</tr>
                @foreach ($data[$key] as $row)
                    <tr>@foreach ($columns as $column)<td>{{ $value($row[$column] ?? null) }}</td>@endforeach</tr>
                @endforeach
            </table></div>
        @endif
    @endforeach

    <h2>{{ __('Messages') }}</h2>
    @forelse ($data['messages'] as $c)
        <p><strong>{{ $c['guardian'] }} ↔ {{ $c['teacher'] }}</strong></p>
        <div class="scroll"><table>
            @foreach ($c['messages'] as $m)
                <tr><td>{{ $m['sent_at'] }}</td><td>{{ $m['sender'] }}</td><td>{{ $m['body'] }}@if ($m['photo_file']) <span class="muted">({{ $m['photo_file'] }})</span>@endif</td></tr>
            @endforeach
        </table></div>
    @empty
        <p class="muted">{{ __('None.') }}</p>
    @endforelse
</body>
</html>
