{{-- Headline figure tiles (analytics and the dashboard): label, value, then a status dot and hint. Tiles with a url open that page. --}}
@php
    $statusDot = ['good' => 'var(--viz-good)', 'warning' => 'var(--viz-warning)', 'serious' => 'var(--viz-serious)'];
    $statusText = ['good' => __('On track'), 'warning' => __('Needs attention'), 'serious' => __('Low')];
    // Rows stay full. Phones (2 columns): a long figure (an amount) takes the whole row, and so does a tile left
    // alone on its row. Large screens (4 columns): the tiles of a short last row widen to fill it.
    $kpis = array_values($kpis);
    $tileCount = count($kpis);
    $phoneWide = [];
    $column = 0;
    foreach ($kpis as $index => $kpi) {
        if (mb_strlen((string) $kpi['value']) > 9) {
            if ($column === 1) {
                $phoneWide[$index - 1] = true;
            }
            $phoneWide[$index] = true;
            $column = 0;
        } else {
            $column = 1 - $column;
        }
    }
    if ($column === 1) {
        $phoneWide[$tileCount - 1] = true;
    }
    $lastRow = $tileCount % 4;
    $spanFor = function (int $index) use ($tileCount, $lastRow, $phoneWide): array {
        $inLastRow = $lastRow && $index >= $tileCount - $lastRow;
        $wide = $inLastRow && ($lastRow === 2 || ($lastRow === 3 && $index === $tileCount - 1));

        return [
            'col-span-2' => $phoneWide[$index] ?? false,
            'lg:col-span-1' => ($phoneWide[$index] ?? false) && ! $wide && ! ($inLastRow && $lastRow === 1),
            'lg:col-span-2' => $wide,
            'lg:col-span-4' => $inLastRow && $lastRow === 1,
        ];
    };
@endphp
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ($kpis as $k)
        @php($tag = $k['url'] ? 'a' : 'div')
        <{{ $tag }} @if ($k['url']) href="{{ $k['url'] }}" @endif @class(['card kpi', 'card-interactive' => $k['url'], ...$spanFor($loop->index)])>
            <p class="kpi-label">{{ __($k['label']) }}</p>
            <p class="kpi-value break-words">{{ $k['value'] }}</p>
            @if ($k['status'] || $k['hint'])
                <p class="kpi-note mt-auto flex min-w-0 items-center gap-1.5">
                    @if ($k['status'])<span class="inline-block size-2 shrink-0 rounded-full" style="background: {{ $statusDot[$k['status']] }}" aria-hidden="true"></span><span class="sr-only">{{ $statusText[$k['status']] }}:</span>@endif
                    <span class="truncate">{{ $k['hint'] ?? $statusText[$k['status']] }}</span>
                </p>
            @endif
        </{{ $tag }}>
    @endforeach
</div>
