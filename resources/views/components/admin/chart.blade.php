{{--
    A Chart.js chart with an accessible table of the same numbers (screen readers, and a "Show data" toggle).
    $config: Chart.js config (colours may be "var(--viz-…)"); $format: null | "rs" | "pct";
    $table: ['head' => [...], 'rows' => [[...], ...]].
--}}
@props(['title', 'description' => null, 'config', 'format' => null, 'table' => null, 'height' => 'h-64', 'empty' => false, 'figure' => null, 'link' => null, 'linkLabel' => null, 'tools' => true])
{{-- Optional: $figure, a headline number shown under the title (e.g. the period's total); $link / $linkLabel, a page with more;
     :tools="false" hides "Show data" and CSV (the table stays for screen readers). --}}
<section {{ $attributes->merge(['class' => 'panel flex min-w-0 flex-col p-5']) }} x-data="{ showTable: false }">
    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
        <div class="min-w-0 flex-1">
            <h2 class="card-title">{{ $title }}</h2>
            @if ($description)<p class="card-subtitle">{{ $description }}</p>@endif
            @if ($figure !== null)<p class="mt-2 text-xl font-semibold tracking-tight text-ink tabular-nums">{{ $figure }}</p>@endif
        </div>
        <div class="flex shrink-0 items-center gap-3">
            @if ($tools && $table && ! $empty)
                <button type="button" class="link-action text-xs" @click="showTable = !showTable" x-text="showTable ? @js(__('Show chart')) : @js(__('Show data'))">{{ __('Show data') }}</button>
                <button type="button" class="link-action text-xs" aria-label="{{ __('Download :title as CSV', ['title' => $title]) }}"
                        @click="const rows = [...$root.querySelectorAll('table tr')].map(tr => [...tr.children].map(c => '&quot;' + c.textContent.trim().replaceAll('&quot;', '&quot;&quot;') + '&quot;').join(','));
                                const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + rows.join('\n')], { type: 'text/csv' }));
                                a.download = @js(\Illuminate\Support\Str::slug($title)).concat('.csv'); a.click(); URL.revokeObjectURL(a.href);">CSV</button>
            @endif
            @if ($link)<a href="{{ $link }}" class="card-link text-xs">{{ $linkLabel }} <x-heroicon-m-arrow-right class="size-3.5" aria-hidden="true" /></a>@endif
        </div>
    </div>
    @if ($empty)
        <p class="mt-4 grid flex-1 place-items-center rounded-(--radius-control) bg-surface px-4 py-10 text-center text-sm text-muted">{{ $empty === true ? __('No data yet.') : $empty }}</p>
    @else
        <div class="relative mt-4 {{ $height }}" x-show="!showTable" x-data="chart(@js($config), @js($format))">
            <div x-show="!ready" x-transition:leave.opacity.duration.200ms class="absolute inset-0 flex items-end gap-2 px-1 pb-1" aria-hidden="true">
                @foreach ([45, 70, 55, 85, 60, 75, 40] as $bar)<span class="skeleton flex-1" style="height: {{ $bar }}%"></span>@endforeach
            </div>
            <canvas x-ref="canvas" role="img" aria-label="{{ $title }}{{ $description ? ': '.$description : '' }}"></canvas>
        </div>
        @if ($table)
            <div class="mt-4 overflow-x-auto" :class="showTable ? '' : 'sr-only'">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-muted"><tr>@foreach ($table['head'] as $h)<th class="py-1.5 pr-4 font-medium">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>@foreach ($table['rows'] as $row)<tr class="border-t border-line">@foreach ($row as $cell)<td class="py-1.5 pr-4 tabular-nums">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                </table>
            </div>
        @endif
    @endif
</section>
