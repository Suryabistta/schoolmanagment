@extends('layouts.admin')

@section('title', __('Timetable'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Timetable')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Timetable')">
        @if ($selectedSection)
            <a href="{{ route('admin.timetable.print', ['section_id' => $selectedSection->id, 'academic_year_id' => $selectedYear?->id]) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-printer class="size-4" aria-hidden="true" /> {{ __('Print routine') }}</a>
            @can('manage-timetable')
                <a href="{{ route('admin.timetable.edit', [$selectedSection, 'academic_year_id' => $selectedYear?->id]) }}" class="btn btn-primary"><x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> {{ __('Edit routine') }}</a>
            @endcan
        @endif
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.timetable.index') }}" class="toolbar">
        <label for="section_id" class="sr-only">{{ __('Class & Section') }}</label>
        <select name="section_id" id="section_id" class="form-select w-full sm:w-64" data-auto-submit>
            @foreach ($classes as $class)
                <optgroup label="{{ $class->name }}">
                    @foreach ($class->sections as $sec)
                        <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ __(':class — Section :section', ['class' => $class->name, 'section' => $sec->name]) }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <label for="academic_year_id" class="sr-only">{{ __('Academic Year') }}</label>
        <select name="academic_year_id" id="academic_year_id" class="form-select" data-auto-submit>
            @foreach ($academicYears as $y)
                <option value="{{ $y->id }}" @selected($selectedYear?->id === $y->id)>{{ $y->name }} {{ $y->is_current ? __('(Current)') : '' }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>

    @if (! $selectedSection)
        <x-admin.empty :title="__('No classes or sections found')" icon="clock">{{ __('Please add classes and sections before managing timetables.') }}</x-admin.empty>
    @else
        <section class="card" aria-labelledby="h-routine">
            <div class="card-header">
                <div>
                    <h2 id="h-routine" class="card-title">{{ __(':class (Section :section)', ['class' => $selectedSection->schoolClass->name, 'section' => $selectedSection->name]) }}</h2>
                    <p class="card-subtitle">{{ __('Weekly Schedule · Sunday to Friday') }}</p>
                </div>
                <p class="text-xs text-muted">{{ __('Academic Year: :year', ['year' => $selectedYear?->name ?? '—']) }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] table-fixed text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th class="sticky left-0 z-10 shadow-[inset_-1px_0_0_var(--color-line-soft)] w-32 bg-slate-50 px-4 py-3 font-medium">{{ __('Class period') }}</th>
                            @foreach ($days as $dayNum => $dayInfo)
                                <th class="border-l border-line-soft px-4 py-3 font-medium">
                                    <span class="text-ink">{{ __($dayInfo['en']) }}</span>
                                    @unless (app()->isLocale('ne'))<span class="ml-1 font-normal" lang="ne">{{ $dayInfo['np'] }}</span>@endunless
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($periods as $periodInfo)
                            @php $pNum = $periodInfo['period']; @endphp
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 shadow-[inset_-1px_0_0_var(--color-line-soft)] bg-white px-4 py-3 text-left align-top font-normal">
                                    <span class="block font-medium text-ink">{{ __('Period :number', ['number' => $pNum]) }}</span>
                                    <span class="block text-xs whitespace-nowrap text-muted tabular-nums">{{ $periodInfo['starts_at'] }} – {{ $periodInfo['ends_at'] }}</span>
                                </th>
                                @foreach ($days as $dayNum => $dayInfo)
                                    @php $slot = $grid->get("{$dayNum}_{$pNum}"); @endphp
                                    <td class="border-l border-line-soft px-4 py-3 align-top">
                                        @if ($slot && $slot->subject)
                                            <span class="block font-medium text-ink">{{ $slot->subject->name }}</span>
                                            @if ($slot->teacher)<span class="block truncate text-xs text-muted">{{ $slot->teacher->name }}</span>@endif
                                            @if ($slot->room_no)<span class="block text-xs text-muted">{{ __('Room:') }} {{ $slot->room_no }}</span>@endif
                                        @elseif ($slot && $slot->type === 'break')
                                            <span class="badge badge-warning">{{ __('Tiffin / Break') }}</span>
                                        @else
                                            <span class="text-slate-300" aria-hidden="true">—</span><span class="sr-only">{{ __('Free Period') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>

                            {{-- The tiffin break after period 4. --}}
                            @if ($pNum === 4)
                                <tr class="bg-amber-50">
                                    <th scope="row" class="sticky left-0 z-10 shadow-[inset_-1px_0_0_var(--color-line-soft)] bg-amber-50 px-4 py-2 text-left text-xs font-normal whitespace-nowrap text-amber-900 tabular-nums">13:00 – 13:45</th>
                                    <td colspan="6" class="px-4 py-2 text-center text-xs font-medium text-amber-900">{{ __('Tiffin / Lunch Break (टिफिन ब्रेक)') }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
