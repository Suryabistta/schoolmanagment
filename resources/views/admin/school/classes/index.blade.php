@extends('layouts.admin')

@section('title', __('Classes & sections'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Classes & sections')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Classes & sections')" :description="$year ? __('Class ladder and sections. Student counts are for :year.', ['year' => $year->name]) : __('Class ladder and sections. Student counts are for the current year (none set).')">
        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a class') }}</a>
    </x-admin.page-header>

    <details class="card group mb-6" @if ($classes->isEmpty()) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 [&::-webkit-details-marker]:hidden">
            <span class="card-title">{{ __('Add the standard NEB classes') }}</span>
            <x-heroicon-m-chevron-down class="size-5 shrink-0 text-muted transition-transform duration-200 group-open:rotate-180" aria-hidden="true" />
        </summary>
        <form method="POST" action="{{ route('admin.classes.defaults') }}" class="space-y-4 border-t border-line-soft px-5 py-4">
            @csrf
            <p class="text-sm text-muted">{{ __('Adds any missing classes from Nursery, LKG and UKG to Grade 10, each with section A. Tick the +2 streams you run to add Grade 11 and 12 for them.') }}</p>
            <div class="flex flex-wrap gap-4">
                @foreach (\App\Enums\Stream::options() as $value => $label)
                    <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="streams[]" value="{{ $value }}" class="size-4 rounded border-slate-300 text-brand focus:ring-link/30"> {{ $label }}</label>
                @endforeach
            </div>
            <button type="submit" class="btn btn-secondary">{{ __('Add standard classes') }}</button>
        </form>
    </details>

    @if ($classes->isEmpty())
        <x-admin.empty :title="__('No classes yet')" :action="route('admin.classes.create')" :action-label="__('Add a class')" icon="rectangle-stack" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-20 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Sections') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($classes as $class)
                <tr class="align-top">
                    <td class="px-4 py-3 text-muted tabular-nums">{{ $class->sort_order }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.classes.edit', $class) }}" class="font-medium text-ink hover:text-brand">{{ $class->label() }}</a></td>
                    <td class="px-4 py-3">
                        <ul class="space-y-1">
                            @foreach ($class->sections as $section)
                                <li class="flex flex-wrap items-center gap-x-2">
                                    <a href="{{ route('admin.sections.edit', $section) }}" class="font-medium text-link hover:underline">{{ $section->name }}</a>
                                    <span class="text-xs text-muted">
                                        {{ __(':count students', ['count' => $section->enrollments_count.($section->capacity ? ' / '.$section->capacity : '')]) }}
                                        @if ($section->classTeacher) · {{ $section->classTeacher->name }}@endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('admin.sections.create', $class) }}" class="link-action mt-1.5 inline-block text-xs">{{ __('+ Add section') }}</a>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.classes.edit', $class) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.classes.destroy', $class)" what="{{ $class->label() }}" :confirm="__('Its sections are deleted too. Classes with enrolled students cannot be deleted.')" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
