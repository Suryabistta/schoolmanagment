@extends('layouts.admin')

@section('title', __('Assign homework'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Homework'), 'url' => route('admin.homework.index')],
        ['label' => __('Assign homework')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Assign homework')" />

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

    <form method="POST" action="{{ route('admin.homework.store') }}" enctype="multipart/form-data" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf

        <div class="card space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="section_id" class="form-label required">{{ __('Class and section') }}</label>
                    <select name="section_id" id="section_id" class="form-select w-full" required data-filter-options="#subject_id">
                        <option value="">{{ __('— Select Section —') }}</option>
                        @foreach ($classes as $c)
                            <optgroup label="{{ $c->name }}">
                                @foreach ($c->sections as $sec)
                                    <option value="{{ $sec->id }}" data-class-id="{{ $c->id }}" @selected(old('section_id') == $sec->id)>
                                        {{ __(':class — Section :section', ['class' => $c->name, 'section' => $sec->name]) }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="subject_id" class="form-label required">{{ __('Subject') }}</label>
                    <select name="subject_id" id="subject_id" class="form-select w-full" required>
                        <option value="">{{ __('— Select Subject —') }}</option>
                        @foreach ($classes as $c)
                            @foreach ($c->subjects as $sub)
                                <option value="{{ $sub->id }}" data-class-id="{{ $c->id }}" @selected(old('subject_id') == $sub->id)>
                                    {{ $c->name }}: {{ $sub->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <x-admin.date-field name="assigned_on_bs" id="assigned_on_bs" posts="bs" :label="__('Assigned date')" :value="$todayBs" :help="__('Today, unless you change it.')" />
                <x-admin.date-field name="due_on_bs" id="due_on_bs" posts="bs" :label="__('Submission due date')" :value="$tomorrowBs" required />
            </div>

            <div>
                <label for="title" class="form-label required">{{ __('Title') }}</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="{{ __('e.g. Chapter 4: Force and Motion Questions 1-5') }}" class="form-input" required>
            </div>

            <div>
                <label for="description" class="form-label required">{{ __('Instructions') }}</label>
                <textarea name="description" id="description" rows="5" class="form-textarea" placeholder="{{ __('Specify instructions, exercises, questions, and expectations for students...') }}" required>{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="attachment" class="form-label">{{ __('Attachment') }}</label>
                <input type="file" name="attachment" id="attachment" class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                <p class="form-help">{{ __('PDF, image, Word doc (max 10MB). E.g. worksheet photo or questions PDF.') }}</p>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.homework.index')" :submit="__('Publish homework')" />
    </form>
@endsection
