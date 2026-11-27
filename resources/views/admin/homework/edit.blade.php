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
    <x-admin.page-header :title="__('Edit: :title', ['title' => $homework->title])" :description="__(':class (Section :section)', ['class' => $homework->schoolClass->name, 'section' => $homework->section->name])">
        <a href="{{ route('admin.homework.show', $homework) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please correct the following:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-3xl">
        <form method="POST" action="{{ route('admin.homework.update', $homework) }}" enctype="multipart/form-data" class="card p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-admin.date-field name="due_on_bs" id="due_on_bs" posts="bs" :label="__('Submission due date')" :value="$homework->due_on_bs" required />
            </div>

            <div>
                <label for="title" class="form-label required">{{ __('Homework Title') }}</label>
                <input type="text" name="title" id="title" value="{{ old('title', $homework->title) }}" class="form-input w-full" required>
            </div>

            <div>
                <label for="description" class="form-label required">{{ __('Instructions / Task Details') }}</label>
                <textarea name="description" id="description" rows="5" class="form-input w-full" required>{{ old('description', $homework->description) }}</textarea>
            </div>

            <div>
                <label for="attachment" class="form-label">{{ __('Replace Attachment (Optional)') }}</label>
                @if ($homework->attachment)
                    <p class="text-xs text-muted mb-2">{{ __('Current file:') }} <a href="{{ $homework->attachmentUrl() }}" target="_blank" class="text-primary underline">{{ basename($homework->attachment) }}</a></p>
                @endif
                <input type="file" name="attachment" id="attachment" class="form-input w-full file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.homework.show', $homework) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-check class="size-4" aria-hidden="true" />
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
