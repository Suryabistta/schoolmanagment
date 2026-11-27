@extends('layouts.auth')

@section('title', __('Sign in'))

@section('content')
    <h1 class="text-xl font-semibold text-ink">{{ __('Sign in') }}</h1>
    <form method="POST" action="{{ route($area.'.login') }}" class="mt-6 space-y-5">
        @csrf
        @if ($area === 'admin')
            <x-admin.field name="email" :label="__('Email or mobile number')" autocomplete="username" required autofocus
                           :help="__('Use the email or the mobile number your school saved for you.')" />
        @else
            <x-admin.field name="email" :label="__('Email')" type="email" autocomplete="username" required autofocus />
        @endif
        <x-admin.field name="password" :label="__('Password')" type="password" autocomplete="current-password" required />
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-sm">
            <label class="flex items-center gap-2 text-ink"><input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-brand focus:ring-link/30"> {{ __('Keep me signed in') }}</label>
            <a href="{{ route($area.'.password.request') }}" class="link-action">{{ __('Forgot password?') }}</a>
        </div>
        <button type="submit" class="btn btn-primary w-full">{{ __('Sign in') }}</button>
    </form>
@endsection
