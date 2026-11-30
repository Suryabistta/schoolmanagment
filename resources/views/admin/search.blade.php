@extends('layouts.admin')

@section('title', __('Search'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Search')]]" />@endsection

@php
    $placeholder = collect([
        in_array('students', $scopes, true) ? __('student name or admission no.') : null,
        in_array('staff', $scopes, true) ? __('staff name or phone') : null,
        in_array('guardians', $scopes, true) ? __('guardian phone') : null,
    ])->filter()->join(', ');
@endphp

@section('content')
    <x-admin.page-header :title="__('Search')" />

    <form method="GET" action="{{ route('admin.search') }}" role="search" class="mb-6 flex max-w-2xl gap-2">
        <div class="relative min-w-0 flex-1">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="search-page-q" class="sr-only">{{ __('Search') }}</label>
            <input id="search-page-q" type="search" name="q" value="{{ $term }}" maxlength="50" autofocus class="form-input pl-9" placeholder="{{ ucfirst($placeholder) }}">
        </div>
        <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
    </form>

    @if (! $searched)
        <p class="text-sm text-muted">{{ __('Type at least 2 letters or digits: :what.', ['what' => $placeholder]) }}</p>
    @elseif ($students->isEmpty() && $staff->isEmpty() && $guardians->isEmpty())
        <x-admin.empty :title="__('Nothing found for “:term”', ['term' => $term])" icon="magnifying-glass">{{ __('Check the spelling, or try the admission number or a phone number.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:items-start">
            @if ($students->isNotEmpty())
                <section class="card" aria-labelledby="results-students">
                    <div class="card-header"><h2 id="results-students" class="card-title">{{ __('Students') }}</h2></div>
                    <ul class="divide-y divide-line-soft text-sm">
                        @foreach ($students as $student)
                            <li class="px-5 py-3">
                                <a href="{{ route('admin.students.show', $student) }}" class="font-medium text-ink hover:text-brand">{{ $student->fullName() }}</a>
                                <span class="block text-xs text-muted">{{ collect([$student->admission_no, $student->currentEnrollment?->section?->label(), $student->status?->label()])->filter()->join(' · ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($students->count() >= \App\Http\Controllers\Admin\GlobalSearchController::PER_GROUP)
                        <div class="border-t border-line-soft px-5 py-3"><a href="{{ route('admin.students.index', ['q' => $term]) }}" class="card-link">{{ __('See all matching students') }} <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a></div>
                    @endif
                </section>
            @endif

            @if ($staff->isNotEmpty())
                <section class="card" aria-labelledby="results-staff">
                    <div class="card-header"><h2 id="results-staff" class="card-title">{{ __('Staff') }}</h2></div>
                    <ul class="divide-y divide-line-soft text-sm">
                        @foreach ($staff as $member)
                            <li class="px-5 py-3">
                                <a href="{{ route('admin.staff.edit', $member) }}" class="font-medium text-ink hover:text-brand">{{ $member->name }}</a>
                                <span class="block text-xs text-muted">{{ collect([$member->designation, $member->phone, $member->status->label()])->filter()->join(' · ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($guardians->isNotEmpty())
                <section class="card" aria-labelledby="results-guardians">
                    <div class="card-header"><h2 id="results-guardians" class="card-title">{{ __('Guardians') }}</h2></div>
                    <ul class="divide-y divide-line-soft text-sm">
                        @foreach ($guardians as $guardian)
                            <li class="px-5 py-3">
                                <span class="font-medium text-ink">{{ $guardian->name }}</span> <span class="text-xs text-muted">{{ $guardian->phone }}</span>
                                <span class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs">
                                    @forelse ($guardian->students as $child)
                                        <a href="{{ route('admin.students.show', $child) }}" class="text-link hover:underline">{{ $child->fullName() }} ({{ $child->admission_no }})</a>
                                    @empty
                                        <span class="text-muted">{{ __('No students linked') }}</span>
                                    @endforelse
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif
@endsection
