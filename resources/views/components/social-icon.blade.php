@props(['platform'])
@php
    $icon = match ($platform) {
        'facebook', 'instagram', 'youtube', 'tiktok', 'x' => 'si-'.$platform,
        default => 'heroicon-o-link',
    };
@endphp
<x-dynamic-component :component="$icon" {{ $attributes->merge(['class' => 'size-4', 'aria-hidden' => 'true']) }} />
