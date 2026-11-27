{{--
    A headline figure tile (dashboards): label and icon on top, the value, a note (default slot) and an optional
    trend at the bottom (slot "trend": x-admin.sparkline or a progress bar), so tiles in one grid row line up.
    href makes the whole tile a link. ghost: a dashed placeholder for a figure the school has no data for yet.
--}}
@props(['label', 'value' => null, 'icon' => null, 'href' => null, 'ghost' => false])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['card kpi h-full', 'card-interactive' => $href && ! $ghost, 'border-dashed bg-white/60 shadow-none' => $ghost]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="kpi-label">{{ $label }}</p>
        @if ($icon)
            <span @class(['icon-chip', 'bg-slate-100 text-slate-400' => $ghost])><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" /></span>
        @endif
    </div>
    <p @class(['kpi-value', 'text-slate-300' => $ghost])>{{ $value ?? '—' }}</p>
    @if ($slot->isNotEmpty())
        <div class="kpi-note -mt-1 space-y-0.5">{{ $slot }}</div>
    @endif
    @isset($trend)
        <div class="mt-auto pt-1">{{ $trend }}</div>
    @endisset
</{{ $tag }}>
