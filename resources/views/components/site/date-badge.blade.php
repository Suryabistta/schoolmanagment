{{-- Calendar-style day/month block for events. Shows BS month under the AD date when BS display is on. --}}
@props(['date'])
@php $bs = setting('date_display') !== 'ad' ? \App\Support\NepaliDate::bs($date, 'j F', app()->getLocale() === 'ne' ? 'np' : 'en') : null; @endphp
<div {{ $attributes->merge(['class' => 'flex w-[4.75rem] shrink-0 flex-col items-center rounded-(--radius-control) border border-line bg-white py-2 text-center']) }}>
    <span class="text-xs font-semibold text-gold-ink">{{ $date->copy()->locale(app()->getLocale())->translatedFormat('M') }}</span>
    <span class="text-2xl leading-none font-semibold text-brand tabular-nums">{{ $date->format('j') }}</span>
    @if ($bs)
        <span class="mt-1 px-1 text-[0.6875rem] leading-tight whitespace-nowrap text-muted">{{ $bs }}</span>
    @endif
</div>
