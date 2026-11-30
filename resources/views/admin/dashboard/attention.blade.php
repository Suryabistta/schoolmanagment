{{--
    "Needs attention": what is waiting, with counts, each row a link to where it is dealt with
    (RoleDashboard::needsAttention). Only items with something waiting are listed; with none, an all-clear note.
--}}
@php($waiting = collect($attention)->where('count', '>', 0)->values())
<section class="card flex h-full flex-col" aria-labelledby="dash-attention">
    <div class="card-header">
        <h2 id="dash-attention" class="card-title">{{ __('Needs attention') }}</h2>
        @if ($waiting->isNotEmpty())
            <span class="badge badge-warning tabular-nums">{{ $waiting->sum('count') }}</span>
        @endif
    </div>
    @if ($waiting->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center px-5 py-10 text-center">
            <span class="grid size-11 place-items-center rounded-full bg-emerald-50 text-emerald-700"><x-heroicon-o-check class="size-5" aria-hidden="true" /></span>
            <p class="mt-3 text-sm font-medium text-ink">{{ __('All caught up') }}</p>
            <p class="mt-0.5 text-xs text-muted">{{ __('Nothing is waiting for you right now.') }}</p>
        </div>
    @else
        <ul class="divide-y divide-line-soft">
            @foreach ($waiting as $item)
                <li>
                    <a href="{{ $item['url'] }}" class="group flex items-center gap-3 px-5 py-3 transition-colors duration-150 hover:bg-slate-50/80">
                        <span class="grid size-8 shrink-0 place-items-center rounded-(--radius-control) bg-amber-50 text-amber-700"><x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="size-4" aria-hidden="true" /></span>
                        <span class="min-w-0 flex-1 text-sm text-ink">{{ $item['label'] }}</span>
                        <span class="text-sm font-semibold text-ink tabular-nums">{{ number_format($item['count']) }}</span>
                        <x-heroicon-m-chevron-right class="size-4 shrink-0 text-slate-400 transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
