@extends('layouts.site')

@section('title', __('Academics'))

@section('content')
    <x-site.page-header :title="__('Academics')" :intro="__('Our programs, curriculum and the way we teach.')" :crumbs="[['label' => __('Academics'), 'url' => route('academics.index')]]" />

    <section class="py-16 sm:py-20">
        <div class="container-site">
            <x-site.section-heading :title="__('Programs and grade levels')" />
            @if ($programs->isEmpty())
                <x-site.empty :title="__('Program details will be published soon')" icon="academic-cap" class="mt-8">{{ __('Please contact the school office for current information.') }}</x-site.empty>
            @else
                <div class="mt-10 space-y-6">
                    @foreach ($programs as $program)
                        <article class="grid overflow-hidden rounded-(--radius-card) border border-line bg-white md:grid-cols-[18rem_minmax(0,1fr)]">
                            <x-site.image :src="$program->imageUrl()" :alt="$program->name" icon="academic-cap" class="aspect-[16/9] w-full md:aspect-auto md:h-full" />
                            <div class="p-6 sm:p-8">
                                @if ($program->grade_range)<p class="text-sm font-medium text-gold">{{ $program->grade_range }}</p>@endif
                                <h3 class="mt-1 text-xl font-semibold text-ink">{{ $program->name }}</h3>
                                @if ($program->summary)<p class="mt-3 max-w-2xl leading-relaxed text-muted">{{ $program->summary }}</p>@endif
                                <a href="{{ route('academics.program', $program) }}" class="btn btn-outline mt-6">{{ __('Program details') }}<span class="sr-only">: {{ $program->name }}</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($pages->isNotEmpty())
        <section class="border-t border-line bg-white py-16 sm:py-20">
            <div class="container-site">
                <x-site.section-heading :title="__('Teaching and learning')" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($pages as $page)
                        <a href="{{ route('academics.page', $page) }}" class="group flex flex-col rounded-(--radius-card) border border-line bg-surface p-6 hover:border-brand/30">
                            <h3 class="text-lg font-semibold text-ink group-hover:text-brand">{{ $page->title }}</h3>
                            @if ($page->excerpt)<p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-muted">{{ $page->excerpt }}</p>@endif
                            <span class="mt-4 text-sm font-semibold text-link">{{ __('Read more') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
