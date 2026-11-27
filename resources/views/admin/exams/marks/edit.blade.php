@extends('layouts.admin')

@section('title', __('Marks entry'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Marks entry')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Marks entry')" :description="__('Choose the exam, section and subject, then enter theory and practical marks. Leave a row blank if marks are not ready yet.')" />
    @include('admin.exams._nav')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        @foreach (['term' => [__('Exam'), $terms, $term?->id], 'section' => [__('Section'), $sections, $section?->id], 'subject' => [__('Subject'), $subjectOptions, $subject?->id]] as $name => [$label, $options, $current])
            <div>
                <label for="g-{{ $name }}" class="form-label">{{ $label }}</label>
                <select id="g-{{ $name }}" name="{{ $name }}" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($options as $id => $text)<option value="{{ $id }}" @selected($current === $id)>{{ $text }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
    </form>

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('An admin needs to mark an academic year as current first.') }}</x-admin.empty>
    @elseif (! $sections)
        <x-admin.empty :title="__('No subjects assigned to you')" icon="clipboard-document-check">{{ __('Ask an admin to assign you as a subject teacher for this year.') }}</x-admin.empty>
    @elseif (! ($term && $section && $subject))
        <p class="panel px-5 py-4 text-sm text-muted">{{ __('Pick an exam, a section and a subject to open the marks sheet.') }}</p>
    @elseif ($enrollments->isEmpty() && $subject->isElective())
        <x-admin.empty :title="__('Nobody in :section takes :subject yet', ['section' => $section->label(), 'subject' => $subject->name])" icon="identification">
            {{ __(':subject is an elective. An admin ticks the students who take it under Exams → Electives.', ['subject' => $subject->name]) }}
            @can('manage-exams') <a href="{{ route('admin.exams.electives.edit', ['section' => $section->id]) }}" class="text-link hover:underline">{{ __('Choose electives') }}</a>@endcan
        </x-admin.empty>
    @elseif ($enrollments->isEmpty())
        <x-admin.empty :title="__('No students in :section', ['section' => $section->label()])" icon="identification" />
    @else
        @php $locked = $term->isPublished(); $pr = $subject->hasPractical(); @endphp
        @if ($locked)
            <p class="mb-4 rounded-(--radius-control) bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __(':term results are published, so marks are locked. An admin can unpublish to make changes.', ['term' => $term->name]) }}</p>
        @endif
        @if ($subject->isElective())
            <p class="mb-4 text-sm text-muted">{{ __(':subject is an elective: only the :count students who take it are listed.', ['subject' => $subject->name, 'count' => $enrollments->count()]) }}</p>
        @endif
        @error('marks')<p class="form-error mb-4">{{ $message }}</p>@enderror

        <form method="POST" action="{{ route('admin.exams.marks.update') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf @method('PUT')
            <input type="hidden" name="term" value="{{ $term->id }}">
            <input type="hidden" name="section" value="{{ $section->id }}">
            <input type="hidden" name="subject" value="{{ $subject->id }}">

            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Roll') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Theory') }} <span class="font-normal">{{ __('(of :full, pass :pass)', ['full' => +$subject->theory_full_marks, 'pass' => +$subject->theory_pass_marks]) }}</span></th>
                        @if ($pr)<th class="px-4 py-3 font-medium">{{ __('Practical') }} <span class="font-normal">{{ __('(of :full, pass :pass)', ['full' => +$subject->practical_full_marks, 'pass' => +$subject->practical_pass_marks]) }}</span></th>@endif
                        <th class="px-4 py-3 font-medium">{{ __('Absent') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($enrollments as $e)
                    @php $m = $marks[$e->id] ?? null; $key = "marks.{$e->id}"; @endphp
                    <tr x-data="{ absent: {{ old("$key.absent", $m?->absent) ? 'true' : 'false' }} }">
                        <td class="px-4 py-2 tabular-nums text-muted">{{ $e->roll_no ?? '—' }}</td>
                        <td class="px-4 py-2 text-ink">{{ $e->student->fullName() }}</td>
                        <td class="px-4 py-2">
                            <label for="th-{{ $e->id }}" class="sr-only">{{ __('Theory marks for :student', ['student' => $e->student->fullName()]) }}</label>
                            <input id="th-{{ $e->id }}" name="marks[{{ $e->id }}][theory]" type="number" step="0.01" min="0" max="{{ $subject->theory_full_marks }}" inputmode="decimal"
                                   value="{{ old("$key.theory", $m && $m->theory !== null ? +$m->theory : '') }}" class="form-input w-24" @disabled($locked) x-bind:disabled="absent || {{ $locked ? 'true' : 'false' }}">
                            @error("$key.theory")<p class="form-error">{{ $message }}</p>@enderror
                        </td>
                        @if ($pr)
                            <td class="px-4 py-2">
                                <label for="pr-{{ $e->id }}" class="sr-only">{{ __('Practical marks for :student', ['student' => $e->student->fullName()]) }}</label>
                                <input id="pr-{{ $e->id }}" name="marks[{{ $e->id }}][practical]" type="number" step="0.01" min="0" max="{{ $subject->practical_full_marks }}" inputmode="decimal"
                                       value="{{ old("$key.practical", $m && $m->practical !== null ? +$m->practical : '') }}" class="form-input w-24" @disabled($locked) x-bind:disabled="absent || {{ $locked ? 'true' : 'false' }}">
                                @error("$key.practical")<p class="form-error">{{ $message }}</p>@enderror
                            </td>
                        @endif
                        <td class="px-4 py-2">
                            <input type="hidden" name="marks[{{ $e->id }}][absent]" value="0" @disabled($locked)>
                            <input type="checkbox" name="marks[{{ $e->id }}][absent]" value="1" x-model="absent" aria-label="{{ __(':student was absent', ['student' => $e->student->fullName()]) }}" @checked(old("$key.absent", $m?->absent)) @disabled($locked) class="size-4">
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>

            @unless ($locked)
                <x-admin.form-actions :cancel="route('admin.exams.index')" :submit="__('Save marks')" />
            @endunless
        </form>
    @endif
@endsection
