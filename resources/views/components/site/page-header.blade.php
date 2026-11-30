{{-- Inner-page header: a band in the school's colours with breadcrumb trail, title, optional intro. The slot sits
     on the dark band, so use light text there (text-white/80, btn-light, btn-gold).
     $crumbs = [['label' => .., 'url' => ..], ...] --}}
@props(['title', 'intro' => null, 'crumbs' => []])
@if ($crumbs)
    @push('jsonld')
        <x-site.json-ld :data="\App\Support\StructuredData::breadcrumbs($crumbs)" />
    @endpush
@endif
<section class="on-dark relative isolate overflow-hidden bg-brand-deep text-white">
    <x-site.brand-backdrop />
    <div class="container-site py-12 sm:py-16 lg:py-20">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm text-white/75">
                <li><a href="{{ route('home') }}" class="rounded hover:text-white">{{ __('Home') }}</a></li>
                @foreach ($crumbs as $crumb)
                    <li aria-hidden="true"><x-heroicon-m-chevron-right class="size-4 text-white/45" /></li>
                    <li><a href="{{ $crumb['url'] }}" @if ($loop->last) aria-current="page" class="rounded font-medium text-white" @else class="rounded hover:text-white" @endif>{{ $crumb['label'] }}</a></li>
                @endforeach
            </ol>
        </nav>
        <h1 class="hero-rise mt-5 max-w-4xl text-3xl font-semibold tracking-tight text-balance sm:text-4xl lg:text-5xl lg:leading-[1.1]"><span class="block">{{ $title }}</span></h1>
        @if ($intro)
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-white/80">{{ $intro }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
