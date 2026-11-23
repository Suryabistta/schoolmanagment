@extends('layouts.admin')

@section('title', 'Exam routine')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Exam routine']]" />@endsection

@section('content')
    <x-admin.page-header title="Exam routine" description="When and where each paper is, per class. Parents and students see it in the app, with a countdown and admit cards, once you publish it." />
    @include('admin.exams._nav')

    @if (! $year)
        <x-admin.empty title="No current academic year" icon="calendar">Mark an academic year as current first.</x-admin.empty>
    @elseif ($terms->isEmpty())
        <x-admin.empty title="No exam terms yet" :action="route('admin.exams.terms.create')" action-label="Add an exam term" icon="calendar" />
    @else
        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            <label for="f-term" class="sr-only">Exam</label>
            <select id="f-term" name="term" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                @foreach ($terms as $t)<option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>@endforeach
            </select>
            <label for="f-class" class="sr-only">Class</label>
            <select id="f-class" name="class" class="form-input w-full sm:w-56" onchange="this.form.submit()">
                <option value="">Choose a class</option>
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class?->id === $c->id)>{{ $c->label() }}</option>@endforeach
            </select>
            <noscript><button class="btn btn-secondary">Show</button></noscript>
        </form>

        @if ($term)
            <div class="panel mb-4 flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                <p class="text-sm">
                    @if ($term->routinePublished())
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Published</span> Parents can see the {{ $term->name }} routine and admit cards.
                    @else
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Draft</span> Only staff can see the {{ $term->name }} routine.
                    @endif
                </p>
                <form method="POST" action="{{ route($term->routinePublished() ? 'admin.exams.routine.unpublish' : 'admin.exams.routine.publish', $term) }}">
                    @csrf @if ($term->routinePublished()) @method('DELETE') @endif
                    <button class="btn {{ $term->routinePublished() ? 'btn-secondary' : 'btn-primary' }}">{{ $term->routinePublished() ? 'Unpublish' : 'Publish routine' }}</button>
                </form>
            </div>
        @endif

        @if ($term && $class && $subjects->isEmpty())
            <x-admin.empty title="No subjects for {{ $class->label() }}" :action="route('admin.exams.subjects.create', ['class' => $class->id])" action-label="Add subjects" icon="book-open" />
        @elseif ($term && $class)
            <form method="POST" action="{{ route('admin.exams.routine.update', [$term, $class]) }}" x-data="{ saving: false }" @submit="saving = true">
                @csrf @method('PUT')
                <x-admin.table>
                    <x-slot:head>
                        <tr>@foreach (['Subject', 'Date (AD)', 'or BS date', 'Starts', 'Ends', 'Room'] as $h)<th class="px-4 py-3 font-medium">{{ $h }}</th>@endforeach</tr>
                    </x-slot:head>
                        @foreach ($subjects as $subject)
                            @php($r = $rows[$subject->id] ?? null)
                            <tr>
                                <td class="px-4 py-2 font-medium text-ink">{{ $subject->name }}</td>
                                <td class="px-4 py-2"><input type="date" name="rows[{{ $subject->id }}][date]" value="{{ old("rows.{$subject->id}.date", $r?->exam_date?->format('Y-m-d')) }}" class="form-input" aria-label="{{ $subject->name }} date (AD)"></td>
                                <td class="px-4 py-2"><input type="text" name="rows[{{ $subject->id }}][date_bs]" value="{{ old("rows.{$subject->id}.date_bs") }}" placeholder="{{ $r ? \App\Support\NepaliDate::bs($r->exam_date, 'Y-m-d') : 'YYYY-MM-DD' }}" maxlength="10" class="form-input w-32" aria-label="{{ $subject->name }} date (BS)">
                                    @error("rows.{$subject->id}.date_bs")<p class="form-error">{{ $message }}</p>@enderror</td>
                                <td class="px-4 py-2"><input type="time" name="rows[{{ $subject->id }}][starts_at]" value="{{ old("rows.{$subject->id}.starts_at", $r?->startTime()) }}" class="form-input" aria-label="{{ $subject->name }} start"></td>
                                <td class="px-4 py-2"><input type="time" name="rows[{{ $subject->id }}][ends_at]" value="{{ old("rows.{$subject->id}.ends_at", $r?->endTime()) }}" class="form-input" aria-label="{{ $subject->name }} end">
                                    @error("rows.{$subject->id}.ends_at")<p class="form-error">{{ $message }}</p>@enderror</td>
                                <td class="px-4 py-2"><input type="text" name="rows[{{ $subject->id }}][room]" value="{{ old("rows.{$subject->id}.room", $r?->room) }}" maxlength="50" class="form-input w-24" aria-label="{{ $subject->name }} room"></td>
                            </tr>
                        @endforeach
                </x-admin.table>
                <p class="form-help mt-2">Leave a subject's date empty if it has no paper in this exam.</p>
                <x-admin.form-actions :cancel="route('admin.exams.index')" submit="Save routine" />
            </form>

            @if ($rows->isNotEmpty())
                <div class="panel mt-6 px-5 py-4">
                    <h2 class="font-semibold text-ink">Admit cards</h2>
                    <p class="text-sm text-muted">Two per A4 page with the routine and a QR that verifies the student.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($class->sections as $section)
                            <a href="{{ route('admin.exams.routine.admit-cards', [$term, $section]) }}" class="btn btn-secondary" target="_blank">Print {{ $class->label() }} – {{ $section->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    @endif
@endsection
