@extends('layouts.admin')

@section('title', __('Subject teachers'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Subject teachers')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Subject teachers')" :description="($year ? __('Who teaches each subject in a section in :year.', ['year' => $year->name]) : __('Who teaches each subject in a section.')).' '.__('A teacher can enter marks only for these, once their staff record is linked to their sign-in account.')" />
    @include('admin.exams._nav')

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <label for="f-section" class="sr-only">{{ __('Section') }}</label>
        <select id="f-section" name="section" class="form-input w-full sm:w-64" onchange="this.form.submit()">
            <option value="">{{ __('Choose a section') }}</option>
            @foreach ($sections as $id => $label)<option value="{{ $id }}" @selected($section?->id === $id)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
    </form>

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('Mark an academic year as current first.') }}</x-admin.empty>
    @elseif ($section && $subjects->isEmpty())
        <x-admin.empty :title="__('No subjects for :class', ['class' => $section->schoolClass->label()])" :action="route('admin.exams.subjects.create', ['class' => $section->school_class_id])" :action-label="__('Add subjects')" icon="book-open" />
    @elseif ($section)
        <form method="POST" action="{{ route('admin.exams.assignments.update', $section) }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf @method('PUT')
            <div class="panel max-w-3xl divide-y divide-line">
                @foreach ($subjects as $subject)
                    <div class="grid items-center gap-2 px-5 py-3 sm:grid-cols-2">
                        <label for="t-{{ $subject->id }}" class="text-sm font-medium text-ink">{{ $subject->name }}</label>
                        <select id="t-{{ $subject->id }}" name="teachers[{{ $subject->id }}]" class="form-input">
                            <option value="">{{ __('Not assigned') }}</option>
                            @foreach ($staff as $id => $name)<option value="{{ $id }}" @selected(($assigned[$subject->id] ?? null) === $id)>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <x-admin.form-actions :cancel="route('admin.exams.index')" :submit="__('Save subject teachers')" />
        </form>
    @endif
@endsection
