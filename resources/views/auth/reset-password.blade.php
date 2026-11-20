@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <h1 class="text-xl font-semibold text-ink">Choose a new password</h1>
    <form method="POST" action="{{ route($area.'.password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.field name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
        <x-admin.field name="password" label="New password" type="password" autocomplete="new-password" required
                       help="At least 10 characters, with upper and lower case letters and a number." />
        <x-admin.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-full">Save new password</button>
    </form>
@endsection
