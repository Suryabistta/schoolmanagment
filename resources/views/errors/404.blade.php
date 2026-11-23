{{-- School hosts get the branded page; unknown hosts and the console get the minimal one. --}}
@php
    // Unmatched URLs never reach the SetSiteLocale route middleware, so pick the site language here.
    if (current_school() && ! request()->is('admin', 'admin/*')) {
        app()->setLocale(\App\Http\Middleware\SetSiteLocale::resolve(request()));
    }
@endphp
@extends(current_school() ? 'layouts.site' : 'errors.minimal')

@section('title', __('Page not found'))
@section('code', '404')
@section('message', __("We couldn't find that page"))

@section('content')
    <section class="container-site py-20 sm:py-28">
        <p class="text-sm font-semibold text-gold">404</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-brand sm:text-4xl">{{ __("We couldn't find that page") }}</h1>
        <p class="mt-4 max-w-xl text-muted">{{ __('The link may be outdated or the page may have moved. Use the menu above, or go back to the homepage.') }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-8">{{ __('Go to homepage') }}</a>
    </section>
@endsection
