{{-- School hosts get the branded page; unknown hosts and the console get the minimal one. --}}
@extends(current_school() ? 'layouts.site' : 'errors.minimal')

@section('title', 'Page not found')
@section('code', '404')
@section('message', "We couldn't find that page")

@section('content')
    <section class="container-site py-20 sm:py-28">
        <p class="text-sm font-semibold text-gold">404</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-brand sm:text-4xl">We couldn't find that page</h1>
        <p class="mt-4 max-w-xl text-muted">The link may be outdated or the page may have moved. Use the menu above, or go back to the homepage.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-8">Go to homepage</a>
    </section>
@endsection
