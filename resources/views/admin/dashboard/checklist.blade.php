{{-- Getting-started list for school admins (App\Services\Dashboard\OnboardingChecklist). --}}
@php
    $done = collect($steps)->where('done', true)->count();
    $total = count($steps);
    $next = collect($steps)->firstWhere('done', false);
@endphp
<section class="panel mb-8 p-5 sm:p-6" aria-labelledby="dash-checklist">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="dash-checklist" class="text-lg font-semibold text-ink">{{ $allDone ? __('Your school is set up') : __('Getting started') }}</h2>
            <p class="mt-1 text-sm text-muted">
                {{ $allDone ? __('Every step is done. You can hide this list now.') : __('Do these steps in order. Each one ticks itself when it is done.') }}
            </p>
        </div>
        @if ($allDone)
            <form method="POST" action="{{ route('admin.onboarding.dismiss') }}">@csrf<button type="submit" class="btn btn-secondary">{{ __('Hide this list') }}</button></form>
        @endif
    </div>

    <div class="mt-4">
        <div class="flex items-center justify-between text-xs text-muted">
            <span id="dash-checklist-progress">{{ __(':done of :total steps done', ['done' => $done, 'total' => $total]) }}</span>
            <span class="tabular-nums" aria-hidden="true">{{ $total ? round($done / $total * 100) : 0 }}%</span>
        </div>
        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface" role="progressbar" aria-labelledby="dash-checklist-progress"
             aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}">
            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></div>
        </div>
    </div>

    <ol class="mt-5 space-y-2">
        @foreach ($steps as $step)
            @php($isNext = $next && $next['key'] === $step['key'])
            <li @class(['flex flex-wrap items-center gap-3 rounded-(--radius-control) border p-3 sm:flex-nowrap', 'border-brand/40 bg-brand-50' => $isNext, 'border-line' => ! $isNext])>
                @if ($step['done'])
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-emerald-600 text-white">
                        <x-heroicon-o-check class="size-4" aria-hidden="true" /><span class="sr-only">{{ __('Done:') }}</span>
                    </span>
                @else
                    <span class="grid size-7 shrink-0 place-items-center rounded-full border border-slate-300 bg-white text-xs font-semibold text-muted">
                        {{ $loop->iteration }}<span class="sr-only">. {{ __('To do:') }}</span>
                    </span>
                @endif
                <span class="min-w-0 flex-1">
                    <span @class(['block text-sm font-medium', 'text-muted line-through' => $step['done'], 'text-ink' => ! $step['done']])>{{ $step['title'] }}</span>
                    @unless ($step['done'])<span class="block text-xs text-muted">{{ $step['hint'] }}</span>@endunless
                </span>
                <a href="{{ $step['url'] }}" @class(['btn shrink-0', 'btn-primary' => $isNext, 'btn-secondary' => ! $isNext])>
                    {{ $step['done'] ? __('Open') : $step['action'] }}
                </a>
            </li>
        @endforeach
    </ol>
</section>
