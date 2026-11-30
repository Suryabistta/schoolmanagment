@extends('layouts.admin')

@section('title', __('Edit Homework - :title', ['title' => $homework->title]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Homework'), 'url' => route('admin.homework.index')],
        ['label' => $homework->title, 'url' => route('admin.homework.show', $homework)],
        ['label' => __('Edit')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit: :title', ['title' => $homework->title])" :description="__(':class (Section :section)', ['class' => $homework->schoolClass->name, 'section' => $homework->section->name])" />

    @if ($errors->any())
        <div class="card mb-6 max-w-3xl border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Please correct the following:') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.homework.update', $homework) }}" enctype="multipart/form-data" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <div class="card space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="subject_id" class="form-label required">{{ __('Subject') }}</label>
                    <select name="subject_id" id="subject_id" class="form-select w-full" required>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}" @selected(old('subject_id', $homework->subject_id) == $sub->id)>
                                {{ $sub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="form-label required">{{ __('Status') }}</label>
                    <select name="status" id="status" class="form-select w-full" required>
                        <option value="assigned" @selected(old('status', $homework->status) === 'assigned')>{{ __('Assigned') }}</option>
                        <option value="reviewed" @selected(old('status', $homework->status) === 'reviewed')>{{ __('Reviewed') }}</option>
                        <option value="closed" @selected(old('status', $homework->status) === 'closed')>{{ __('Closed') }}</option>
                    </select>
                </div>

                <x-admin.date-field name="due_on_bs" id="due_on_bs" posts="bs" :label="__('Submission due date')" :value="$homework->due_on_bs" required />
            </div>

            <div>
                <label for="title" class="form-label required">{{ __('Title') }}</label>
                <input type="text" name="title" id="title" value="{{ old('title', $homework->title) }}" class="form-input" required>
            </div>

            <div>
                <label for="description" class="form-label required">{{ __('Instructions') }}</label>
                <textarea name="description" id="description" rows="5" class="form-textarea" required>{{ old('description', $homework->description) }}</textarea>
            </div>

            <div>
                <label for="attachment" class="form-label">{{ __('Replace attachment') }}</label>
                @if ($homework->attachment)
                    <p class="mb-2 text-sm text-muted">{{ __('Current file:') }} <a href="{{ $homework->attachmentUrl() }}" target="_blank" class="text-link hover:underline">{{ basename($homework->attachment) }}</a></p>
                @endif
                <input type="file" name="attachment" id="attachment" class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.homework.show', $homework)" :submit="__('Save changes')" />
    </form>
@endsection
