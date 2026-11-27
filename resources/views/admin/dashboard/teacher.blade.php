{{-- A teacher's day (App\Services\Dashboard\RoleDashboard::teacher). Null blocks: module off or not allowed. --}}
<div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    @if ($today['attendance'] !== null || $today['holiday'])
        <section class="panel p-5" aria-labelledby="dash-attendance">
            <h2 id="dash-attendance" class="font-semibold text-ink">{{ __('Attendance to take today') }}</h2>
            @if ($today['holiday'])
                <p class="mt-3 text-sm text-muted">{{ __('No school today: :holiday.', ['holiday' => $today['holiday']]) }}</p>
            @elseif ($today['attendance']->isEmpty())
                <p class="mt-3 flex items-center gap-2 text-sm text-emerald-800"><x-heroicon-o-check-circle class="size-5" aria-hidden="true" /> {{ __('All your registers are done for today.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($today['attendance'] as $section)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span><span class="font-medium text-ink">{{ $section['label'] }}</span> <span class="text-xs text-muted">{{ trans_choice(':count student|:count students', $section['students'], ['count' => $section['students']]) }}</span></span>
                            <a href="{{ $section['url'] }}" class="btn btn-primary shrink-0">{{ __('Take attendance') }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if ($today['timetable'] !== null)
        <section class="panel p-5" aria-labelledby="dash-periods">
            <div class="flex items-center justify-between gap-3">
                <h2 id="dash-periods" class="font-semibold text-ink">{{ __('Your periods today') }}</h2>
                <a href="{{ route('admin.timetable.teacher') }}" class="text-sm text-link hover:underline">{{ __('Full week') }}</a>
            </div>
            @if ($today['timetable']->isEmpty())
                <p class="mt-3 text-sm text-muted">{{ __('No periods in your timetable today.') }}</p>
            @else
                <ol class="mt-3 divide-y divide-line text-sm">
                    @foreach ($today['timetable'] as $slot)
                        <li class="flex items-center gap-3 py-2">
                            <span class="w-24 shrink-0 font-mono text-xs text-muted">{{ $slot->formattedTimeRange() }}</span>
                            <span class="min-w-0">
                                <span class="block font-medium text-ink">{{ $slot->subject?->name ?? __('Period :number', ['number' => $slot->period_number]) }}</span>
                                <span class="block text-xs text-muted">{{ collect([$slot->section?->label(), $slot->room_no ? __('Room :room', ['room' => $slot->room_no]) : null])->filter()->join(' · ') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif

    @if ($today['marks'] !== null && $today['marks']->isNotEmpty())
        <section class="panel p-5" aria-labelledby="dash-marks">
            <h2 id="dash-marks" class="font-semibold text-ink">{{ __('Marks to enter') }}</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($today['marks'] as $item)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="min-w-0">
                            <span class="block font-medium text-ink">{{ $item['label'] }}</span>
                            <span class="block text-xs text-muted">{{ __(':entered of :students entered', ['entered' => $item['entered'], 'students' => $item['students']]) }}</span>
                        </span>
                        <a href="{{ $item['url'] }}" class="btn btn-secondary shrink-0">{{ __('Enter marks') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($today['sms'])
        <a href="{{ route('admin.messaging.compose') }}" class="panel flex items-center gap-3 p-5 hover:border-link">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand"><x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" /></span>
            <span>
                <span class="block font-semibold text-ink">{{ __('Send an SMS to your class\'s parents') }}</span>
                <span class="block text-sm text-muted">{{ __('A reminder or notice to the guardians of the sections you are class teacher of.') }}</span>
            </span>
        </a>
    @endif

    @if ($today['leave'])
        <a href="{{ route('admin.attendance.leave.index') }}" class="panel flex items-center justify-between gap-3 p-5 hover:border-link">
            <span>
                <span class="block font-semibold text-ink">{{ __('Leave requests to decide') }}</span>
                <span class="block text-sm text-muted">{{ __('From parents of students in your class.') }}</span>
            </span>
            <span class="rounded-full bg-amber-50 px-3 py-1 text-lg font-semibold text-amber-900 tabular-nums">{{ $today['leave'] }}</span>
        </a>
    @endif
</div>
