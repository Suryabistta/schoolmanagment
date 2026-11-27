@extends('layouts.admin')

@section('title', 'Subjects')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Subjects']]" />@endsection

@section('content')
    <x-admin.page-header title="Subjects" description="Subjects taught in each class, with theory and practical full/pass marks and credit hours used for the GPA.">
        <a href="{{ route('admin.exams.subjects.presets', ['class' => $classId]) }}" class="btn btn-secondary"><x-heroicon-o-sparkles class="size-4" aria-hidden="true" /> {{ __('Add from presets') }}</a>
        <a href="{{ route('admin.exams.subjects.copy', ['from' => $classId]) }}" class="btn btn-secondary"><x-heroicon-o-document-duplicate class="size-4" aria-hidden="true" /> {{ __('Copy to other classes') }}</a>
        <a href="{{ route('admin.exams.subjects.import') }}" class="btn btn-secondary"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> {{ __('Import CSV') }}</a>
        <a href="{{ route('admin.exams.subjects.create', ['class' => $classId]) }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a subject</a>
    </x-admin.page-header>
    @include('admin.exams._nav')

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <label for="f-class" class="sr-only">Class</label>
        <select id="f-class" name="class" class="form-input w-full sm:w-56" onchange="this.form.submit()">
            <option value="">All classes</option>
            @foreach ($allClasses as $id => $label)<option value="{{ $id }}" @selected($classId === $id)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-secondary">Filter</button></noscript>
    </form>

    @if ($classes->isEmpty())
        <x-admin.empty title="No classes yet" icon="rectangle-stack">Add classes under Classes &amp; sections first.</x-admin.empty>
    @endif

    @foreach ($classes as $class)
        <h2 class="mt-6 mb-2 font-semibold text-ink">{{ $class->label() }}</h2>
        @php $list = $subjects[$class->id] ?? collect(); @endphp
        @if ($list->isEmpty())
            <p class="panel px-4 py-3 text-sm text-muted">No subjects. <a href="{{ route('admin.exams.subjects.presets', ['class' => $class->id]) }}" class="text-link hover:underline">{{ __('Add from presets') }}</a> {{ __('or') }} <a href="{{ route('admin.exams.subjects.create', ['class' => $class->id]) }}" class="text-link hover:underline">add one</a>.</p>
        @else
            @foreach ($groups[$class->id] ?? [] as $groupName => $group)
                @if ($group['subjects']->count() < $group['picks'])
                    <p class="mb-2 rounded-(--radius-control) bg-amber-50 px-4 py-2 text-sm text-amber-900" role="status">{{ __(':group asks students to pick :picks subjects but has only :count. Add more subjects to the group or lower "Students pick".', ['group' => $groupName, 'picks' => $group['picks'], 'count' => $group['subjects']->count()]) }}</p>
                @endif
            @endforeach
            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">Subject</th>
                        <th class="px-4 py-3 font-medium">Credit hrs</th>
                        <th class="px-4 py-3 font-medium">Theory (full / pass)</th>
                        <th class="px-4 py-3 font-medium">Practical (full / pass)</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($list as $subject)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3"><a href="{{ route('admin.exams.subjects.edit', $subject) }}" class="font-medium text-ink hover:text-brand">{{ $subject->name }}</a>
                            @if ($subject->code)<span class="text-xs text-muted">{{ $subject->code }}</span>@endif
                            @if ($subject->isElective())
                                <span class="ml-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-800">{{ $subject->isInGroup() ? __(':group · pick :picks', ['group' => $subject->elective_group, 'picks' => $subject->elective_picks]) : __('Elective') }}</span>
                                <a href="{{ route('admin.exams.electives.edit') }}" class="block text-xs text-muted hover:text-link">{{ trans_choice(':count student takes it|:count students take it', $subject->elective_choices_count, ['count' => $subject->elective_choices_count]) }}</a>
                            @endif
                            @if ($subject->name_np)<span class="block text-xs text-muted" lang="ne">{{ $subject->name_np }}</span>@endif</td>
                        <td class="px-4 py-3 tabular-nums">{{ rtrim(rtrim(number_format($subject->credit_hours, 2), '0'), '.') }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ +$subject->theory_full_marks }} / {{ +$subject->theory_pass_marks }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $subject->hasPractical() ? +$subject->practical_full_marks.' / '.+$subject->practical_pass_marks : '—' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.exams.subjects.edit', $subject) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                            @if ($subject->marks_count === 0)
                                <span class="mx-1.5 text-slate-300">|</span>
                                <x-admin.delete-button :action="route('admin.exams.subjects.destroy', $subject)" what="subject {{ $subject->name }}" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    @endforeach
@endsection
