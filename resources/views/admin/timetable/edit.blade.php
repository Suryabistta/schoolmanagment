@extends('layouts.admin')

@section('title', __('Edit Routine - :class (:section)', ['class' => $section->schoolClass->name, 'section' => $section->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Timetable'), 'url' => route('admin.timetable.index', ['section_id' => $section->id, 'academic_year_id' => $year->id])],
        ['label' => __('Edit Routine')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit Routine: :class (Section :section)', ['class' => $section->schoolClass->name, 'section' => $section->name])" :description="__('Year: :year · Configure period slots and assign subjects & teachers.', ['year' => $year->name])">
        <a href="{{ route('admin.timetable.index', ['section_id' => $section->id, 'academic_year_id' => $year->id]) }}" class="btn btn-secondary">
            {{ __('Cancel') }}
        </a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please resolve the following scheduling conflicts:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.timetable.update', $section) }}" id="routineForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="academic_year_id" value="{{ $year->id }}">

        <div class="card p-4 mb-4 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
            <div class="text-xs text-muted">
                {{ __('Tip: Leave Subject and Teacher blank for free periods. Teachers cannot be double-booked at the same time.') }}
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="copySundayToAll()">
                    📋 {{ __('Copy Sunday\'s subjects to Mon–Fri') }}
                </button>
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-check class="size-4" aria-hidden="true" />
                    <span>{{ __('Save Routine') }}</span>
                </button>
            </div>
        </div>

        <div class="space-y-6">
            @foreach ($days as $dayNum => $dayInfo)
                <div class="card overflow-hidden">
                    <div class="bg-slate-100/90 border-b border-border px-5 py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-primary/10 font-bold text-xs text-primary">
                                {{ $dayNum }}
                            </span>
                            <span class="font-bold text-ink text-sm sm:text-base">{{ __($dayInfo['en']) }}</span>
                            @unless (app()->isLocale('ne'))<span class="text-xs text-muted">({{ $dayInfo['np'] }})</span>@endunless
                        </div>
                        <span class="text-2xs uppercase tracking-wider text-muted font-medium">{{ __('8 Periods') }}</span>
                    </div>

                    <div class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($periods as $periodInfo)
                            @php
                                $pNum = $periodInfo['period'];
                                $slot = $grid->get("{$dayNum}_{$pNum}");
                                $slotIndex = "{$dayNum}_{$pNum}";
                            @endphp
                            <div class="rounded-lg border border-border bg-slate-50/50 p-3 space-y-2.5 hover:border-slate-300">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-ink">{{ __('Period :number', ['number' => $pNum]) }}</span>
                                    <span class="text-2xs text-muted">{{ $periodInfo['starts_at'] }} - {{ $periodInfo['ends_at'] }}</span>
                                </div>

                                <input type="hidden" name="slots[{{ $slotIndex }}][day_of_week]" value="{{ $dayNum }}" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                <input type="hidden" name="slots[{{ $slotIndex }}][period_number]" value="{{ $pNum }}">
                                <input type="hidden" name="slots[{{ $slotIndex }}][starts_at]" value="{{ $periodInfo['starts_at'] }}">
                                <input type="hidden" name="slots[{{ $slotIndex }}][ends_at]" value="{{ $periodInfo['ends_at'] }}">

                                <div>
                                    <label for="slot-{{ $slotIndex }}-subject" class="sr-only">{{ __('Subject, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                    <select id="slot-{{ $slotIndex }}-subject" name="slots[{{ $slotIndex }}][subject_id]" class="form-select w-full text-xs" data-field="subject" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                        <option value="">{{ __('— No Subject —') }}</option>
                                        @foreach ($subjects as $sub)
                                            <option value="{{ $sub->id }}" @selected(old("slots.{$slotIndex}.subject_id", $slot?->subject_id) == $sub->id)>
                                                {{ $sub->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="slot-{{ $slotIndex }}-teacher" class="sr-only">{{ __('Teacher, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                    <select id="slot-{{ $slotIndex }}-teacher" name="slots[{{ $slotIndex }}][staff_id]" class="form-select w-full text-xs" data-field="teacher" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                        <option value="">{{ __('— No Teacher —') }}</option>
                                        @foreach ($teachers as $t)
                                            <option value="{{ $t->id }}" @selected(old("slots.{$slotIndex}.staff_id", $slot?->staff_id) == $t->id)>
                                                {{ $t->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="slot-{{ $slotIndex }}-room" class="sr-only">{{ __('Room, :day period :period', ['day' => __($dayInfo['en']), 'period' => $pNum]) }}</label>
                                    <input id="slot-{{ $slotIndex }}-room" type="text" name="slots[{{ $slotIndex }}][room_no]" value="{{ old("slots.{$slotIndex}.room_no", $slot?->room_no) }}" placeholder="{{ __('Room No (e.g. 102)') }}" class="form-input w-full text-xs" data-field="room" data-day="{{ $dayNum }}" data-period="{{ $pNum }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('admin.timetable.index', ['section_id' => $section->id, 'academic_year_id' => $year->id]) }}" class="btn btn-secondary">
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                <x-heroicon-o-check class="size-4" aria-hidden="true" />
                <span>{{ __('Save Routine') }}</span>
            </button>
        </div>
    </form>

    <script>
        function copySundayToAll() {
            if (!confirm(@js(__('This will copy Sunday\'s subjects, teachers, and rooms to Monday through Friday. Continue?')))) {
                return;
            }

            for (let period = 1; period <= 8; period++) {
                const sunSubject = document.querySelector(`select[data-field="subject"][data-day="1"][data-period="${period}"]`)?.value || '';
                const sunTeacher = document.querySelector(`select[data-field="teacher"][data-day="1"][data-period="${period}"]`)?.value || '';
                const sunRoom = document.querySelector(`input[data-field="room"][data-day="1"][data-period="${period}"]`)?.value || '';

                for (let day = 2; day <= 6; day++) {
                    const subSelect = document.querySelector(`select[data-field="subject"][data-day="${day}"][data-period="${period}"]`);
                    const teacherSelect = document.querySelector(`select[data-field="teacher"][data-day="${day}"][data-period="${period}"]`);
                    const roomInput = document.querySelector(`input[data-field="room"][data-day="${day}"][data-period="${period}"]`);

                    if (subSelect) subSelect.value = sunSubject;
                    if (teacherSelect) teacherSelect.value = sunTeacher;
                    if (roomInput) roomInput.value = sunRoom;
                }
            }
        }
    </script>
@endsection
