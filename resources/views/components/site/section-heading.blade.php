@props(['title', 'subtitle' => null, 'link' => null, 'linkLabel' => null, 'inverse' => false])
<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="max-w-2xl">
        <h2 @class(['text-2xl font-semibold tracking-tight text-balance sm:text-3xl', 'text-brand' => ! $inverse, 'text-white' => $inverse])>{{ $title }}</h2>
        @if ($subtitle)
            <p @class(['mt-3 leading-relaxed', 'text-muted' => ! $inverse, 'text-white/75' => $inverse])>{{ $subtitle }}</p>
        @endif
    </div>
    @if ($link)
        <a href="{{ $link }}" @class(['shrink-0 text-sm font-semibold underline-offset-4 hover:underline', 'text-link' => ! $inverse, 'text-gold-bright' => $inverse])>{{ $linkLabel }}</a>
    @endif
</div>
