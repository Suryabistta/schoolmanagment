{{-- Search + filter bar (GET). Slot: extra <x-admin.select>-style controls without labels. --}}
@props(['search' => '', 'placeholder' => null])
@php $placeholder ??= __('Search'); @endphp
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2" role="search">
    @foreach (['sort', 'dir'] as $keep)
        @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
    @endforeach
    <label for="admin-q" class="sr-only">{{ $placeholder }}</label>
    <input id="admin-q" type="search" name="q" value="{{ $search }}" placeholder="{{ $placeholder }}" maxlength="100" class="form-input w-full sm:w-64">
    {{ $slot }}
    <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
    @if (request()->hasAny(['q', 'status', 'category', 'role', 'route', 'building']))
        <a href="{{ url()->current() }}" class="text-sm text-muted hover:text-ink">{{ __('Clear') }}</a>
    @endif
</form>
