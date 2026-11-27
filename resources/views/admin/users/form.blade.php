@extends('layouts.admin')

@php $editing = $user->exists; @endphp

@section('title', $editing ? __('Edit user') : __('Add a user'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Users'), 'url' => route('admin.users.index')], ['label' => $editing ? $user->name : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $user->name]) : __('Add a user')">
        @if ($editing && $user->is_active)
            <form method="POST" action="{{ route('admin.users.invite', $user) }}">@csrf<button class="btn btn-secondary"><x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> {{ __('Send a sign-in link') }}</button></form>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl"
          x-data="{ saving: false, setup: @js(old('password_setup', 'invite')) }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel space-y-5 p-5 sm:p-6">
            <x-admin.field name="name" :label="__('Full name')" :value="$user->name" required maxlength="100" />
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-admin.field name="email" :label="__('Email')" type="email" :value="$user->email" autocomplete="off" maxlength="150" />
                <x-admin.field name="phone" :label="__('Mobile number')" type="tel" inputmode="numeric" :value="$user->phone" autocomplete="off" maxlength="20" placeholder="98XXXXXXXX" />
            </div>
            <p class="form-help -mt-3">{{ __('Fill in at least one. The person signs in with either their email or this mobile number.') }}</p>
            <x-admin.select name="role" :label="__('Role')" required :value="$user->role"
                            :options="collect(\App\Enums\Role::schoolRoles())->mapWithKeys(fn ($r) => [$r->value => $r->label().' — '.$r->description()])->all()" />
            @if ($editing)
                <x-admin.checkbox name="is_active" :label="__('Account active')" :checked="$user->is_active" :help="__('Deactivated users are signed out and cannot sign in. Their history is kept.')" />
                <x-admin.field name="password" :label="__('Set a temporary password')" type="password" autocomplete="new-password"
                               :help="__('Leave empty to keep the current password. They will have to choose their own at next sign-in. Sending a sign-in link (above) is easier.')" />
            @else
                <fieldset>
                    <legend class="form-label">{{ __('How will they get their password?') }}</legend>
                    <div class="mt-1 space-y-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-(--radius-control) border border-line p-3 text-sm transition-colors duration-150 hover:bg-surface has-[:checked]:border-brand/40 has-[:checked]:bg-brand-50">
                            <input type="radio" name="password_setup" value="invite" x-model="setup" class="mt-0.5 text-brand">
                            <span>
                                <span class="block font-medium text-ink">{{ __('Send them a link to set their own password') }}</span>
                                <span class="block text-muted">{{ $canSendSms ? __('By email, and by SMS to the mobile number. The link works for :days days.', ['days' => \App\Services\AccountInvitations::VALID_DAYS]) : __('By email. (SMS is not set up, so a phone-only account needs a temporary password.)') }}</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-(--radius-control) border border-line p-3 text-sm transition-colors duration-150 hover:bg-surface has-[:checked]:border-brand/40 has-[:checked]:bg-brand-50">
                            <input type="radio" name="password_setup" value="temporary" x-model="setup" class="mt-0.5 text-brand">
                            <span>
                                <span class="block font-medium text-ink">{{ __('I will type a temporary password and give it to them') }}</span>
                                <span class="block text-muted">{{ __('They must choose their own password when they first sign in.') }}</span>
                            </span>
                        </label>
                    </div>
                    @error('password_setup')<p class="form-error">{{ $message }}</p>@enderror
                </fieldset>
                <div x-show="setup === 'temporary'" x-cloak>
                    <x-admin.field name="password" :label="__('Temporary password')" type="password" autocomplete="new-password" x-bind:required="setup === 'temporary'"
                                   :help="__('At least 6 characters.')" />
                </div>
            @endif
        </div>
        <x-admin.form-actions :cancel="route('admin.users.index')" :submit="$editing ? __('Save changes') : __('Create account')" />
    </form>
@endsection
