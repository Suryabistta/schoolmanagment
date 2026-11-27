@extends('layouts.admin')

@section('title', __('Results'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Results')]]" />@endsection

@section('content')
    @php $query = ['year' => $year?->id, 'term' => $termKey, 'section' => $section?->id]; @endphp
    <x-admin.page-header :title="__('Results')" :description="__('NEB letter grades per subject, GPA weighted by credit hours, and rank within the section.')">
        @if ($data)
            <x-slot:more>
                <a href="{{ route('admin.exams.results.marksheets', [...$query, 'lang' => 'ne']) }}" target="_blank" class="menu-item"><x-heroicon-o-printer class="size-4" aria-hidden="true" /> {{ __('Print marksheets in Nepali') }}</a>
                <a href="{{ route('admin.exams.results.export', $query) }}" class="menu-item"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
            </x-slot:more>
            <a href="{{ route('admin.exams.results.marksheets', $query) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-printer class="size-4" aria-hidden="true" /> {{ __('Print marksheets') }}</a>
        @endif
    </x-admin.page-header>

    <form method="GET" class="toolbar">
        @foreach (['year' => [__('Year'), __('Choose a year'), $years, $year?->id], 'term' => [__('Exam'), __('Choose an exam'), $termOptions, $termKey], 'section' => [__('Section'), __('Choose a section'), $sections, $section?->id]] as $name => [$label, $placeholder, $options, $current])
            <label for="r-{{ $name }}" class="sr-only">{{ $label }}</label>
            <select id="r-{{ $name }}" name="{{ $name }}" class="form-select w-full sm:w-56" data-auto-submit>
                <option value="">{{ $placeholder }}</option>
                @foreach ($options as $id => $text)<option value="{{ $id }}" @selected((string) $current === (string) $id)>{{ $text }}</option>@endforeach
            </select>
        @endforeach
        <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
    </form>

    @if (! $data)
        <p class="card px-5 py-4 text-sm text-muted">{{ __('Pick an exam and a section to see results.') }}</p>
    @elseif ($data['results']->isEmpty())
        <x-admin.empty :title="__('No students in :section', ['section' => $section->label()])" icon="identification" />
    @else
        @if ($term && ! $term->isPublished())
            <p class="mb-4 rounded-(--radius-control) border border-line bg-surface px-4 py-3 text-sm text-ink" role="status">{{ __('Draft: :term is not published yet.', ['term' => $term->name]) }} <a href="{{ route('admin.exams.terms.index', ['year' => $year->id]) }}" class="link-action">{{ __('Publish from Exam terms') }}</a>.</p>
        @endif
        @if ($missing && $missing['total'] > 0)
            <div class="mb-4 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                <p class="font-medium">{{ __('Missing in :section: :count. Missing marks count as 0 (NG) until they are entered; absent students are not counted.', ['section' => $section->label(), 'count' => $missing['total']]) }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($missing['marks'] as $row)
                        <li>{{ __(':subject: :missing of :students students', ['subject' => $row['subject']->name, 'missing' => $row['missing'], 'students' => $row['students']]) }}
                            · <a href="{{ route('admin.exams.marks.edit', ['term' => $term->id, 'section' => $section->id, 'subject' => $row['subject']->id]) }}" class="link-action">{{ __('Enter marks') }}</a></li>
                    @endforeach
                    @foreach ($missing['electives'] as $row)
                        <li>{{ __(':group: :students students have not chosen yet', ['group' => $row['group'], 'students' => $row['students']]) }}
                            · <a href="{{ route('admin.exams.electives.edit', ['section' => $section->id]) }}" class="link-action">{{ __('Choose electives') }}</a></li>
                    @endforeach
                </ul>
            </div>
        @elseif ($missing)
            <p class="mb-4 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ __('All marks are in for :section.', ['section' => $section->label()]) }}</p>
        @endif
        @if ($annual && ($data['terms'] ?? collect())->isEmpty())
            <p class="mb-4 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ __('No exam in this year has a weightage above 0, so there is no annual result.') }}</p>
        @endif
        <x-admin.table :stack="false">
            <x-slot:head>
                <tr>
                    <th class="py-3 pr-3 pl-4 font-medium">{{ __('Roll') }}</th>
                    <th class="px-3 py-3 font-medium">{{ __('Student') }}</th>
                    @foreach ($data['subjects'] as $subject)
                        <th class="px-2 py-3 text-center font-medium" title="{{ $subject->name }}{{ $subject->isElective() ? ' ('.__('elective').')' : '' }}">{{ $subject->code ?: Str::limit($subject->name, 12) }}@if ($subject->isElective())<span class="text-muted">*</span>@endif
                            @if ($missingBySubject->has($subject->id))<span class="block font-normal text-amber-700">{{ __(':count missing', ['count' => $missingBySubject[$subject->id]]) }}</span>@endif
                        </th>
                    @endforeach
                    <th class="px-3 py-3 text-right font-medium">%</th>
                    <th class="px-3 py-3 text-right font-medium">GPA</th>
                    <th class="px-3 py-3 text-right font-medium">{{ __('Rank') }}</th>
                    <th class="py-3 pr-3 pl-2 font-medium"><span class="sr-only">{{ __('Marksheet') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($data['results'] as $r)
                <tr>
                    <td class="py-3 pr-3 pl-4 tabular-nums text-muted">{{ $r->enrollment->roll_no ?? '—' }}</td>
                    <td class="px-3 py-3 whitespace-nowrap text-ink">{{ $r->enrollment->student->fullName() }}
                        @if ($r->isWithheld())
                            <a href="{{ route('admin.exams.electives.edit', ['section' => $section->id]) }}" class="block text-xs text-amber-700 hover:underline">{{ __('Elective not chosen: :groups', ['groups' => implode(', ', array_keys($r->missingElectives))]) }}</a>
                        @elseif (! $r->complete)<span class="block text-xs text-amber-700" title="{{ __('Some marks are missing') }}">{{ __('(incomplete)') }}</span>@endif
                    </td>
                    @foreach ($data['subjects'] as $subject)
                        @if ($r->takes($subject->id))
                            @php $g = $r->subjects[$subject->id]['grade']->finalGrade; @endphp
                            <td @class(['px-2 py-3 text-center font-medium', 'text-red-700' => $g->isNotGraded()])>{{ $g->letter }}</td>
                        @else
                            <td class="px-2 py-3 text-center text-slate-300" title="{{ __('Does not take this subject') }}">·</td>
                        @endif
                    @endforeach
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($r->percent(), 2) }}</td>
                    <td class="px-3 py-3 text-right font-medium tabular-nums">{{ $r->isWithheld() ? __('Withheld') : ($r->gpa === null ? 'NG' : number_format($r->gpa, 2)) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ $r->rank ?? '—' }}</td>
                    <td class="py-1.5 pr-3 pl-2"><div class="flex justify-end"><a href="{{ route('admin.exams.results.marksheet', [$r->enrollment, 'term' => $termKey]) }}" target="_blank" class="btn-icon text-link" title="{{ __('Marksheet') }}" aria-label="{{ __('Marksheet') }}: {{ $r->enrollment->student->fullName() }}"><x-heroicon-o-document-text class="size-5" aria-hidden="true" /></a></div></td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($data['subjects']->contains(fn ($s) => $s->isElective()))
            <p class="mt-3 text-xs text-muted">{{ __('* Elective: graded only for the students who take it (· = does not take it).') }}</p>
        @endif
    @endif
@endsection
