{{-- Image with a branded fallback when none is uploaded: the school's colours, a Dhaka-weave lattice and a large
     icon badge, or initials when :initials is given (people). :seed varies the gradient so a grid of fallbacks
     doesn't look cloned. Lazy by default; pass :eager="true" above the fold. --}}
@props(['src' => null, 'alt' => '', 'icon' => 'photo', 'eager' => false, 'initials' => null, 'seed' => null])
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" @if (! $eager) loading="lazy" @endif decoding="async"
         {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    @php
        $letters = null;
        if (filled($initials)) {
            // First and last word, skipping honorifics such as "Dr." or "Mrs.".
            $words = array_values(array_filter(preg_split('/\s+/u', trim($initials)), fn ($w) => $w !== '' && ! str_ends_with($w, '.')));
            $picked = count($words) > 1 ? [$words[0], end($words)] : $words;
            $letters = implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), $picked));
        }
        $variant = crc32((string) ($seed ?? ($alt ?: ($initials ?: $icon)))) % 4;
    @endphp
    <div {{ $attributes->class(['img-fallback', 'img-fallback-'.$variant => $variant > 0]) }}
         @if ($alt) role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif>
        @if ($letters)
            <span class="img-fallback-initials" aria-hidden="true">{{ $letters }}</span>
        @else
            <span class="img-fallback-badge" aria-hidden="true">
                <x-dynamic-component :component="'heroicon-o-'.$icon" />
            </span>
        @endif
    </div>
@endif
