@extends('layouts.admin')

@section('title', __('Edit routine: :class (Section :section)', ['class' => $section->schoolClass->name, 'section' => $section->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Timetable'), 'url' => route('admin.timetable.index', ['section_id' => $section->id, 'academic_year_id' => $year->id])],
        ['label' => __('Edit routine')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit routine: :class (Section :section)', ['class' => $section->schoolClass->name, 'section' => $section->name])" :description="__('Year: :year', ['year' => $year->name])" />

    @if ($errors->any())
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Please resolve the following scheduling conflicts:') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.timetable.update', $section) }}" id="routineForm" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')
        <input type="hidden" name="academic_year_id" value="{{ $year->id }}">

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">{{ __('Tip: Leave Subject and Teacher blank for free periods. Teachers cannot be double-booked at the same time.') }}</p>
            <button type="button" class="btn btn-secondary" data-timetable-copy-first-day
                    data-confirm="{{ __('This will copy Sunday\'s subjects, teachers, and rooms to Monday through Friday. Continue?') }}">
                <x-heroicon-o-document-duplicate class="size-4" aria-hidden="true" /> {{ __('Copy Sunday\'s subjects to Mon–Fri') }}
            </button>
        </div>

        <div class="card overflow-x-auto">
            <table class="w-full min-w-[66rem] table-fixed text-left text-sm">
                <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                    <tr>
                        <th class="sticky left-0 z-10 shadow-[inset_-1px_0_0_var(--color-line-soft)] w-32 bg-slate-50 px-4 py-3 font-medium">{{ __('Class period') }}</th>
                        @foreach ($days as $dayNum => $dayInfo)
                            <th class="border-l border-line-soft px-3 py-3 font-medium">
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
                                @php
                                    $slot = $grid->get("{$dayNum}_{$pNum}");
                                    $slotIndex = "{$dayNum}_{$pNum}";
                                @endphp
                                <td class="border-l border-line-soft px-3 py-3 align-top">
                                    <input type="hidden" name="slots[{{ $slotIndex }}][day_of_week]" value="{{ $dayNum }}" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                    <input type="hidden" name="slots[{{ $slotIndex }}][period_number]" value="{{ $pNum }}">
                                    <input type="hidden" name="slots[{{ $slotIndex }}][starts_at]" value="{{ $periodInfo['starts_at'] }}">
                                    <input type="hidden" name="slots[{{ $slotIndex }}][ends_at]" value="{{ $periodInfo['ends_at'] }}">

                                    <div class="space-y-1.5">
                                        <label for="slot-{{ $slotIndex }}-subject" class="sr-only">{{ __('Subject, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                        <select id="slot-{{ $slotIndex }}-subject" name="slots[{{ $slotIndex }}][subject_id]" class="form-select w-full" data-field="subject" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                            <option value="">{{ __('— No Subject —') }}</option>
                                            @foreach ($subjects as $sub)
                                                <option value="{{ $sub->id }}" @selected(old("slots.{$slotIndex}.subject_id", $slot?->subject_id) == $sub->id)>{{ $sub->name }}</option>
                                            @endforeach
                                        </select>

                                        <label for="slot-{{ $slotIndex }}-teacher" class="sr-only">{{ __('Teacher, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                        <select id="slot-{{ $slotIndex }}-teacher" name="slots[{{ $slotIndex }}][staff_id]" class="form-select w-full" data-field="teacher" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                            <option value="">{{ __('— No Teacher —') }}</option>
                                            @foreach ($teachers as $t)
                                                <option value="{{ $t->id }}" @selected(old("slots.{$slotIndex}.staff_id", $slot?->staff_id) == $t->id)>{{ $t->name }}</option>
                                            @endforeach
                                        </select>

                                        <label for="slot-{{ $slotIndex }}-room" class="sr-only">{{ __('Room, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                        <input id="slot-{{ $slotIndex }}-room" type="text" name="slots[{{ $slotIndex }}][room_no]" value="{{ old("slots.{$slotIndex}.room_no", $slot?->room_no) }}" placeholder="{{ __('Room No (e.g. 102)') }}" class="form-input" data-field="room" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                    </div>
                                </td>
                            @endforeach
                        </tr>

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

        <x-admin.form-actions :cancel="route('admin.timetable.index', ['section_id' => $section->id, 'academic_year_id' => $year->id])" :submit="__('Save Routine')" />
    </form>
@endsection
