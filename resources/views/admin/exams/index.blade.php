@extends('layouts.admin')

@section('title', __('Exams & results'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Exams & results')" :description="$year ? __('Academic year :year. Grading follows the NEB letter-grade scale.', ['year' => $year->name]) : __('Set a current academic year to start.')" />

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('An admin needs to mark an academic year as current first.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            <section class="card" aria-labelledby="h-terms">
                <div class="card-header"><h2 id="h-terms" class="card-title">{{ __('Exams this year') }}</h2></div>
                @if ($terms->isEmpty())
                    <p class="p-5 text-sm text-muted">{{ __('No exam terms yet.') }}@if ($isAdmin) <a href="{{ route('admin.exams.terms.create') }}" class="link-action">{{ __('Add the first terminal exam') }}</a>.@endif</p>
                @else
                    <ul class="divide-y divide-line-soft text-sm">
                        @foreach ($terms as $term)
                            <li class="flex items-center justify-between gap-4 px-5 py-3">
                                <span class="text-ink">{{ $term->name }} <span class="text-muted">· {{ $term->weightage }}%</span></span>
                                @if ($term->isPublished())
                                    <span class="badge badge-success">{{ __('Published') }}</span>
                                @else
                                    <span class="badge badge-neutral">{{ __('Marks open') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card" aria-labelledby="h-mine">
                <div class="card-header"><h2 id="h-mine" class="card-title">{{ $isAdmin ? __('Setup') : __('Your subjects') }}</h2></div>
                @if ($isAdmin)
                    <ul class="divide-y divide-line-soft text-sm">
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3">
                            <span class="text-ink">{{ __(':count subjects across classes.', ['count' => $subjectCount]) }}</span>
                            <a href="{{ route('admin.exams.subjects.index') }}" class="link-action">{{ __('Manage subjects') }}</a>
                        </li>
                        @if ($unassigned)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3">
                                <span class="text-amber-800">{{ __(':count subjects have no teacher assigned in any section.', ['count' => $unassigned]) }}</span>
                                <a href="{{ route('admin.exams.assignments.edit') }}" class="link-action">{{ __('Assign teachers') }}</a>
                            </li>
                        @endif
                    </ul>
                @elseif ($assignments->isEmpty())
                    <p class="p-5 text-sm text-muted">{{ __('No subjects are assigned to you this year. Ask an admin to assign you as a subject teacher.') }}</p>
                @else
                    <ul class="divide-y divide-line-soft text-sm">
                        @foreach ($assignments as $a)
                            <li class="flex items-center justify-between gap-4 px-5 py-3">
                                <span class="text-ink">{{ $a->subject->name }} <span class="text-muted">· {{ $a->section->label() }}</span></span>
                                <a href="{{ route('admin.exams.marks.edit', ['section' => $a->section_id, 'subject' => $a->subject_id, 'term' => $terms->first(fn ($t) => ! $t->isPublished())?->id]) }}" class="link-action shrink-0">{{ __('Enter marks') }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
@endsection
