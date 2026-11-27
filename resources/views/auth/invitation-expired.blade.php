@extends('layouts.auth')

@section('title', __('Link no longer works'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('This link no longer works') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('Sign-in links work once and only for a few days. A newer link may also have been sent to you.') }}</p>
    <p class="mt-3 text-sm text-muted">{{ __('Already set your password? Sign in below. Otherwise ask your school admin to send you a new sign-in link.') }}</p>
    <a href="{{ route('admin.login') }}" class="btn btn-primary mt-6 w-full">{{ __('Go to sign in') }}</a>
@endsection
