@extends('layouts.admin')

@section('title', __('Exams & results'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Exams & results')" :description="$year ? __('Academic year :year. Grading follows the NEB letter-grade scale.', ['year' => $year->name]) : __('Set a current academic year to start.')" />
    @include('admin.exams._nav')

    @if (! $year)
        <x-admin.empty :title="__('No current academic year')" icon="calendar">{{ __('An admin needs to mark an academic year as current first.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-terms">
                <h2 id="h-terms" class="mb-4 font-semibold text-ink">{{ __('Exams this year') }}</h2>
                @if ($terms->isEmpty())
                    <p class="text-sm text-muted">{{ __('No exam terms yet.') }}@if ($isAdmin) <a href="{{ route('admin.exams.terms.create') }}" class="text-link hover:underline">{{ __('Add the first terminal exam') }}</a>.@endif</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($terms as $term)
                            <li class="flex items-center justify-between py-2">
                                <span class="text-ink">{{ $term->name }} <span class="text-muted">· {{ $term->weightage }}%</span></span>
                                @if ($term->isPublished())
                                    <span class="badge bg-emerald-50 text-emerald-800">{{ __('Published') }}</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-700">{{ __('Marks open') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel p-5 sm:p-6" aria-labelledby="h-mine">
                <h2 id="h-mine" class="mb-4 font-semibold text-ink">{{ $isAdmin ? __('Setup') : __('Your subjects') }}</h2>
                @if ($isAdmin)
                    <ul class="space-y-2 text-sm">
                        <li>{{ __(':count subjects across classes.', ['count' => $subjectCount]) }} <a href="{{ route('admin.exams.subjects.index') }}" class="text-link hover:underline">{{ __('Manage subjects') }}</a></li>
                        @if ($unassigned)<li class="text-amber-800">{{ __(':count subjects have no teacher assigned in any section.', ['count' => $unassigned]) }} <a href="{{ route('admin.exams.assignments.edit') }}" class="text-link hover:underline">{{ __('Assign teachers') }}</a></li>@endif
                        <li><a href="{{ route('admin.exams.results.index') }}" class="text-link hover:underline">{{ __('View results, print marksheets and export CSV') }}</a></li>
                    </ul>
                @elseif ($assignments->isEmpty())
                    <p class="text-sm text-muted">{{ __('No subjects are assigned to you this year. Ask an admin to assign you as a subject teacher.') }}</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($assignments as $a)
                            <li class="flex items-center justify-between py-2">
                                <span>{{ $a->subject->name }} <span class="text-muted">· {{ $a->section->label() }}</span></span>
                                <a href="{{ route('admin.exams.marks.edit', ['section' => $a->section_id, 'subject' => $a->subject_id, 'term' => $terms->first(fn ($t) => ! $t->isPublished())?->id]) }}" class="text-link hover:underline">{{ __('Enter marks') }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
@endsection
