@extends('layouts.admin')

@section('title', 'Subject teachers')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Subject teachers']]" />@endsection

@section('content')
    <x-admin.page-header title="Subject teachers" :description="'Who teaches each subject in a section'.($year ? ' in '.$year->name : '').'. A teacher can enter marks only for these, once their staff record is linked to their sign-in account.'" />
    @include('admin.exams._nav')

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <label for="f-section" class="sr-only">Section</label>
        <select id="f-section" name="section" class="form-input w-full sm:w-64" onchange="this.form.submit()">
            <option value="">Choose a section</option>
            @foreach ($sections as $id => $label)<option value="{{ $id }}" @selected($section?->id === $id)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-secondary">Show</button></noscript>
    </form>

    @if (! $year)
        <x-admin.empty title="No current academic year" icon="calendar">Mark an academic year as current first.</x-admin.empty>
    @elseif ($section && $subjects->isEmpty())
        <x-admin.empty title="No subjects for {{ $section->schoolClass->label() }}" :action="route('admin.exams.subjects.create', ['class' => $section->school_class_id])" action-label="Add subjects" icon="book-open" />
    @elseif ($section)
        <form method="POST" action="{{ route('admin.exams.assignments.update', $section) }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf @method('PUT')
            <div class="panel max-w-3xl divide-y divide-line">
                @foreach ($subjects as $subject)
                    <div class="grid items-center gap-2 px-5 py-3 sm:grid-cols-2">
                        <label for="t-{{ $subject->id }}" class="text-sm font-medium text-ink">{{ $subject->name }}</label>
                        <select id="t-{{ $subject->id }}" name="teachers[{{ $subject->id }}]" class="form-input">
                            <option value="">Not assigned</option>
                            @foreach ($staff as $id => $name)<option value="{{ $id }}" @selected(($assigned[$subject->id] ?? null) === $id)>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <x-admin.form-actions :cancel="route('admin.exams.index')" submit="Save subject teachers" />
        </form>
    @endif
@endsection
