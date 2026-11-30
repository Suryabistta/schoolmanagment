{{-- Nothing to list yet: an icon, one line saying so, a hint (slot) and what to do next (action; actionIcon defaults to a plus, null for none). --}}
@props(['title', 'action' => null, 'actionLabel' => null, 'actionIcon' => 'plus', 'icon' => 'inbox'])
<div {{ $attributes->class('panel empty-state') }}>
    <span class="empty-state-icon"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6" aria-hidden="true" /></span>
    <p class="mt-4 text-[0.9375rem] font-semibold text-ink">{{ $title }}</p>
    @if ($slot->isNotEmpty())<p class="mt-1 max-w-md text-sm text-muted">{{ $slot }}</p>@endif
    @if ($action)<a href="{{ $action }}" class="btn btn-primary mt-5">@if ($actionIcon)<x-dynamic-component :component="'heroicon-o-'.$actionIcon" class="size-4" aria-hidden="true" />@endif {{ $actionLabel }}</a>@endif
</div>
