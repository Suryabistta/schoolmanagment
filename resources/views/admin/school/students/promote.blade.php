@extends('layouts.admin')

@section('title', __('Promote students'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => __('Promote')]]" />@endsection

@php
    $classOptions = $classes->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all();
    $fromSections = $fromClass ? $classes->firstWhere('id', $fromClass->id)?->sections->pluck('name', 'id')->all() ?? [] : [];
    $targetSections = $classes->mapWithKeys(fn ($c) => [$c->id => $c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()])->all();
@endphp

@section('content')
    <x-admin.page-header :title="__('Promote students')" :description="__('Move a class into the next class for the new year, or mark a final class as graduated.')" />

    <form method="GET" action="{{ route('admin.students.promote') }}" class="toolbar">
        <label for="f-from_year_id" class="sr-only">{{ __('From year') }}</label>
        <select id="f-from_year_id" name="from_year_id" class="form-select" required>
            @foreach ($years as $id => $name)<option value="{{ $id }}" @selected((string) $fromYear?->id === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <label for="f-from_class_id" class="sr-only">{{ __('Class') }}</label>
        <select id="f-from_class_id" name="from_class_id" class="form-select" required>
            <option value="">{{ __('Choose a class') }}</option>
            @foreach ($classOptions as $id => $label)<option value="{{ $id }}" @selected((string) $fromClass?->id === (string) $id)>{{ $label }}</option>@endforeach
        </select>
        <label for="f-from_section_id" class="sr-only">{{ __('Section') }}</label>
        <select id="f-from_section_id" name="from_section_id" class="form-select">
            <option value="">{{ __('All sections') }}</option>
            @foreach ($fromSections as $id => $name)<option value="{{ $id }}" @selected((string) $fromSection?->id === (string) $id)>{{ __('Section :name', ['name' => $name]) }}</option>@endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Show students') }}</button>
    </form>

    @if ($fromYear && $fromClass)
        <form method="POST" action="{{ route('admin.students.promote.store') }}" x-data="{ saving: false, toClass: @js((string) ($nextClass?->id ?? '')), sections: @js((object) $targetSections) }" @submit="saving = true">
            @csrf
            <input type="hidden" name="from_year_id" value="{{ $fromYear->id }}">
            <input type="hidden" name="from_class_id" value="{{ $fromClass->id }}">
            @if ($fromSection)<input type="hidden" name="from_section_id" value="{{ $fromSection->id }}">@endif
            <input type="hidden" name="select_students" value="1">

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <section class="card p-5" aria-labelledby="h-list">
                    <h2 id="h-list" class="card-title mb-1">{{ $fromClass->label() }}{{ $fromSection ? ' – '.$fromSection->name : '' }}, {{ $fromYear->name }} ({{ __(':count active', ['count' => $enrollments->count()]) }})</h2>
                    @if ($enrollments->isEmpty())
                        <p class="mt-3 text-sm text-muted">{{ __('No active students are placed in this class for :year.', ['year' => $fromYear->name]) }}</p>
                    @else
                        <ul class="divide-y divide-line-soft text-sm">
                            @foreach ($enrollments as $enrollment)
                                <li>
                                    <label class="flex flex-wrap items-center gap-x-3 gap-y-0.5 py-2.5">
                                        <input type="checkbox" name="student_ids[]" value="{{ $enrollment->student_id }}" checked class="size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                                        <span class="w-8 text-muted tabular-nums">{{ $enrollment->roll_no ?? '—' }}</span>
                                        <span class="font-medium text-ink">{{ $enrollment->student->fullName() }}</span>
                                        <span class="text-xs text-muted">{{ $enrollment->section->name }} · {{ $enrollment->student->admission_no }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                        <p class="form-help mt-3">{{ __('Untick students who are repeating the year or leaving; place them individually from their profile.') }}</p>
                    @endif
                </section>

                <div class="card space-y-5 self-start p-5">
                    <h2 class="card-title">{{ __('Move to') }}</h2>
                    <x-admin.select name="to_year_id" :label="__('Academic year')" :options="$years" :value="$toYear?->id" :placeholder="__('Choose')" />
                    <div>
                        <label for="f-to_class_id" class="form-label">{{ __('Class') }}</label>
                        <select id="f-to_class_id" name="to_class_id" x-model="toClass" class="form-select w-full">
                            <option value="">{{ __('Graduate (no next class)') }}</option>
                            @foreach ($classOptions as $id => $label)
                                <option value="{{ $id }}" @selected($nextClass?->id === $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('to_class_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="toClass" x-transition:enter.opacity.duration.150ms>
                        <label for="f-to_section_id" class="form-label">{{ __('Section') }}</label>
                        <select id="f-to_section_id" name="to_section_id" class="form-select w-full">
                            <option value="">{{ __('Same section name (A → A)') }}</option>
                            <template x-for="s in (sections[toClass] || [])" :key="s.id"><option :value="s.id" x-text="s.name"></option></template>
                        </select>
                        @error('to_section_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="toClass" x-transition:enter.opacity.duration.150ms>
                        <x-admin.checkbox name="keep_roll_numbers" :label="__('Keep roll numbers')" :help="__('Otherwise roll numbers are given in alphabetical order.')" />
                    </div>
                    <p class="form-help">{{ __('Students already placed in the target year are skipped.') }}</p>
                    <button type="submit" class="btn btn-primary w-full" :disabled="saving || {{ $enrollments->isEmpty() ? 'true' : 'false' }}" x-text="toClass ? @js(__('Promote selected')) : @js(__('Mark selected as graduated'))">{{ __('Promote selected') }}</button>
                </div>
            </div>
        </form>
    @endif
@endsection
