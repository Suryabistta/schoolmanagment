{{--
    Getting started (App\Services\Dashboard\OnboardingChecklist), for school admins until every step is done.
    One compact card: progress ring, the next step and its button; the full list folds out. $expanded shows the
    list straight away (a new school with no students yet, where the setup is the whole page).
--}}
@php
    $done = collect($steps)->where('done', true)->count();
    $total = count($steps);
    $next = collect($steps)->firstWhere('done', false);
    $expanded ??= false;
    $circumference = 2 * M_PI * 22;
@endphp
<section class="card mb-6" x-data="{ open: @js($expanded) }" aria-labelledby="dash-checklist">
    <div class="flex flex-wrap items-center gap-x-5 gap-y-4 p-5">
        <div class="relative grid size-14 shrink-0 place-items-center" role="progressbar" aria-labelledby="dash-checklist-progress"
             aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}">
            <svg viewBox="0 0 48 48" class="absolute inset-0 size-14 -rotate-90" aria-hidden="true">
                <circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="4" class="text-slate-100" />
                <circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="text-emerald-600"
                        stroke-dasharray="{{ round($circumference, 2) }}" stroke-dashoffset="{{ round($circumference * (1 - ($total ? $done / $total : 0)), 2) }}" />
            </svg>
            <span class="relative text-sm font-semibold text-ink tabular-nums">{{ $done }}/{{ $total }}</span>
        </div>
        <div class="min-w-0 flex-1 basis-60">
            <h2 id="dash-checklist" class="card-title">{{ __('Getting started') }}</h2>
            <p class="mt-0.5 text-sm text-muted">
                <span id="dash-checklist-progress">{{ __(':done of :total steps done', ['done' => $done, 'total' => $total]) }}</span>@if ($next).
                    {{ __('Next:') }} <span class="font-medium text-ink">{{ $next['title'] }}</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($next && ! $expanded)
                <a href="{{ $next['url'] }}" class="btn btn-primary">{{ $next['action'] }}</a>
            @endif
            <button type="button" class="btn btn-ghost" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="dash-checklist-steps">
                {{ __('All steps') }} <x-heroicon-m-chevron-down class="size-4 transition-transform duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
            </button>
        </div>
    </div>

    <ol id="dash-checklist-steps" x-show="open" x-collapse.duration.200ms @unless ($expanded) x-cloak @endunless class="divide-y divide-line-soft border-t border-line-soft">
        @foreach ($steps as $step)
            @php($isNext = $next && $next['key'] === $step['key'])
            <li @class(['flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 sm:flex-nowrap', 'bg-brand-50/60' => $isNext])>
                @if ($step['done'])
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-emerald-600 text-white">
                        <x-heroicon-m-check class="size-4" aria-hidden="true" /><span class="sr-only">{{ __('Done:') }}</span>
                    </span>
                @else
                    <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold', 'bg-brand text-white' => $isNext, 'border border-slate-300 bg-white text-muted' => ! $isNext])>
                        {{ $loop->iteration }}<span class="sr-only">. {{ __('To do:') }}</span>
                    </span>
                @endif
                <span class="min-w-0 flex-1">
                    <span @class(['block text-sm font-medium', 'text-muted line-through decoration-slate-300' => $step['done'], 'text-ink' => ! $step['done']])>{{ $step['title'] }}</span>
                    @unless ($step['done'])<span class="block text-xs text-muted">{{ $step['hint'] }}</span>@endunless
                </span>
                <a href="{{ $step['url'] }}" @class(['btn btn-sm shrink-0', 'btn-primary' => $isNext, 'btn-secondary' => ! $isNext && ! $step['done'], 'btn-ghost' => $step['done']])>
                    {{ $step['done'] ? __('Open') : $step['action'] }}
                </a>
            </li>
        @endforeach
    </ol>
</section>
