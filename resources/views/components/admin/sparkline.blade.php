{{--
    A tiny trend drawn on the server (no script): "line" (with a soft area under it) or "bar". It fills its box's
    width; give the box a height (default h-9). Colour is currentColor (text-brand by default). $label describes the
    trend for screen readers; with fewer than two values nothing is drawn.
--}}
@props(['values' => [], 'type' => 'line', 'label' => null])
@php
    $values = array_values(array_map('floatval', $values));
    $count = count($values);
    $width = 120;
    $height = 36;
    $max = $count ? max($values) : 0;
    $min = $type === 'bar' ? 0 : ($count ? min($values) : 0);
    $span = max($max - $min, 0.0001);
    // Lines keep 3 px free at the top and bottom so the stroke is never cut.
    $y = fn (float $v) => round($height - 3 - (($v - $min) / $span) * ($height - 6), 2);
    $x = fn (int $i) => $count > 1 ? round($i * $width / ($count - 1), 2) : 0;
    $points = collect($values)->map(fn ($v, $i) => $x($i).','.$y($v))->join(' ');
    $slot = $count ? $width / $count : $width;
@endphp
@if ($count >= 2)
    <svg viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" role="img" aria-label="{{ $label }}"
         {{ $attributes->class(['block h-9 w-full overflow-visible text-brand']) }}>
        @if ($type === 'bar')
            @foreach ($values as $i => $v)
                @php($barHeight = $max > 0 ? max(1.5, $v / $max * ($height - 2)) : 1.5)
                <rect x="{{ round($i * $slot + $slot * 0.18, 2) }}" y="{{ round($height - $barHeight, 2) }}" width="{{ round($slot * 0.64, 2) }}" height="{{ round($barHeight, 2) }}"
                      rx="1" fill="currentColor" @class(['opacity-30' => $i !== $count - 1, 'opacity-100' => $i === $count - 1])></rect>
            @endforeach
        @else
            <polygon points="0,{{ $height }} {{ $points }} {{ $width }},{{ $height }}" fill="currentColor" opacity="0.08"></polygon>
            <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"></polyline>
        @endif
    </svg>
@endif
