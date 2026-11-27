@extends('layouts.auth')

@section('title', __('Set your password'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('Set your password') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('Namaste :name. Choose the password you will use to sign in.', ['name' => $user->name]) }}</p>
    <form method="POST" action="{{ $action }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <p class="form-label">{{ __('You sign in with') }}</p>
            <p class="rounded-(--radius-control) bg-surface px-3 py-2 font-medium text-ink">{{ $user->signInName() }}</p>
        </div>
        {{-- Lets password managers save the right username with the new password. --}}
        <input type="hidden" name="username" value="{{ $user->signInName() }}" autocomplete="username">
        <x-admin.field name="password" :label="__('New password')" type="password" autocomplete="new-password" required autofocus
                       :help="__('At least 10 characters, with upper and lower case letters and a number.')" />
        <x-admin.field name="password_confirmation" :label="__('Type it again')" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-full">{{ __('Save my password') }}</button>
    </form>
@endsection
