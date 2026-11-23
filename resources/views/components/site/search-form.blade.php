@props(['action', 'value' => '', 'placeholder' => null, 'keep' => []])
@php $placeholder ??= __('Search'); @endphp
<form method="GET" action="{{ $action }}" role="search" class="relative w-full sm:max-w-xs">
    @foreach ($keep as $name => $v)
        @if (filled($v))<input type="hidden" name="{{ $name }}" value="{{ $v }}">@endif
    @endforeach
    <label for="site-search" class="sr-only">{{ $placeholder }}</label>
    <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
    <input id="site-search" type="search" name="q" value="{{ $value }}" placeholder="{{ $placeholder }}" maxlength="100"
           class="h-11 w-full rounded-(--radius-control) border border-slate-300 bg-white pr-3 pl-10 text-sm focus:border-link focus:ring-2 focus:ring-link/20 focus:outline-none">
</form>
