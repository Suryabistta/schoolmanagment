@extends('pdf.layout')
@section('title', __('PROGRESS REPORT · :term', ['term' => mb_strtoupper($term->name)]))
@section('content')
    <table class="info">
        <tr><td><b>{{ __('Student') }}</b> {{ $student->fullName() }} @if ($student->name_np)({{ $student->name_np }})@endif</td><td class="right"><b>{{ __('Academic year') }}</b> {{ $enrollment->academicYear?->name }}</td></tr>
        <tr><td><b>{{ __('Class') }}</b> {{ $enrollment->section?->schoolClass?->name }} – {{ $enrollment->section?->name }}</td><td class="right"><b>{{ __('Roll no.') }}</b> {{ $enrollment->roll_no ?? '–' }} · <b>{{ __('Admission no.') }}</b> {{ $student->admission_no }}</td></tr>
    </table>
    <br>
    <table>
        <thead><tr><th>{{ __('Subject') }}</th><th class="right">{{ __('Credit hours') }}</th><th class="right">{{ __('Theory') }}</th><th class="right">{{ __('Practical') }}</th><th class="right">{{ __('Grade') }}</th><th class="right">{{ __('Grade point') }}</th></tr></thead>
        <tbody>
            @foreach ($subjects as $subject)
                @continue (! $result->takes($subject->id))
                @php($row = $result->subjects[$subject->id])
                <tr>
                    <td>{{ $subject->name }}@if ($subject->name_np) <span class="muted">{{ $subject->name_np }}</span>@endif</td>
                    <td class="right">{{ rtrim(rtrim(number_format($subject->credit_hours, 2), '0'), '.') }}</td>
                    <td class="right">{{ $row && $row['absent'] ? __('Abs') : ($row ? $row['theory'].' / '.rtrim(rtrim(number_format($subject->theory_full_marks, 2), '0'), '.') : '–') }}</td>
                    <td class="right">{{ $row && $row['practical'] !== null ? $row['practical'].' / '.rtrim(rtrim(number_format($subject->practical_full_marks, 2), '0'), '.') : '–' }}</td>
                    <td class="right">{{ $row ? $row['grade']->finalGrade->letter : '–' }}</td>
                    <td class="right">{{ $row ? number_format($row['grade']->point(), 1) : '–' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="4">GPA {{ $result->gpa !== null ? number_format($result->gpa, 2) : '–' }} · {{ $result->percent() }}% @if ($result->rank) · {{ __('Rank :rank', ['rank' => $result->rank]) }}@endif</td>
                <td class="right">{{ $result->isWithheld() ? '–' : $result->grade->letter }}</td>
                <td class="right">{{ $result->isWithheld() ? __('Withheld') : ((app()->isLocale('ne') ? $result->grade->remarkNp : '') ?: $result->grade->remark) }}</td>
            </tr>
        </tbody>
    </table>
    @if ($result->isWithheld())
        <p><b>{{ __('Result withheld: elective subject not chosen yet (:groups).', ['groups' => implode(', ', array_keys($result->missingElectives))]) }}</b></p>
    @endif
    <p class="muted">{{ __('Grading as per the National Examinations Board (NEB) letter-grading system.') }}</p>
    <table class="sign"><tr><td><div>{{ __('Class teacher') }}</div></td><td><div>{{ __('Parent') }}</div></td><td><div>{{ __('Principal') }}</div></td></tr></table>
@endsection
