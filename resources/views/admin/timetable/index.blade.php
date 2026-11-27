@extends('layouts.admin')

@section('title', __('Class Routine & Timetable'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Timetable')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Class Routine & Timetable')" :description="__('Weekly academic routine from Sunday to Friday for all classes and sections.')">
        <div class="flex flex-wrap items-center gap-2">
            @if ($selectedSection)
                <a href="{{ route('admin.timetable.print', ['section_id' => $selectedSection->id, 'academic_year_id' => $selectedYear?->id]) }}" target="_blank" class="btn btn-secondary">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>{{ __('Print Routine') }}</span>
                </a>
                @can('manage-timetable')
                    <a href="{{ route('admin.timetable.edit', [$selectedSection, 'academic_year_id' => $selectedYear?->id]) }}" class="btn btn-primary">
                        <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                        <span>{{ __('Edit Routine') }}</span>
                    </a>
                @endcan
            @endif
            <a href="{{ route('admin.timetable.teacher', ['academic_year_id' => $selectedYear?->id]) }}" class="btn btn-secondary">
                <x-heroicon-o-user-group class="size-4" aria-hidden="true" />
                <span>{{ __('Teacher Schedule') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Filter bar --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.timetable.index') }}" class="flex flex-wrap items-end gap-4">
            <div class="w-full sm:w-64">
                <label for="section_id" class="form-label">{{ __('Class & Section') }}</label>
                <select name="section_id" id="section_id" class="form-select w-full" onchange="this.form.submit()">
                    @foreach ($classes as $class)
                        <optgroup label="{{ $class->name }}">
                            @foreach ($class->sections as $sec)
                                <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>
                                    {{ __(':class — Section :section', ['class' => $class->name, 'section' => $sec->name]) }}
                                </option>
                            @endforeach
                        </optgroup>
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
                <button type="submit" class="btn btn-secondary">{{ __('View Routine') }}</button>
            </div>
        </form>
    </div>

    @if (! $selectedSection)
        <x-admin.empty :title="__('No classes or sections found')" :description="__('Please add classes and sections before managing timetables.')" icon="clock" />
    @else
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-slate-50 px-6 py-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink">
                        {{ __(':class (Section :section)', ['class' => $selectedSection->schoolClass->name, 'section' => $selectedSection->name]) }}
                    </h2>
                    <p class="text-xs text-muted">{{ __('Weekly Schedule · Sunday to Friday') }}</p>
                </div>
                <div class="text-xs font-medium text-muted">
                    {{ __('Academic Year: :year', ['year' => $selectedYear?->name ?? '—']) }}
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
                                        @if ($slot && $slot->subject)
                                            <div class="rounded-md border border-slate-200 bg-white p-2.5 shadow-2xs">
                                                <div class="font-semibold text-ink text-sm">{{ $slot->subject->name }}</div>
                                                @if ($slot->teacher)
                                                    <div class="text-xs text-slate-600 flex items-center gap-1 mt-1">
                                                        <x-heroicon-m-user class="size-3.5 text-muted inline shrink-0" />
                                                        <span class="truncate">{{ $slot->teacher->name }}</span>
                                                    </div>
                                                @endif
                                                @if ($slot->room_no)
                                                    <div class="text-2xs text-muted mt-1">
                                                        {{ __('Room:') }} <span class="font-medium text-ink">{{ $slot->room_no }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @elseif ($slot && $slot->type === 'break')
                                            <div class="rounded-md bg-amber-50 p-2 text-center text-xs font-medium text-amber-800">
                                                {{ __('Tiffin / Break') }}
                                            </div>
                                        @else
                                            <div class="rounded-md border border-dashed border-slate-200 p-2 text-center text-2xs text-muted">
                                                —
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>

                            {{-- Insert Tiffin break after Period 4 --}}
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
