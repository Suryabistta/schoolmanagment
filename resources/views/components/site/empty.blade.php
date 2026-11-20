@props(['title', 'icon' => 'inbox'])
<div {{ $attributes->merge(['class' => 'rounded-(--radius-card) border border-dashed border-slate-300 bg-white px-6 py-14 text-center']) }}>
    <x-dynamic-component :component="'heroicon-o-'.$icon" class="mx-auto size-9 text-slate-400" aria-hidden="true" />
    <p class="mt-3 font-medium text-ink">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 text-sm text-muted">{{ $slot }}</div>
    @endif
</div>
