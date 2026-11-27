@extends('layouts.admin')

@section('title', __('My account'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('My account')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('My account')" :description="__('Signed in as :role.', ['role' => $user->role->label()])" />

    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-ink">{{ __('Your details') }}</h2>
            <x-admin.field name="name" :label="__('Full name')" :value="$user->name" required maxlength="100" />
            <x-admin.field name="email" :label="__('Email')" type="email" :value="$user->email" :required="! $user->phone" />
            @if ($user->phone)
                <p class="text-sm text-muted">{{ __('You can also sign in with your mobile number :phone. Ask a school admin to change it.', ['phone' => $user->phone]) }}</p>
            @endif
            <x-admin.field name="current_password_for_email" :label="__('Current password')" type="password" autocomplete="current-password"
                           :help="__('Needed only when you change your email.')" />
            {{-- Language names are written in their own language, so each is readable whichever one is showing. --}}
            <x-admin.select name="locale" :label="__('Language')" :options="['en' => 'English', 'ne' => 'नेपाली']" :value="$user->preferredLocale()"
                            :help="__('The language of the admin panel for you. The public website keeps its own language switch.')" />
            <button type="submit" class="btn btn-primary">{{ __('Save details') }}</button>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-ink">{{ __('Change password') }}</h2>
            <x-admin.field name="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" />
            <x-admin.field name="password" :label="__('New password')" type="password" required autocomplete="new-password" :help="__('At least 10 characters with upper and lower case letters and a number.')" />
            <x-admin.field name="password_confirmation" :label="__('Confirm new password')" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn btn-primary">{{ __('Change password') }}</button>
        </form>

        <section class="panel space-y-3 p-5 sm:p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-ink">{{ __('Two-factor sign-in') }}</h2>
                <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $user->hasTwoFactorEnabled(), 'bg-slate-100 text-slate-700' => ! $user->hasTwoFactorEnabled()])>{{ $user->hasTwoFactorEnabled() ? __('On') : __('Off') }}</span>
            </div>
            <p class="text-sm text-muted">{{ __('After your password, also type a code from an authenticator app on your phone, so a leaked password alone cannot open your account.') }}</p>
            <a href="{{ route('admin.two-factor.show') }}" class="btn btn-secondary">{{ $user->hasTwoFactorEnabled() ? __('Manage two-factor sign-in') : __('Set up two-factor sign-in') }}</a>
        </section>
    </div>
@endsection
