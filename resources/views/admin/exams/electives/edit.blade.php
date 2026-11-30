@extends('layouts.admin')

@section('title', __('Elective subjects'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Electives')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Elective subjects')" :description="$year ? __('Tick the optional subjects each student takes (:year).', ['year' => $year->name]) : __('Tick the optional subjects each student takes.')">
        @if ($section && $subjects->isNotEmpty())
            <a href="{{ route('admin.exams.electives.export', $section) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
        @endif
    </x-admin.page-header>

    <form method="GET" class="toolbar">
        <label for="f-section" class="sr-only">{{ __('Section') }}</label>
        <select id="f-section" name="section" class="form-select w-full sm:w-64" data-auto-submit>
            <option value="">{{ __('Choose a section') }}</option>
            @foreach ($sections as $id => $label)<option value="{{ $id }}" @selected($section?->id === $id)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
    </form>

    @if ($errors->has('choices'))
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Nothing was saved') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">@foreach ($errors->get('choices') as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('import_errors'))
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Problems found') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">@foreach (session('import_errors') as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('Mark an academic year as current first.') }}</x-admin.empty>
    @elseif (! $section)
        <p class="card px-5 py-4 text-sm text-muted">{{ __('Pick a section to tick its students\' elective subjects.') }}</p>
    @elseif ($subjects->isEmpty())
        <x-admin.empty :title="__(':class has no elective subjects', ['class' => $section->schoolClass->label()])" :action="route('admin.exams.subjects.index', ['class' => $section->school_class_id])" :action-label="__('Manage subjects')" icon="book-open">
            {{ __('Every student takes every subject of the class. Make a subject "Elective" (for example Optional Mathematics) to choose who takes it.') }}
        </x-admin.empty>
    @elseif ($enrollments->isEmpty())
        <x-admin.empty :title="__('No students in :section', ['section' => $section->label()])" icon="identification" />
    @else
        @if ($missing)
            <p class="mb-4 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                {{ __(':count students still need an elective choice. Their results are withheld (no GPA or rank) until it is recorded.', ['count' => count($missing)]) }}
            </p>
        @endif

        @php $submitted = old('submitted') !== null; @endphp
        <form method="POST" action="{{ route('admin.exams.electives.update', $section) }}"
              x-data="{ saving: false, setAll(id, on) { this.$root.querySelectorAll(`input[data-subject='${id}']`).forEach(c => c.checked = on) } }" @submit="saving = true">
            @csrf @method('PUT')
            <input type="hidden" name="submitted" value="1">
            <x-admin.table :stack="false">
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium" rowspan="2">{{ __('Roll') }}</th>
                        <th class="px-4 py-3 font-medium" rowspan="2">{{ __('Student') }}</th>
                        @foreach ($subjects->groupBy(fn ($s) => $s->elective_group ?? '') as $group => $list)
                            <th class="border-l border-line-soft px-4 py-3 text-center font-medium" colspan="{{ $list->count() }}">
                                {{ $group !== '' ? __(':group · pick :picks', ['group' => $group, 'picks' => $groups[$group]['picks'] ?? 1]) : __('Other electives') }}
                            </th>
                        @endforeach
                        <th class="border-l border-line-soft px-4 py-3 font-medium" rowspan="2">{{ __('Status') }}</th>
                    </tr>
                    <tr>
                        @foreach ($subjects as $subject)
                            <th class="border-t border-l border-line-soft px-4 py-3 text-center font-medium">
                                <span class="block text-ink">{{ $subject->name }}</span>
                                <span class="mt-1 inline-flex gap-3 font-normal">
                                    <button type="button" class="link-action text-xs" @click="setAll({{ $subject->id }}, true)" aria-label="{{ __('Tick :subject for every student', ['subject' => $subject->name]) }}">{{ __('All') }}</button>
                                    <button type="button" class="link-action text-xs" @click="setAll({{ $subject->id }}, false)" aria-label="{{ __('Untick :subject for every student', ['subject' => $subject->name]) }}">{{ __('None') }}</button>
                                </span>
                            </th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @foreach ($enrollments as $e)
                    @php
                        $mine = $submitted ? collect(old("choices.{$e->id}", []))->map(fn ($v) => (int) $v)->all() : ($choices[$e->id] ?? []);
                    @endphp
                    <tr>
                        <td class="px-4 py-3 tabular-nums text-muted">{{ $e->roll_no ?? '—' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-ink">{{ $e->student->fullName() }} <span class="block text-xs text-muted">{{ $e->student->admission_no }}</span></td>
                        @foreach ($subjects as $subject)
                            <td class="border-l border-line-soft px-4 py-3 text-center">
                                <input type="checkbox" name="choices[{{ $e->id }}][]" value="{{ $subject->id }}" data-subject="{{ $subject->id }}" @checked(in_array($subject->id, $mine, true))
                                       aria-label="{{ __(':student takes :subject', ['student' => $e->student->fullName(), 'subject' => $subject->name]) }}" class="size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                            </td>
                        @endforeach
                        <td class="border-l border-line-soft px-4 py-3">
                            @if (isset($missing[$e->id]))
                                <span class="badge badge-warning">{{ __('Needs: :groups', ['groups' => collect($missing[$e->id])->map(fn ($n, $g) => $n > 1 ? "$g ($n)" : $g)->implode(', ')]) }}</span>
                            @else
                                <span class="badge badge-success">{{ __('OK') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <p class="form-help mt-3">{{ __('Marks entry, results and marksheets then use only the subjects each student takes.') }}</p>
            <x-admin.form-actions :cancel="route('admin.exams.index')" :submit="__('Save elective choices')" />
        </form>

        <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.exams.electives.import', $section) }}" enctype="multipart/form-data" class="card space-y-4 p-5">
                @csrf
                <div>
                    <h2 class="card-title">{{ __('Import from CSV') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Export this sheet, fill in "yes" under each subject a student takes, and upload it here. Students not in the file keep their choices. If any row has a problem, nothing is saved.') }}</p>
                </div>
                <div>
                    <label for="f-file" class="form-label">{{ __('CSV file') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="f-file" type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                    @error('file')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-secondary">{{ __('Check and import') }}</button>
            </form>
            @if ($hasPreviousYear)
                <form method="POST" action="{{ route('admin.exams.electives.copy-previous', $section) }}" class="card space-y-4 p-5">
                    @csrf
                    <div>
                        <h2 class="card-title">{{ __('Copy from last year') }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ __('For students here who have no choices yet: tick the electives they took last year, when this class has the same subject (same code or name). Promotion does this automatically.') }}</p>
                    </div>
                    <button type="submit" class="btn btn-secondary">{{ __('Copy last year\'s choices') }}</button>
                </form>
            @endif
        </div>
    @endif
@endsection
