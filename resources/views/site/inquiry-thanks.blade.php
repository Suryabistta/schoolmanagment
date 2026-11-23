@extends('layouts.site')

@section('title', __('Thank you'))

@php $admission = $kind === 'admission'; @endphp

@section('robots', 'noindex')

@section('content')
    <section class="container-site py-20 sm:py-28">
        <div class="mx-auto max-w-xl text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-emerald-50 text-emerald-700"><x-heroicon-o-check class="size-7" aria-hidden="true" /></span>
            <h1 class="mt-6 text-3xl font-semibold tracking-tight text-brand">{{ $admission ? __('Your inquiry has been sent') : __('Your message has been sent') }}</h1>
            <p class="mt-4 text-lg text-muted">{{ __('Your reference number is') }}</p>
            <p class="mt-2 inline-block rounded-(--radius-control) bg-gold-soft px-4 py-2 font-mono text-xl font-semibold tracking-wide text-brand-900">{{ $reference }}</p>
            <p class="mt-6 leading-relaxed text-muted">
                {{ __('Please keep it in case you contact us.') }}
                @if ($site['office_hours'])
                    {{ $admission ? __('Our admissions office will get back to you soon, during office hours (:hours).', ['hours' => $site['office_hours']]) : __('The school office will get back to you soon, during office hours (:hours).', ['hours' => $site['office_hours']]) }}
                @else
                    {{ $admission ? __('Our admissions office will get back to you soon.') : __('The school office will get back to you soon.') }}
                @endif
            </p>
            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Back to the homepage') }}</a>
                @if ($admission)<a href="{{ route('admissions') }}" class="btn btn-outline">{{ __('Admission details') }}</a>@endif
            </div>
        </div>
    </section>
@endsection
