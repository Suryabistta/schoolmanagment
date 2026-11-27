@extends('layouts.admin')

@section('title', __('Teacher Schedule & Timetable'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Timetable'), 'url' => route('admin.timetable.index')],
        ['label' => __('Teacher Schedule')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Teacher Schedule & Timetable')" :description="__('View individual teacher\'s weekly periods, assigned classrooms, and free time slots.')">
        <div class="flex items-center gap-2">
            @if ($selectedTeacher)
                <a href="{{ route('admin.timetable.print', ['type' => 'teacher', 'staff_id' => $selectedTeacher->id, 'academic_year_id' => $selectedYear?->id]) }}" target="_blank" class="btn btn-secondary">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>{{ __('Print Schedule') }}</span>
                </a>
            @endif
            <a href="{{ route('admin.timetable.index', ['academic_year_id' => $selectedYear?->id]) }}" class="btn btn-secondary">
                <x-heroicon-o-calendar-days class="size-4" aria-hidden="true" />
                <span>{{ __('Class Routines') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    {{-- Filter bar --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.timetable.teacher') }}" class="flex flex-wrap items-end gap-4">
            <div class="w-full sm:w-64">
                <label for="staff_id" class="form-label">{{ __('Select Teacher') }}</label>
                <select name="staff_id" id="staff_id" class="form-select w-full" onchange="this.form.submit()">
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected($selectedTeacher?->id === $t->id)>
                            {{ $t->name }} ({{ $t->designation ?? __('Teacher') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label for="academic_year_id" class="form-label">{{ __('Academic Year') }}</label>
                <select name="academic_year_id" id="academic_year_id" class="form-select w-full" onchange="this.form.submit()">
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" @selected($selectedYear?->id === $y->id)>
                            {{ $y->name }} {{ $y->is_current ? __('(Current)') : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
            </div>
        </form>
    </div>

    @if (! $selectedTeacher)
        <x-admin.empty :title="__('No teachers found')" :description="__('Add teachers in staff directory to view their timetable.')" icon="users" />
    @else
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-slate-50 px-6 py-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink">
                        {{ $selectedTeacher->name }}
                    </h2>
                    <p class="text-xs text-muted">{{ $selectedTeacher->designation ?? __('Teacher') }} · {{ $selectedTeacher->department ?? __('Academic Staff') }}</p>
                </div>
                <div class="text-xs font-medium text-muted">
                    {{ __('Year: :year', ['year' => $selectedYear?->name ?? '—']) }}
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-100/75 text-ink">
                            <th class="w-28 px-4 py-3 font-semibold text-center border-r border-border">{{ __('Class period') }}</th>
                            @foreach ($days as $dayNum => $dayInfo)
                                <th class="min-w-44 px-4 py-3 font-semibold border-r border-border last:border-r-0">
                                    <div class="flex items-center justify-between">
                                        <span>{{ __($dayInfo['en']) }}</span>
                                        @unless (app()->isLocale('ne'))<span class="text-xs font-normal text-muted">{{ $dayInfo['np'] }}</span>@endunless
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
                                    <div class="font-bold text-ink">{{ __('Period :number', ['number' => $pNum]) }}</div>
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
                                                    {{ __(':class (Sec :section)', ['class' => $slot->schoolClass?->name, 'section' => $slot->section?->name]) }}
                                                </div>
                                                <div class="font-semibold text-ink text-sm mt-0.5">
                                                    {{ $slot->subject?->name ?? __('Class') }}
                                                </div>
                                                @if ($slot->room_no)
                                                    <div class="text-2xs text-muted mt-1">
                                                        {{ __('Room:') }} <span class="font-medium text-ink">{{ $slot->room_no }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div class="rounded-md border border-dashed border-emerald-200 bg-emerald-50/40 p-2 text-center text-xs text-emerald-700">
                                                {{ __('Free Period') }}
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
                                        🍴 {{ __('Tiffin / Lunch Break (टिफिन ब्रेक)') }}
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
