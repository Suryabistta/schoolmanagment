@php($statusDot = ['good' => 'var(--viz-good)', 'warning' => 'var(--viz-warning)', 'serious' => 'var(--viz-serious)'])
@php($statusText = ['good' => __('On track'), 'warning' => __('Needs attention'), 'serious' => __('Low')])
<div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
    @foreach ($kpis as $k)
        @php($tag = $k['url'] ? 'a' : 'div')
        <{{ $tag }} @if ($k['url']) href="{{ $k['url'] }}" @endif class="panel block p-4 {{ $k['url'] ? 'transition hover:border-link' : '' }}">
            <p class="text-xs text-muted">{{ $k['label'] }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink sm:text-2xl">{{ $k['value'] }}</p>
            @if ($k['status'] || $k['hint'])
                <p class="mt-1 flex items-center gap-1.5 text-xs text-muted">
                    @if ($k['status'])<span class="inline-block size-2 shrink-0 rounded-full" style="background: {{ $statusDot[$k['status']] }}" aria-hidden="true"></span><span class="sr-only">{{ $statusText[$k['status']] }}:</span>@endif
                    <span class="truncate">{{ $k['hint'] ?? $statusText[$k['status']] }}</span>
                </p>
            @endif
        </{{ $tag }}>
    @endforeach
</div>
