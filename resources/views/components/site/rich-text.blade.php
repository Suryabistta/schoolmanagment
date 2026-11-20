{{-- CMS HTML. Safe to print raw: it is sanitized on save by App\Casts\CleanHtml. --}}
@props(['html'])
@if (filled($html))
    <div {{ $attributes->merge(['class' => 'prose-site']) }}>{!! $html !!}</div>
@endif
