@extends('layouts.admin')

@section('title', 'Results')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Results']]" />@endsection

@section('content')
    @php $query = ['year' => $year?->id, 'term' => $termKey, 'section' => $section?->id]; @endphp
    <x-admin.page-header title="Results" description="NEB letter grades per subject, GPA weighted by credit hours, and rank within the section.">
        @if ($data)
            <a href="{{ route('admin.exams.results.export', $query) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> Export CSV</a>
            <a href="{{ route('admin.exams.results.marksheets', $query) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-printer class="size-4" aria-hidden="true" /> Print marksheets</a>
            <a href="{{ route('admin.exams.results.marksheets', [...$query, 'lang' => 'ne']) }}" target="_blank" class="btn btn-secondary" lang="ne">नेपालीमा</a>
        @endif
    </x-admin.page-header>
    @include('admin.exams._nav')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        @foreach (['year' => ['Year', $years, $year?->id], 'term' => ['Exam', $termOptions, $termKey], 'section' => ['Section', $sections, $section?->id]] as $name => [$label, $options, $current])
            <div>
                <label for="r-{{ $name }}" class="form-label">{{ $label }}</label>
                <select id="r-{{ $name }}" name="{{ $name }}" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                    <option value="">Choose…</option>
                    @foreach ($options as $id => $text)<option value="{{ $id }}" @selected((string) $current === (string) $id)>{{ $text }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <noscript><button class="btn btn-secondary">Show</button></noscript>
    </form>

    @if (! $data)
        <p class="panel px-5 py-4 text-sm text-muted">Pick an exam and a section to see results.</p>
    @elseif ($data['results']->isEmpty())
        <x-admin.empty title="No students in {{ $section->label() }}" icon="identification" />
    @else
        @if ($term && ! $term->isPublished())
            <p class="mb-4 rounded-(--radius-control) bg-slate-100 px-4 py-3 text-sm text-slate-800" role="status">Draft: {{ $term->name }} is not published yet. <a href="{{ route('admin.exams.terms.index', ['year' => $year->id]) }}" class="text-link hover:underline">Publish from Exam terms</a>.</p>
        @endif
        @if ($annual && ($data['terms'] ?? collect())->isEmpty())
            <p class="mb-4 rounded-(--radius-control) bg-amber-50 px-4 py-3 text-sm text-amber-900">No exam in this year has a weightage above 0, so there is no annual result.</p>
        @endif
        <div class="panel overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs text-muted">
                    <tr>
                        <th class="px-3 py-3 font-medium">Roll</th>
                        <th class="px-3 py-3 font-medium">Student</th>
                        @foreach ($data['subjects'] as $subject)<th class="px-3 py-3 font-medium" title="{{ $subject->name }}">{{ $subject->code ?: Str::limit($subject->name, 12) }}</th>@endforeach
                        <th class="px-3 py-3 font-medium">%</th>
                        <th class="px-3 py-3 font-medium">GPA</th>
                        <th class="px-3 py-3 font-medium">Rank</th>
                        <th class="px-3 py-3 font-medium"><span class="sr-only">Marksheet</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($data['results'] as $r)
                        <tr class="hover:bg-surface">
                            <td class="px-3 py-2 tabular-nums text-muted">{{ $r->enrollment->roll_no ?? '—' }}</td>
                            <td class="px-3 py-2 text-ink">{{ $r->enrollment->student->fullName() }} @unless ($r->complete)<span class="text-xs text-amber-700" title="Some marks are missing">(incomplete)</span>@endunless</td>
                            @foreach ($data['subjects'] as $subject)
                                @php $g = $r->subjects[$subject->id]['grade']->finalGrade; @endphp
                                <td @class(['px-3 py-2 font-medium', 'text-red-700' => $g->isNotGraded()])>{{ $g->letter }}</td>
                            @endforeach
                            <td class="px-3 py-2 tabular-nums">{{ number_format($r->percent(), 2) }}</td>
                            <td class="px-3 py-2 tabular-nums font-medium">{{ $r->gpa === null ? 'NG' : number_format($r->gpa, 2) }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $r->rank ?? '—' }}</td>
                            <td class="px-3 py-2 text-right"><a href="{{ route('admin.exams.results.marksheet', [$r->enrollment, 'term' => $termKey]) }}" target="_blank" class="text-link hover:underline">Marksheet</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
