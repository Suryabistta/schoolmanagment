@extends('layouts.admin')

@php $manage = auth()->user()->can('manage-students'); @endphp

@section('title', __('Students'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Students')" :description="$year ? __('Class placement shown for :year.', ['year' => $year->name]) : __('No current academic year is set yet.')">
        @if ($manage)
            {{-- Secondary actions in one menu so the toolbar stays on one line on phones. --}}
            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                <button type="button" class="btn btn-secondary" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="menu" data-allow-resubmit>
                    {{ __('More') }} <x-heroicon-o-chevron-down class="size-4 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" aria-hidden="true" />
                </button>
                <div x-show="open" x-cloak role="menu"
                     x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                     class="menu-panel absolute right-0 z-20 mt-2 w-56 origin-top-right overflow-hidden py-1">
                    <a role="menuitem" href="{{ route('admin.students.import') }}" class="menu-item"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> {{ __('Import students') }}</a>
                    <a role="menuitem" href="{{ route('admin.guardians.import') }}" class="menu-item"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> {{ __('Import guardians') }}</a>
                    <a role="menuitem" href="{{ route('admin.students.export', request()->query()) }}" class="menu-item"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
                    <a role="menuitem" href="{{ route('admin.students.promote') }}" class="menu-item"><x-heroicon-o-arrow-up-circle class="size-4" aria-hidden="true" /> {{ __('Promote to next year') }}</a>
                    <a role="menuitem" href="{{ route('admin.students.id-cards', request()->query()) }}" class="menu-item"><x-heroicon-o-identification class="size-4" aria-hidden="true" /> {{ __('Print ID cards') }}</a>
                </div>
            </div>
            <a href="{{ route('admin.students.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Admit a student') }}</a>
        @endif
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name or admission no.')">
        <label for="filter-year" class="sr-only">{{ __('Academic year') }}</label>
        <select id="filter-year" name="year" class="form-input w-auto">
            @foreach ($years as $id => $name)
                <option value="{{ $id }}" @selected($year?->id === $id)>{{ $name }}</option>
            @endforeach
        </select>
        @if ($manage || count($sections) > 1)
            <label for="filter-class" class="sr-only">{{ __('Class') }}</label>
            <select id="filter-class" name="class" class="form-input w-auto">
                <option value="">{{ __('All classes') }}</option>
                @foreach ($classes as $id => $label)
                    <option value="{{ $id }}" @selected($classId === $id)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <label for="filter-section" class="sr-only">{{ __('Section') }}</label>
        <select id="filter-section" name="section" class="form-input w-auto">
            <option value="">{{ __('All sections') }}</option>
            @foreach ($sections as $id => $label)
                <option value="{{ $id }}" @selected($sectionId === $id)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('Any status') }}</option>
            @foreach (\App\Enums\StudentStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected($status?->value === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($students->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'class', 'section', 'status']) ? __('No students match these filters') : __('No students yet')" :action="$manage ? route('admin.students.create') : null" :action-label="__('Admit a student')" icon="identification">
            @unless ($manage) {{ __('Students appear here once you are class teacher of a section.') }} @endunless
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Admission no.') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Roll') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($students as $student)
                @php $enrollment = $student->enrollments->first(); @endphp
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3 font-mono text-xs">{{ $student->admission_no }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.students.show', $student) }}" class="block font-medium text-ink hover:text-brand">{{ $student->fullName() }}</a>
                        @if ($student->name_np)<span class="block text-xs text-muted" lang="ne">{{ $student->name_np }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $enrollment ? $enrollment->section->label() : '—' }}</td>
                    <td class="px-4 py-3 text-muted">{{ $enrollment?->roll_no ?? '—' }}</td>
                    <td class="px-4 py-3"><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.students.show', $student) }}" class="link-action">{{ __('View') }}</a>
                        @if ($manage)
                            <span class="mx-1.5 text-slate-300">|</span>
                            <a href="{{ route('admin.students.edit', $student) }}" class="link-action">{{ __('Edit') }}</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $students->links() }}</div>
    @endif
@endsection
