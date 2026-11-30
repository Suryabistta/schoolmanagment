@extends('layouts.site')

@section('title', __('Admissions'))

@php
    $admPhone = $site['admission_phone'] ?: $site['phone'];
    $admEmail = $site['admission_email'] ?: $site['email'];
@endphp

@section('content')
    <x-site.page-header :title="__('Admissions')" :intro="__('Everything you need to know about joining the school.')" :crumbs="[['label' => __('Admissions'), 'url' => route('admissions')]]">
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="#inquiry" class="btn btn-gold">{{ __('Send an admission inquiry') }}</a>
            @if ($pages->isNotEmpty())<a href="#{{ $pages->first()->slug }}" class="btn btn-light">{{ __('Read admission details') }}</a>@endif
        </div>
    </x-site.page-header>

    <div class="container-site grid gap-12 py-14 sm:py-16 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-16">
        @if ($pages->count() > 1)
            <nav aria-label="{{ __('On this page') }}" class="hidden lg:block">
                <ul class="sticky top-40 space-y-1 border-l border-line">
                    @foreach ($pages as $page)
                        <li><a href="#{{ $page->slug }}" class="-ml-px block border-l-2 border-transparent py-1.5 pl-4 text-sm text-muted hover:border-gold hover:text-ink">{{ $page->title }}</a></li>
                    @endforeach
                    @if ($faqs->isNotEmpty())<li><a href="#faq" class="-ml-px block border-l-2 border-transparent py-1.5 pl-4 text-sm text-muted hover:border-gold hover:text-ink">{{ __('Frequently asked questions') }}</a></li>@endif
                    <li><a href="#inquiry" class="-ml-px block border-l-2 border-transparent py-1.5 pl-4 text-sm text-muted hover:border-gold hover:text-ink">{{ __('Admission inquiry') }}</a></li>
                </ul>
            </nav>
        @endif

        <div @class(['space-y-16', 'lg:col-span-2' => $pages->count() <= 1])>
            @forelse ($pages as $page)
                <section id="{{ $page->slug }}" class="scroll-mt-40">
                    <h2 class="text-2xl font-semibold tracking-tight text-brand">{{ $page->title }}</h2>
                    <x-site.rich-text :html="$page->content" class="mt-4" />
                </section>
            @empty
                <x-site.empty :title="__('Admission details will be published soon')" icon="clipboard-document-list">{{ __('Contact the admissions office below for current information.') }}</x-site.empty>
            @endforelse

            @if ($programs->isNotEmpty())
                <section class="scroll-mt-40">
                    <h2 class="text-2xl font-semibold tracking-tight text-brand">{{ __('Grades we offer') }}</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($programs as $program)
                            <li class="rounded-(--radius-control) border border-line bg-white px-4 py-3">
                                <span class="font-medium text-ink">{{ $program->name }}</span>
                                @if ($program->grade_range)<span class="block text-sm text-muted">{{ $program->grade_range }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($faqs->isNotEmpty())
                <section id="faq" class="scroll-mt-40">
                    <h2 class="text-2xl font-semibold tracking-tight text-brand">{{ __('Frequently asked questions') }}</h2>
                    <div class="mt-6 divide-y divide-line rounded-(--radius-card) border border-line bg-white">
                        @foreach ($faqs as $faq)
                            <div x-data="{ open: false }">
                                <h3>
                                    <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="faq-{{ $faq->id }}"
                                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-medium text-ink hover:text-brand">
                                        {{ $faq->question }}
                                        <x-heroicon-m-chevron-down class="size-5 shrink-0 text-slate-400 transition-transform" ::class="open && 'rotate-180'" aria-hidden="true" />
                                    </button>
                                </h3>
                                <div id="faq-{{ $faq->id }}" x-show="open" x-collapse x-cloak>
                                    <p class="px-5 pb-5 leading-relaxed whitespace-pre-line text-muted">{{ $faq->answer }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section id="inquiry" class="on-dark scroll-mt-40 rounded-(--radius-card) bg-brand p-6 text-white sm:p-10">
                <h2 class="text-2xl font-semibold tracking-tight">{{ __('Admission inquiry') }}</h2>
                <p class="mt-3 max-w-xl leading-relaxed text-white/80">{{ __('Tell us a little about your child and our admissions office will contact you about seats, visits and next steps.') }}</p>
                @if ($admPhone || $admEmail)
                    <p class="mt-3 text-sm text-white/75">
                        {{ __('Prefer to talk?') }}
                        @if ($admPhone){{ __('Call') }} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $admPhone) }}" class="font-medium text-white underline">{{ $admPhone }}</a>@endif
                        @if ($admPhone && $admEmail) {{ __('or email') }} @elseif ($admEmail) {{ __('Email') }} @endif
                        @if ($admEmail)<a href="mailto:{{ $admEmail }}" class="font-medium break-all text-white underline">{{ $admEmail }}</a>@endif
                        @if ($site['office_hours'])<span class="block">{{ $site['office_hours'] }}</span>@endif
                    </p>
                @endif
                @include('site.partials.admission-form')
            </section>
        </div>
    </div>
@endsection
