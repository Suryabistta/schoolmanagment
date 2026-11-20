{{-- Image with a branded fallback when none is uploaded. Lazy by default; pass :eager="true" above the fold. --}}
@props(['src' => null, 'alt' => '', 'icon' => 'photo', 'eager' => false])
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" @if (! $eager) loading="lazy" @endif decoding="async"
         {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => 'grid place-items-center bg-brand-50']) }} role="img" aria-label="{{ $alt }}">
        <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-10 text-brand/25" aria-hidden="true" />
    </div>
@endif
