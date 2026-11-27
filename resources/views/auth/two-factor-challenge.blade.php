@extends('layouts.auth')

@section('title', 'Two-factor sign-in')

@section('content')
    <h1 class="text-xl font-semibold text-ink">Enter your code</h1>
    <p class="mt-2 text-sm text-muted">Open the authenticator app on your phone and type the 6-digit code it shows for this account.</p>
    <form method="POST" action="{{ route($area.'.two-factor.challenge') }}" class="mt-6 space-y-5">
        @csrf
        <x-admin.field name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" maxlength="30" required autofocus
            help="Lost your phone? Type one of your recovery codes instead (each works once)." />
        <button type="submit" class="btn btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route($area.'.login') }}" class="text-link hover:underline">Start again</a></p>
@endsection
