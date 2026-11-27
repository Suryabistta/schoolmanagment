@extends('layouts.admin')

@section('title', __('Promote students'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => __('Promote')]]" />@endsection

@php
    $classOptions = $classes->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all();
    $fromSections = $fromClass ? $classes->firstWhere('id', $fromClass->id)?->sections->pluck('name', 'id')->all() ?? [] : [];
    $targetSections = $classes->mapWithKeys(fn ($c) => [$c->id => $c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()])->all();
@endphp

@section('content')
    <x-admin.page-header :title="__('Promote students')" :description="__('At year end, move a class into the next class for the new academic year, or mark a final class as graduated. Students already placed in the target year are skipped.')" />

    <form method="GET" action="{{ route('admin.students.promote') }}" class="panel mb-6 grid grid-cols-1 gap-4 p-5 sm:grid-cols-4 sm:items-end">
        <x-admin.select name="from_year_id" :label="__('From year')" :options="$years" :value="$fromYear?->id" required />
        <x-admin.select name="from_class_id" :label="__('Class')" :options="$classOptions" :value="$fromClass?->id" :placeholder="__('Choose')" required />
        <x-admin.select name="from_section_id" :label="__('Section')" :options="$fromSections" :value="$fromSection?->id" :placeholder="__('All sections')" />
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
                <section class="panel p-5" aria-labelledby="h-list">
                    <h2 id="h-list" class="mb-3 font-semibold text-ink">{{ $fromClass->label() }}{{ $fromSection ? ' – '.$fromSection->name : '' }}, {{ $fromYear->name }} ({{ __(':count active', ['count' => $enrollments->count()]) }})</h2>
                    @if ($enrollments->isEmpty())
                        <p class="text-sm text-muted">{{ __('No active students are placed in this class for :year.', ['year' => $fromYear->name]) }}</p>
                    @else
                        <ul class="divide-y divide-line text-sm">
                            @foreach ($enrollments as $enrollment)
                                <li>
                                    <label class="flex items-center gap-3 py-2">
                                        <input type="checkbox" name="student_ids[]" value="{{ $enrollment->student_id }}" checked class="rounded border-slate-300">
                                        <span class="w-10 text-muted">{{ $enrollment->roll_no ?? '—' }}</span>
                                        <span class="font-medium text-ink">{{ $enrollment->student->fullName() }}</span>
                                        <span class="text-xs text-muted">{{ $enrollment->section->name }} · {{ $enrollment->student->admission_no }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                        <p class="form-help mt-2">{{ __('Untick students who are repeating the year or leaving; place them individually from their profile.') }}</p>
                    @endif
                </section>

                <div class="panel space-y-5 p-5">
                    <h2 class="font-semibold text-ink">{{ __('Move to') }}</h2>
                    <x-admin.select name="to_year_id" :label="__('Academic year')" :options="$years" :value="$toYear?->id" :placeholder="__('Choose')" />
                    <div>
                        <label for="f-to_class_id" class="form-label">{{ __('Class') }}</label>
                        <select id="f-to_class_id" name="to_class_id" x-model="toClass" class="form-input">
                            <option value="">{{ __('Graduate (no next class)') }}</option>
                            @foreach ($classOptions as $id => $label)
                                <option value="{{ $id }}" @selected($nextClass?->id === $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('to_class_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="toClass" x-transition:enter.opacity.duration.150ms>
                        <label for="f-to_section_id" class="form-label">{{ __('Section') }}</label>
                        <select id="f-to_section_id" name="to_section_id" class="form-input">
                            <option value="">{{ __('Same section name (A → A)') }}</option>
                            <template x-for="s in (sections[toClass] || [])" :key="s.id"><option :value="s.id" x-text="s.name"></option></template>
                        </select>
                        @error('to_section_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="toClass" x-transition:enter.opacity.duration.150ms>
                        <x-admin.checkbox name="keep_roll_numbers" :label="__('Keep roll numbers')" :help="__('Otherwise roll numbers are given in alphabetical order.')" />
                    </div>
                    <button type="submit" class="btn btn-primary w-full" :disabled="saving || {{ $enrollments->isEmpty() ? 'true' : 'false' }}" x-text="toClass ? @js(__('Promote selected')) : @js(__('Mark selected as graduated'))">{{ __('Promote selected') }}</button>
                </div>
            </div>
        </form>
    @endif
@endsection
