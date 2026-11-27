@extends('layouts.admin')

@section('title', __('Exam routine'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Exam routine')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Exam routine')" :description="__('When and where each paper is, per class. Parents and students see it in the app, with a countdown and admit cards, once you publish it.')" />
    @include('admin.exams._nav')

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('Mark an academic year as current first.') }}</x-admin.empty>
    @elseif ($terms->isEmpty())
        <x-admin.empty :title="__('No exam terms yet')" :action="route('admin.exams.terms.create')" :action-label="__('Add an exam term')" icon="calendar" />
    @else
        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            <label for="f-term" class="sr-only">{{ __('Exam') }}</label>
            <select id="f-term" name="term" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                @foreach ($terms as $t)<option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>@endforeach
            </select>
            <label for="f-class" class="sr-only">{{ __('Class') }}</label>
            <select id="f-class" name="class" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                <option value="">{{ __('Choose a class') }}</option>
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class?->id === $c->id)>{{ $c->label() }}</option>@endforeach
            </select>
            <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
        </form>

        @if ($term)
            <div class="panel mb-4 flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                <p class="text-sm">
                    @if ($term->routinePublished())
                        <span class="badge bg-emerald-50 text-emerald-800">{{ __('Published') }}</span> {{ __('Parents can see the :term routine and admit cards.', ['term' => $term->name]) }}
                    @else
                        <span class="badge bg-slate-100 text-slate-700">{{ __('Draft') }}</span> {{ __('Only staff can see the :term routine.', ['term' => $term->name]) }}
                    @endif
                </p>
                <form method="POST" action="{{ route($term->routinePublished() ? 'admin.exams.routine.unpublish' : 'admin.exams.routine.publish', $term) }}">
                    @csrf @if ($term->routinePublished()) @method('DELETE') @endif
                    <button class="btn {{ $term->routinePublished() ? 'btn-secondary' : 'btn-primary' }}">{{ $term->routinePublished() ? __('Unpublish') : __('Publish routine') }}</button>
                </form>
            </div>
        @endif

        @if ($term && $class && $subjects->isEmpty())
            <x-admin.empty :title="__('No subjects for :class', ['class' => $class->label()])" :action="route('admin.exams.subjects.create', ['class' => $class->id])" :action-label="__('Add subjects')" icon="book-open" />
        @elseif ($term && $class)
            <form method="POST" action="{{ route('admin.exams.routine.update', [$term, $class]) }}" x-data="{ saving: false }" @submit="saving = true">
                @csrf @method('PUT')
                <x-admin.table>
                    <x-slot:head>
                        <tr>@foreach ([__('Subject'), __('Date'), __('Starts'), __('Ends'), __('Room')] as $h)<th class="px-4 py-3 font-medium">{{ $h }}</th>@endforeach</tr>
                    </x-slot:head>
                        @foreach ($subjects as $subject)
                            @php($r = $rows[$subject->id] ?? null)
                            <tr>
                                <td class="px-4 py-2 font-medium text-ink">{{ $subject->name }}</td>
                                <td class="px-4 py-2">
                                    <x-admin.date-field name="rows[{{ $subject->id }}][date]" :label="__(':subject date', ['subject' => $subject->name])" :value="$r?->exam_date" layout="bare" />
                                    @error("rows.{$subject->id}.date_bs")<p class="form-error">{{ $message }}</p>@enderror</td>
                                <td class="px-4 py-2"><input type="time" name="rows[{{ $subject->id }}][starts_at]" value="{{ old("rows.{$subject->id}.starts_at", $r?->startTime()) }}" class="form-input" aria-label="{{ __(':subject start', ['subject' => $subject->name]) }}"></td>
                                <td class="px-4 py-2"><input type="time" name="rows[{{ $subject->id }}][ends_at]" value="{{ old("rows.{$subject->id}.ends_at", $r?->endTime()) }}" class="form-input" aria-label="{{ __(':subject end', ['subject' => $subject->name]) }}">
                                    @error("rows.{$subject->id}.ends_at")<p class="form-error">{{ $message }}</p>@enderror</td>
                                <td class="px-4 py-2"><input type="text" name="rows[{{ $subject->id }}][room]" value="{{ old("rows.{$subject->id}.room", $r?->room) }}" maxlength="50" class="form-input w-24" aria-label="{{ __(':subject room', ['subject' => $subject->name]) }}"></td>
                            </tr>
                        @endforeach
                </x-admin.table>
                <p class="form-help mt-2">{{ __('Leave a subject\'s date empty if it has no paper in this exam.') }}</p>
                <x-admin.form-actions :cancel="route('admin.exams.index')" :submit="__('Save routine')" />
            </form>

            @if ($rows->isNotEmpty())
                <div class="panel mt-6 px-5 py-4">
                    <h2 class="font-semibold text-ink">{{ __('Admit cards') }}</h2>
                    <p class="text-sm text-muted">{{ __('Two per A4 page with the routine and a QR that verifies the student.') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($class->sections as $section)
                            <a href="{{ route('admin.exams.routine.admit-cards', [$term, $section]) }}" class="btn btn-secondary" target="_blank">{{ __('Print :class – :section', ['class' => $class->label(), 'section' => $section->name]) }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    @endif
@endsection
