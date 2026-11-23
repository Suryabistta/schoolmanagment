@extends('layouts.admin')

@php $manage = auth()->user()->can('manage-students'); @endphp

@section('title', 'Students')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Students']]" />@endsection

@section('content')
    <x-admin.page-header title="Students" :description="$year ? 'Class placement shown for '.$year->name.'.' : 'No current academic year is set yet.'">
        @if ($manage)
            {{-- Secondary actions in one menu so the toolbar stays on one line on phones. --}}
            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                <button type="button" class="btn btn-secondary" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" data-allow-resubmit>
                    More <x-heroicon-o-chevron-down class="size-4" aria-hidden="true" />
                </button>
                <div x-show="open" x-cloak x-transition.opacity role="menu" class="absolute right-0 z-20 mt-2 w-56 overflow-hidden rounded-(--radius-card) border border-line bg-white py-1 text-sm shadow-lg">
                    <a role="menuitem" href="{{ route('admin.students.import') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-surface"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> Import students</a>
                    <a role="menuitem" href="{{ route('admin.guardians.import') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-surface"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> Import guardians</a>
                    <a role="menuitem" href="{{ route('admin.students.export', request()->query()) }}" class="flex items-center gap-2 px-4 py-2 hover:bg-surface"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> Export CSV</a>
                    <a role="menuitem" href="{{ route('admin.students.promote') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-surface"><x-heroicon-o-arrow-up-circle class="size-4" aria-hidden="true" /> Promote to next year</a>
                    <a role="menuitem" href="{{ route('admin.students.id-cards', request()->query()) }}" class="flex items-center gap-2 px-4 py-2 hover:bg-surface"><x-heroicon-o-identification class="size-4" aria-hidden="true" /> Print ID cards</a>
                </div>
            </div>
            <a href="{{ route('admin.students.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Admit a student</a>
        @endif
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search name or admission no.">
        <label for="filter-year" class="sr-only">Academic year</label>
        <select id="filter-year" name="year" class="form-input w-auto">
            @foreach ($years as $id => $name)
                <option value="{{ $id }}" @selected($year?->id === $id)>{{ $name }}</option>
            @endforeach
        </select>
        @if ($manage || count($sections) > 1)
            <label for="filter-class" class="sr-only">Class</label>
            <select id="filter-class" name="class" class="form-input w-auto">
                <option value="">All classes</option>
                @foreach ($classes as $id => $label)
                    <option value="{{ $id }}" @selected($classId === $id)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <label for="filter-section" class="sr-only">Section</label>
        <select id="filter-section" name="section" class="form-input w-auto">
            <option value="">All sections</option>
            @foreach ($sections as $id => $label)
                <option value="{{ $id }}" @selected($sectionId === $id)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">Status</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">Any status</option>
            @foreach (\App\Enums\StudentStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected($status?->value === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($students->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'class', 'section', 'status']) ? 'No students match these filters' : 'No students yet'" :action="$manage ? route('admin.students.create') : null" action-label="Admit a student" icon="identification">
            @unless ($manage) Students appear here once you are class teacher of a section. @endunless
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">Admission no.</th>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Class</th>
                    <th class="px-4 py-3 font-medium">Roll</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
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
                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.students.show', $student) }}" class="text-sm font-medium text-link hover:underline">View</a>
                        @if ($manage)
                            <span class="mx-1.5 text-slate-300">|</span>
                            <a href="{{ route('admin.students.edit', $student) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $students->links() }}</div>
    @endif
@endsection
