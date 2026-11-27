@extends('pdf.layout')
@section('title', 'PROGRESS REPORT · '.mb_strtoupper($term->name))
@section('content')
    <table class="info">
        <tr><td><b>Student</b> {{ $student->fullName() }} @if ($student->name_np)({{ $student->name_np }})@endif</td><td class="right"><b>Academic year</b> {{ $enrollment->academicYear?->name }}</td></tr>
        <tr><td><b>Class</b> {{ $enrollment->section?->schoolClass?->name }} – {{ $enrollment->section?->name }}</td><td class="right"><b>Roll no.</b> {{ $enrollment->roll_no ?? '–' }} · <b>Admission no.</b> {{ $student->admission_no }}</td></tr>
    </table>
    <br>
    <table>
        <thead><tr><th>Subject</th><th class="right">Credit hours</th><th class="right">Theory</th><th class="right">Practical</th><th class="right">Grade</th><th class="right">Grade point</th></tr></thead>
        <tbody>
            @foreach ($subjects as $subject)
                @continue (! $result->takes($subject->id))
                @php($row = $result->subjects[$subject->id])
                <tr>
                    <td>{{ $subject->name }}@if ($subject->name_np) <span class="muted">{{ $subject->name_np }}</span>@endif</td>
                    <td class="right">{{ rtrim(rtrim(number_format($subject->credit_hours, 2), '0'), '.') }}</td>
                    <td class="right">{{ $row && $row['absent'] ? 'Abs' : ($row ? $row['theory'].' / '.rtrim(rtrim(number_format($subject->theory_full_marks, 2), '0'), '.') : '–') }}</td>
                    <td class="right">{{ $row && $row['practical'] !== null ? $row['practical'].' / '.rtrim(rtrim(number_format($subject->practical_full_marks, 2), '0'), '.') : '–' }}</td>
                    <td class="right">{{ $row ? $row['grade']->finalGrade->letter : '–' }}</td>
                    <td class="right">{{ $row ? number_format($row['grade']->point(), 1) : '–' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="4">GPA {{ $result->gpa !== null ? number_format($result->gpa, 2) : '–' }} · {{ $result->percent() }}% @if ($result->rank) · Rank {{ $result->rank }}@endif</td>
                <td class="right">{{ $result->isWithheld() ? '–' : $result->grade->letter }}</td>
                <td class="right">{{ $result->isWithheld() ? 'Withheld' : $result->grade->remark }}</td>
            </tr>
        </tbody>
    </table>
    @if ($result->isWithheld())
        <p><b>Result withheld: elective subject not chosen yet ({{ implode(', ', array_keys($result->missingElectives)) }}).</b></p>
    @endif
    <p class="muted">Grading as per the National Examinations Board (NEB) letter-grading system.</p>
    <table class="sign"><tr><td><div>Class teacher</div></td><td><div>Parent</div></td><td><div>Principal</div></td></tr></table>
@endsection
