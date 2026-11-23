@extends('layouts.site')

@section('title', $program->name)
@section('meta_description', (string) ($program->summary))

@if ($program->imageUrl())
    @section('share_image', $program->imageUrl())
@endif

@section('content')
    <x-site.page-header :title="$program->name" :intro="$program->summary" :crumbs="[['label' => __('Academics'), 'url' => route('academics.index')], ['label' => $program->name, 'url' => url()->current()]]">
        @if ($program->grade_range)
            <p class="mt-4 inline-flex rounded-full bg-gold-soft px-3 py-1 text-sm font-medium text-brand-900">{{ $program->grade_range }}</p>
        @endif
    </x-site.page-header>

    <div class="container-site grid gap-12 py-14 sm:py-16 lg:grid-cols-[minmax(0,1fr)_17rem] lg:gap-16">
        <article>
            @if ($program->imageUrl())
                <x-site.image :src="$program->imageUrl()" :alt="$program->name" class="mb-10 aspect-[16/9] w-full rounded-(--radius-card)" eager />
            @endif
            <x-site.rich-text :html="$program->description" />
            @if (module_enabled('admissions'))
            <div class="mt-12 rounded-(--radius-card) border border-line bg-white p-6">
                <h2 class="text-lg font-semibold text-ink">{{ __('Interested in this program?') }}</h2>
                <p class="mt-1 text-muted">{{ __('Find out about eligibility, the admission process and required documents.') }}</p>
                <a href="{{ route('admissions') }}" class="btn btn-primary mt-5">{{ __('Admission information') }}</a>
            </div>
            @endif
        </article>
        @if ($others->isNotEmpty())
            <aside aria-label="{{ __('Other programs') }}">
                <p class="text-sm font-semibold text-ink">{{ __('Other programs') }}</p>
                <ul class="mt-3 space-y-3">
                    @foreach ($others as $other)
                        <li>
                            <a href="{{ route('academics.program', $other) }}" class="block rounded-(--radius-control) border border-line bg-white p-4 hover:border-brand/30">
                                <span class="block font-medium text-ink">{{ $other->name }}</span>
                                @if ($other->grade_range)<span class="text-sm text-muted">{{ $other->grade_range }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
@endsection
