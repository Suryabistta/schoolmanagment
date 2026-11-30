@extends('layouts.admin')

@section('title', __('Subject teachers'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Subject teachers')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Subject teachers')" :description="$year ? __('Who teaches each subject in a section in :year.', ['year' => $year->name]) : __('Who teaches each subject in a section.')" />

    <form method="GET" class="toolbar">
        <label for="f-section" class="sr-only">{{ __('Section') }}</label>
        <select id="f-section" name="section" class="form-select w-full sm:w-64" data-auto-submit>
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
        <form method="POST" action="{{ route('admin.exams.assignments.update', $section) }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
            @csrf @method('PUT')
            <div class="card divide-y divide-line-soft">
                @foreach ($subjects as $subject)
                    <div class="grid grid-cols-1 items-center gap-2 px-5 py-3 sm:grid-cols-2 sm:gap-5">
                        <label for="t-{{ $subject->id }}" class="text-sm font-medium text-ink">{{ $subject->name }}</label>
                        <select id="t-{{ $subject->id }}" name="teachers[{{ $subject->id }}]" class="form-select w-full">
                            <option value="">{{ __('Not assigned') }}</option>
                            @foreach ($staff as $id => $name)<option value="{{ $id }}" @selected(($assigned[$subject->id] ?? null) === $id)>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <p class="form-help mt-3">{{ __('A teacher can enter marks only for these, once their staff record is linked to their sign-in account.') }}</p>
            <x-admin.form-actions :cancel="route('admin.exams.index')" :submit="__('Save subject teachers')" />
        </form>
    @endif
@endsection
