@extends('layouts.auth')

@section('title', __('Choose your own password'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('Choose your own password') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('You signed in with a temporary password. Pick a new one that only you know before you continue.') }}</p>
    <form method="POST" action="{{ route('admin.password.change.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="username" value="{{ auth()->user()->signInName() }}" autocomplete="username">
        <x-admin.field name="password" :label="__('New password')" type="password" autocomplete="new-password" required autofocus
                       :help="__('At least 10 characters, with upper and lower case letters and a number.')" />
        <x-admin.field name="password_confirmation" :label="__('Type it again')" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-full">{{ __('Save and continue') }}</button>
    </form>
    <form method="POST" action="{{ route('admin.logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-muted hover:text-ink hover:underline">{{ __('Sign out') }}</button>
    </form>
@endsection
