{{-- The filter bar above a list (GET): a search box with an icon, the slot's selects (no visible labels), Filter and Clear.
     "param" is the search box's query name ("q"; some lists read "search"). --}}
@props(['search' => '', 'placeholder' => null, 'param' => 'q'])
@php $placeholder ??= __('Search'); @endphp
<form method="GET" class="toolbar" role="search">
    @foreach (['sort', 'dir'] as $keep)
        @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
    @endforeach
    <div class="toolbar-search">
        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
        <label for="admin-q" class="sr-only">{{ $placeholder }}</label>
        <input id="admin-q" type="search" name="{{ $param }}" value="{{ $search }}" placeholder="{{ $placeholder }}" maxlength="100" class="form-input">
    </div>
    {{ $slot }}
    <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
    @if (request()->hasAny([$param, 'status', 'category', 'role', 'route', 'building', 'class', 'section', 'show', 'type', 'group']))
        <a href="{{ url()->current() }}" class="btn btn-ghost">{{ __('Clear') }}</a>
    @endif
</form>
