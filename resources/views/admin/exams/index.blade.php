@extends('layouts.admin')

@section('title', 'Exams & results')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results']]" />@endsection

@section('content')
    <x-admin.page-header title="Exams & results" :description="$year ? 'Academic year '.$year->name.'. Grading follows the NEB letter-grade scale.' : 'Set a current academic year to start.'" />
    @include('admin.exams._nav')

    @if (! $year)
        <x-admin.empty title="No current academic year" icon="calendar">An admin needs to mark an academic year as current first.</x-admin.empty>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-terms">
                <h2 id="h-terms" class="mb-4 font-semibold text-ink">Exams this year</h2>
                @if ($terms->isEmpty())
                    <p class="text-sm text-muted">No exam terms yet.@if ($isAdmin) <a href="{{ route('admin.exams.terms.create') }}" class="text-link hover:underline">Add the first terminal exam</a>.@endif</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($terms as $term)
                            <li class="flex items-center justify-between py-2">
                                <span class="text-ink">{{ $term->name }} <span class="text-muted">· {{ $term->weightage }}%</span></span>
                                @if ($term->isPublished())
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Published</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Marks open</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel p-5 sm:p-6" aria-labelledby="h-mine">
                <h2 id="h-mine" class="mb-4 font-semibold text-ink">{{ $isAdmin ? 'Setup' : 'Your subjects' }}</h2>
                @if ($isAdmin)
                    <ul class="space-y-2 text-sm">
                        <li>{{ $subjectCount }} subjects across classes. <a href="{{ route('admin.exams.subjects.index') }}" class="text-link hover:underline">Manage subjects</a></li>
                        @if ($unassigned)<li class="text-amber-800">{{ $unassigned }} subjects have no teacher assigned in any section. <a href="{{ route('admin.exams.assignments.edit') }}" class="text-link hover:underline">Assign teachers</a></li>@endif
                        <li><a href="{{ route('admin.exams.results.index') }}" class="text-link hover:underline">View results, print marksheets and export CSV</a></li>
                    </ul>
                @elseif ($assignments->isEmpty())
                    <p class="text-sm text-muted">No subjects are assigned to you this year. Ask an admin to assign you as a subject teacher.</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($assignments as $a)
                            <li class="flex items-center justify-between py-2">
                                <span>{{ $a->subject->name }} <span class="text-muted">· {{ $a->section->label() }}</span></span>
                                <a href="{{ route('admin.exams.marks.edit', ['section' => $a->section_id, 'subject' => $a->subject_id, 'term' => $terms->first(fn ($t) => ! $t->isPublished())?->id]) }}" class="text-link hover:underline">Enter marks</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
@endsection
