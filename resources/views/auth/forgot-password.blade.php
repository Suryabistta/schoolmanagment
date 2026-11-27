@extends('layouts.auth')

@section('title', __('Reset password'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('Reset your password') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('Enter your account email and we\'ll send you a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route($area.'.password.email') }}" class="mt-6 space-y-5">
        @csrf
        <x-admin.field name="email" :label="__('Email')" type="email" autocomplete="username" required autofocus />
        <button type="submit" class="btn btn-primary w-full">{{ __('Send reset link') }}</button>
    </form>
    @if ($area === 'admin')
        <p class="mt-5 text-sm text-muted">{{ __('No email, or you sign in with your mobile number? Ask your school admin to send you a new sign-in link.') }}</p>
    @endif
    <p class="mt-5 text-center text-sm"><a href="{{ route($area.'.login') }}" class="link-action">{{ __('Back to sign in') }}</a></p>
@endsection
