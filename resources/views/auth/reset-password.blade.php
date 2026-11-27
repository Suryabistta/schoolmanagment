@extends('layouts.auth')

@section('title', __('Choose a new password'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('Choose a new password') }}</h1>
    <form method="POST" action="{{ route($area.'.password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.field name="email" :label="__('Email')" type="email" :value="$email" autocomplete="username" required />
        <x-admin.field name="password" :label="__('New password')" type="password" autocomplete="new-password" required
                       :help="__('At least 10 characters, with upper and lower case letters and a number.')" />
        <x-admin.field name="password_confirmation" :label="__('Confirm new password')" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-full">{{ __('Save new password') }}</button>
    </form>
@endsection
