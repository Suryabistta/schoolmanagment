{{--
    The band at the top of every dashboard, in the school's colour: who is signed in, the school, today's date
    (Bikram Sambat first, large; weekday and AD date under it) and a one-line summary of today as short chips.
    $summary: list<array{icon: string (heroicon mini), text: string}>.
--}}
@php
    $now = now();
    $nepali = app()->getLocale() === 'ne';
    $bs = \App\Services\Fees\BsCalendar::parts($now);
    $bsDay = $bs ? ($nepali ? \App\Services\Fees\BsCalendar::digits((string) $bs[2]) : $bs[2]) : $now->day;
    $bsMonth = $bs ? \App\Services\Fees\BsCalendar::monthLabel($bs[0], $bs[1]) : $now->translatedFormat('F Y');
    $ad = $now->copy()->locale(app()->getLocale());
@endphp
<section class="relative mb-6 overflow-hidden rounded-(--radius-band) bg-brand text-white shadow-(--shadow-soft)" aria-labelledby="dash-greeting">
    {{-- Two faint ridgelines along the bottom: the hills every Nepali school looks out on. --}}
    <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-20 w-full text-white sm:h-28" viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 120V78l70-18 55 14 80-40 60 22 70-46 45 20 62-44 58 34 74-20 62 38 86-30 58 26 80-22 70 30 88-18 72 16 58-10v118z" fill="currentColor" opacity="0.06"/>
        <path d="M0 120v-22l96-20 84 16 110-30 90 22 120-26 104 24 96-16 118 20 102-18 98 14 102-12 80 10v56z" fill="currentColor" opacity="0.06"/>
    </svg>
    <div class="relative flex flex-wrap items-end justify-between gap-x-8 gap-y-6 px-5 py-6 sm:px-8 sm:py-7">
        <div class="min-w-0 flex-1 basis-[22rem]">
            <p class="text-sm text-white/70">{{ $site['school_name'] }}</p>
            <h1 id="dash-greeting" class="mt-1 text-2xl leading-tight font-semibold tracking-tight sm:text-[1.875rem]">
                {{ __('Namaste, :name', ['name' => \Illuminate\Support\Str::before(trim(auth()->user()->name).' ', ' ')]) }}
            </h1>
            @if (! empty($summary))
                <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Today') }}">
                    @foreach ($summary as $line)
                        <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[0.8125rem] text-white ring-1 ring-white/15 ring-inset">
                            <x-dynamic-component :component="'heroicon-m-'.$line['icon']" class="size-4 shrink-0 text-white/70" aria-hidden="true" />
                            {{ $line['text'] }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <p class="flex items-center gap-3 sm:gap-4">
            <span class="text-5xl leading-none font-semibold tracking-tight tabular-nums sm:text-6xl">{{ $bsDay }}</span>
            <span class="leading-snug">
                <span class="block text-base font-semibold">{{ $bsMonth }}</span>
                <span class="block text-sm text-white/70">{{ $ad->translatedFormat('l') }}</span>
                <span class="block text-sm text-white/70">{{ $ad->translatedFormat('j F Y') }}</span>
            </span>
        </p>
    </div>
</section>
