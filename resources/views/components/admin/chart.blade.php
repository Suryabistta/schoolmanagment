{{--
    A Chart.js chart with an accessible table of the same numbers (screen readers, and a "Show data" toggle).
    $config: Chart.js config (colours may be "var(--viz-…)"); $format: null | "rs" | "pct";
    $table: ['head' => [...], 'rows' => [[...], ...]].
--}}
@props(['title', 'description' => null, 'config', 'format' => null, 'table' => null, 'height' => 'h-64', 'empty' => false])
<section {{ $attributes->merge(['class' => 'panel min-w-0 p-5']) }} x-data="{ showTable: false }">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="font-semibold text-ink">{{ $title }}</h2>
            @if ($description)<p class="mt-0.5 text-xs text-muted">{{ $description }}</p>@endif
        </div>
        @if ($table && ! $empty)
            <div class="flex shrink-0 gap-3">
                <button type="button" class="link-action text-xs" @click="showTable = !showTable" x-text="showTable ? @js(__('Show chart')) : @js(__('Show data'))">{{ __('Show data') }}</button>
                <button type="button" class="link-action text-xs" aria-label="{{ __('Download :title as CSV', ['title' => $title]) }}"
                        @click="const rows = [...$root.querySelectorAll('table tr')].map(tr => [...tr.children].map(c => '&quot;' + c.textContent.trim().replaceAll('&quot;', '&quot;&quot;') + '&quot;').join(','));
                                const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + rows.join('\n')], { type: 'text/csv' }));
                                a.download = @js(\Illuminate\Support\Str::slug($title)).concat('.csv'); a.click(); URL.revokeObjectURL(a.href);">CSV</button>
            </div>
        @endif
    </div>
    @if ($empty)
        <p class="mt-6 rounded-(--radius-control) bg-surface px-4 py-8 text-center text-sm text-muted">{{ $empty === true ? __('No data yet.') : $empty }}</p>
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
