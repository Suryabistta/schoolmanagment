{{-- Sortable column header. Uses ?sort=column&dir=asc|desc, keeping other query parameters. --}}
@props(['column', 'label'])
@php
    $active = request('sort') === $column;
    $dir = $active && request('dir') === 'asc' ? 'desc' : 'asc';
@endphp
<a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-ink">
    {{ $label }}
    @if ($active)
        <x-dynamic-component :component="request('dir') === 'asc' ? 'heroicon-m-chevron-up' : 'heroicon-m-chevron-down'" class="size-3.5" aria-hidden="true" />
        <span class="sr-only">{{ request('dir') === 'asc' ? __('(sorted ascending)') : __('(sorted descending)') }}</span>
    @endif
</a>
