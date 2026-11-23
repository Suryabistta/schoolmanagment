{{-- Inner-page header: breadcrumb trail, title, optional intro. $crumbs = [['label' => .., 'url' => ..], ...] --}}
@props(['title', 'intro' => null, 'crumbs' => []])
@if ($crumbs)
    @push('jsonld')
        <x-site.json-ld :data="\App\Support\StructuredData::breadcrumbs($crumbs)" />
    @endpush
@endif
<section class="border-b border-line bg-white">
    <div class="container-site py-10 sm:py-14">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
                <li><a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a></li>
                @foreach ($crumbs as $crumb)
                    <li aria-hidden="true"><x-heroicon-m-chevron-right class="size-4 text-slate-400" /></li>
                    <li><a href="{{ $crumb['url'] }}" class="hover:text-brand">{{ $crumb['label'] }}</a></li>
                @endforeach
            </ol>
        </nav>
        <h1 class="mt-4 max-w-4xl text-3xl font-semibold tracking-tight text-balance text-brand sm:text-4xl lg:text-[2.75rem] lg:leading-[1.15]">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-muted">{{ $intro }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
