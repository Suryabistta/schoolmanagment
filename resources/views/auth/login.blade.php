@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <h1 class="text-xl font-semibold text-ink">Sign in</h1>
    <form method="POST" action="{{ route($area.'.login') }}" class="mt-6 space-y-5">
        @csrf
        <x-admin.field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-admin.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in</label>
            <a href="{{ route($area.'.password.request') }}" class="text-link hover:underline">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-full">Sign in</button>
    </form>
@endsection
