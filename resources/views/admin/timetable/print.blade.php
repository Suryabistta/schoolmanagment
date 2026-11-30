<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $type === 'teacher' ? __(':name - Routine', ['name' => $teacher->name]) : __(':class (:section) - Routine', ['class' => $section->schoolClass->name, 'section' => $section->name]) }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        body {
            background: #fff;
            color: #1e293b;
            padding: 15px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .school-name {
            font-size: 20px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }
        .routine-title {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            margin-top: 3px;
        }
        .meta-info {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #334155;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: center;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
            color: #0f172a;
        }
        .period-header {
            background: #f8fafc;
            font-weight: 700;
            width: 100px;
        }
        .period-time {
            font-size: 9px;
            color: #64748b;
            font-weight: normal;
        }
        .subject-cell {
            font-weight: 700;
            font-size: 11px;
            color: #0f172a;
        }
        .teacher-cell {
            font-size: 10px;
            color: #475569;
            margin-top: 2px;
        }
        .room-cell {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }
        .break-row {
            background: #fef3c7;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #92400e;
        }
        .free-period {
            color: #94a3b8;
            font-size: 10px;
        }
        .footer {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            padding-top: 15px;
        }
        .sign-line {
            width: 160px;
            border-top: 1px solid #94a3b8;
            text-align: center;
            padding-top: 4px;
        }
        .toolbar {
            margin-bottom: 15px;
            text-align: right;
        }
        .print-button {
            padding: 8px 16px;
            background: #15365b;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
        }
        .print-button:hover {
            background: #0f2742;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print toolbar">
        <button type="button" data-print class="print-button">{{ __('Print Routine') }}</button>
    </div>

    <div class="header">
        <div class="school-name">{{ current_school()?->name ?? __('School Academic Schedule') }}</div>
        <div class="routine-title">
            @if ($type === 'teacher')
                {{ __('TEACHER TIMETABLE & CLASS ALLOCATION') }}
            @else
                {{ __('WEEKLY CLASS ROUTINE (SUNDAY - FRIDAY)') }}
            @endif
        </div>
    </div>

    <div class="meta-info">
        <div>
            @if ($type === 'teacher')
                {{ __('Teacher:') }} <strong>{{ $teacher->name }}</strong> ({{ $teacher->designation ?? __('Teacher') }})
            @else
                {{ __('Class:') }} <strong>{{ $section->schoolClass->name }}</strong> &nbsp;|&nbsp; {{ __('Section:') }} <strong>{{ $section->name }}</strong>
            @endif
        </div>
        <div>
            {{ __('Academic Year:') }} <strong>{{ $year?->name ?? __('Current') }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="period-header">{{ __('Period / Time') }}</th>
                @foreach ($days as $dayNum => $dayInfo)
                    <th>
                        {{ __($dayInfo['en']) }}@unless (app()->isLocale('ne'))<br>
                        <span style="font-size: 9px; font-weight: normal; color: #64748b;">{{ $dayInfo['np'] }}</span>@endunless
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($periods as $p)
                @php $pNum = $p['period']; @endphp
                <tr>
                    <td class="period-header">
                        {{ __('Period :number', ['number' => $pNum]) }}<br>
                        <span class="period-time">{{ $p['starts_at'] }} - {{ $p['ends_at'] }}</span>
                    </td>
                    @foreach ($days as $dayNum => $dayInfo)
                        @php $slot = $grid->get("{$dayNum}_{$pNum}"); @endphp
                        <td>
                            @if ($slot)
                                @if ($type === 'teacher')
                                    <div class="subject-cell">{{ __(':class (Sec :section)', ['class' => $slot->schoolClass?->name, 'section' => $slot->section?->name]) }}</div>
                                    <div class="teacher-cell">{{ $slot->subject?->name ?? __('Class') }}</div>
                                    @if ($slot->room_no)
                                        <div class="room-cell">{{ __('Room:') }} {{ $slot->room_no }}</div>
                                    @endif
                                @else
                                    <div class="subject-cell">{{ $slot->subject?->name ?? __('Class') }}</div>
                                    @if ($slot->teacher)
                                        <div class="teacher-cell">{{ $slot->teacher->name }}</div>
                                    @endif
                                    @if ($slot->room_no)
                                        <div class="room-cell">{{ __('Room:') }} {{ $slot->room_no }}</div>
                                    @endif
                                @endif
                            @else
                                <span class="free-period">—</span>
                            @endif
                        </td>
                    @endforeach
                </tr>

                @if ($pNum === 4)
                    <tr class="break-row">
                        <td>13:00 - 13:45</td>
                        <td colspan="6">🍴 {{ __('TIFFIN / LUNCH BREAK (टिफिन ब्रेक)') }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <div class="sign-line">{{ __('Class Teacher') }}</div>
        <div class="sign-line">{{ __('Timetable Coordinator') }}</div>
        <div class="sign-line">{{ __('Principal / Headmaster') }}</div>
    </div>
<x-page-hooks />
</body>
</html>
