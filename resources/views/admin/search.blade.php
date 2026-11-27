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

    <form method="GET" action="{{ route('admin.search') }}" role="search" class="mb-6 flex max-w-xl gap-2">
        <label for="search-page-q" class="sr-only">{{ __('Search') }}</label>
        <input id="search-page-q" type="search" name="q" value="{{ $term }}" maxlength="50" autofocus class="form-input" placeholder="{{ ucfirst($placeholder) }}">
        <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
    </form>

    @if (! $searched)
        <p class="text-sm text-muted">{{ __('Type at least 2 letters or digits: :what.', ['what' => $placeholder]) }}</p>
    @elseif ($students->isEmpty() && $staff->isEmpty() && $guardians->isEmpty())
        <x-admin.empty :title="__('Nothing found for “:term”', ['term' => $term])" icon="magnifying-glass">{{ __('Check the spelling, or try the admission number or a phone number.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @if ($students->isNotEmpty())
                <section class="panel p-5" aria-labelledby="results-students">
                    <h2 id="results-students" class="font-semibold text-ink">{{ __('Students') }}</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($students as $student)
                            <li class="py-2.5">
                                <a href="{{ route('admin.students.show', $student) }}" class="font-medium text-ink hover:text-brand">{{ $student->fullName() }}</a>
                                <span class="block text-xs text-muted">{{ collect([$student->admission_no, $student->currentEnrollment?->section?->label(), $student->status?->label()])->filter()->join(' · ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($students->count() >= \App\Http\Controllers\Admin\GlobalSearchController::PER_GROUP)
                        <a href="{{ route('admin.students.index', ['q' => $term]) }}" class="mt-2 inline-block text-sm font-medium text-link hover:underline">{{ __('See all matching students') }}</a>
                    @endif
                </section>
            @endif

            @if ($staff->isNotEmpty())
                <section class="panel p-5" aria-labelledby="results-staff">
                    <h2 id="results-staff" class="font-semibold text-ink">{{ __('Staff') }}</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($staff as $member)
                            <li class="py-2.5">
                                <a href="{{ route('admin.staff.edit', $member) }}" class="font-medium text-ink hover:text-brand">{{ $member->name }}</a>
                                <span class="block text-xs text-muted">{{ collect([$member->designation, $member->phone, $member->status->label()])->filter()->join(' · ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($guardians->isNotEmpty())
                <section class="panel p-5" aria-labelledby="results-guardians">
                    <h2 id="results-guardians" class="font-semibold text-ink">{{ __('Guardians') }}</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($guardians as $guardian)
                            <li class="py-2.5">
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
