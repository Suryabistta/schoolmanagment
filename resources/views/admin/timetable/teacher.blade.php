@extends('layouts.admin')

@section('title', 'Teacher Schedule & Timetable')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Timetable', 'url' => route('admin.timetable.index')],
        ['label' => 'Teacher Schedule']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Teacher Schedule & Timetable" description="View individual teacher's weekly periods, assigned classrooms, and free time slots.">
        <div class="flex items-center gap-2">
            @if ($selectedTeacher)
                <a href="{{ route('admin.timetable.print', ['type' => 'teacher', 'staff_id' => $selectedTeacher->id, 'academic_year_id' => $selectedYear?->id]) }}" target="_blank" class="btn btn-secondary">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>Print Schedule</span>
                </a>
            @endif
            <a href="{{ route('admin.timetable.index', ['academic_year_id' => $selectedYear?->id]) }}" class="btn btn-secondary">
                <x-heroicon-o-calendar-days class="size-4" aria-hidden="true" />
                <span>Class Routines</span>
            </a>
        </div>
    </x-admin.page-header>

    {{-- Filter bar --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.timetable.teacher') }}" class="flex flex-wrap items-end gap-4">
            <div class="w-full sm:w-64">
                <label for="staff_id" class="form-label">Select Teacher</label>
                <select name="staff_id" id="staff_id" class="form-select w-full" onchange="this.form.submit()">
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected($selectedTeacher?->id === $t->id)>
                            {{ $t->name }} ({{ $t->designation ?? 'Teacher' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label for="academic_year_id" class="form-label">Academic Year</label>
                <select name="academic_year_id" id="academic_year_id" class="form-select w-full" onchange="this.form.submit()">
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" @selected($selectedYear?->id === $y->id)>
                            {{ $y->name }} {{ $y->is_current ? '(Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Filter</button>
            </div>
        </form>
    </div>

    @if (! $selectedTeacher)
        <x-admin.empty title="No teachers found" description="Add teachers in staff directory to view their timetable." icon="users" />
    @else
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-slate-50 px-6 py-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink">
                        {{ $selectedTeacher->name }}
                    </h2>
                    <p class="text-xs text-muted">{{ $selectedTeacher->designation ?? 'Teacher' }} · {{ $selectedTeacher->department ?? 'Academic Staff' }}</p>
                </div>
                <div class="text-xs font-medium text-muted">
                    Year: {{ $selectedYear?->name ?? '—' }}
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-100/75 text-ink">
                            <th class="w-28 px-4 py-3 font-semibold text-center border-r border-border">Period</th>
                            @foreach ($days as $dayNum => $dayInfo)
                                <th class="min-w-44 px-4 py-3 font-semibold border-r border-border last:border-r-0">
                                    <div class="flex items-center justify-between">
                                        <span>{{ $dayInfo['en'] }}</span>
                                        <span class="text-xs font-normal text-muted">{{ $dayInfo['np'] }}</span>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($periods as $periodInfo)
                            @php
                                $pNum = $periodInfo['period'];
                            @endphp
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-3 py-3 text-center border-r border-border bg-slate-50/75">
                                    <div class="font-bold text-ink">Period {{ $pNum }}</div>
                                    <div class="text-2xs text-muted">{{ $periodInfo['starts_at'] }} - {{ $periodInfo['ends_at'] }}</div>
                                </td>

                                @foreach ($days as $dayNum => $dayInfo)
                                    @php
                                        $slot = $grid->get("{$dayNum}_{$pNum}");
                                    @endphp
                                    <td class="px-3 py-3 border-r border-border last:border-r-0 align-top">
                                        @if ($slot)
                                            <div class="rounded-md border border-primary/20 bg-primary/5 p-2.5 shadow-2xs">
                                                <div class="font-bold text-primary text-xs uppercase tracking-wide">
                                                    {{ $slot->schoolClass?->name }} (Sec {{ $slot->section?->name }})
                                                </div>
                                                <div class="font-semibold text-ink text-sm mt-0.5">
                                                    {{ $slot->subject?->name ?? 'Class' }}
                                                </div>
                                                @if ($slot->room_no)
                                                    <div class="text-2xs text-muted mt-1">
                                                        Room: <span class="font-medium text-ink">{{ $slot->room_no }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div class="rounded-md border border-dashed border-emerald-200 bg-emerald-50/40 p-2 text-center text-xs text-emerald-700">
                                                Free Period
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>

                            @if ($pNum === 4)
                                <tr class="bg-amber-50/60 border-y border-amber-200">
                                    <td class="px-3 py-2 text-center border-r border-amber-200 text-2xs font-semibold text-amber-900">
                                        13:00 - 13:45
                                    </td>
                                    <td colspan="6" class="px-4 py-2 text-center text-xs font-medium tracking-wide uppercase text-amber-800">
                                        🍴 Tiffin / Lunch Break (टिफिन ब्रेक)
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
