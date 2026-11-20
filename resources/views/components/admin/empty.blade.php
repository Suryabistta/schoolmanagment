@props(['title', 'action' => null, 'actionLabel' => null, 'icon' => 'inbox'])
<div class="panel px-6 py-14 text-center">
    <x-dynamic-component :component="'heroicon-o-'.$icon" class="mx-auto size-9 text-slate-400" aria-hidden="true" />
    <p class="mt-3 font-medium text-ink">{{ $title }}</p>
    @if ($slot->isNotEmpty())<p class="mt-1 text-sm text-muted">{{ $slot }}</p>@endif
    @if ($action)<a href="{{ $action }}" class="btn btn-primary mt-5">{{ $actionLabel }}</a>@endif
</div>
