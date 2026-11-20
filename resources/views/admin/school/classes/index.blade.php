@extends('layouts.admin')

@section('title', 'Classes & sections')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Classes & sections']]" />@endsection

@section('content')
    <x-admin.page-header title="Classes & sections" :description="'Class ladder and sections. Student counts are for '.($year ? $year->name : 'the current year (none set)').'.'">
        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a class</a>
    </x-admin.page-header>

    <details class="panel mb-6 p-5" @if ($classes->isEmpty()) open @endif>
        <summary class="cursor-pointer font-medium text-ink">Add the standard NEB classes</summary>
        <form method="POST" action="{{ route('admin.classes.defaults') }}" class="mt-4 space-y-4">
            @csrf
            <p class="text-sm text-muted">Adds any missing classes from Nursery, LKG and UKG to Grade 10, each with section A. Tick the +2 streams you run to add Grade 11 and 12 for them.</p>
            <div class="flex flex-wrap gap-4">
                @foreach (\App\Enums\Stream::options() as $value => $label)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="streams[]" value="{{ $value }}" class="rounded border-slate-300"> {{ $label }}</label>
                @endforeach
            </div>
            <button type="submit" class="btn btn-secondary">Add standard classes</button>
        </form>
    </details>

    @if ($classes->isEmpty())
        <x-admin.empty title="No classes yet" :action="route('admin.classes.create')" action-label="Add a class" icon="rectangle-stack" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-20 px-4 py-3 font-medium">Order</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Sections</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($classes as $class)
                <tr class="align-top hover:bg-surface">
                    <td class="px-4 py-3 text-muted">{{ $class->sort_order }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.classes.edit', $class) }}" class="font-medium text-ink hover:text-brand">{{ $class->label() }}</a></td>
                    <td class="px-4 py-3">
                        <ul class="space-y-1">
                            @foreach ($class->sections as $section)
                                <li class="flex flex-wrap items-center gap-x-2">
                                    <a href="{{ route('admin.sections.edit', $section) }}" class="font-medium text-link hover:underline">{{ $section->name }}</a>
                                    <span class="text-xs text-muted">
                                        {{ $section->enrollments_count }}{{ $section->capacity ? ' / '.$section->capacity : '' }} students
                                        @if ($section->classTeacher) · {{ $section->classTeacher->name }}@endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('admin.sections.create', $class) }}" class="mt-1 inline-block text-xs font-medium text-link hover:underline">+ Add section</a>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.classes.edit', $class) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.classes.destroy', $class)" what="{{ $class->label() }}" confirm="Its sections are deleted too. Classes with enrolled students cannot be deleted." />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
