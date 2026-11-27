@extends('layouts.admin')

@php $editing = $staff->exists; @endphp

@section('title', $editing ? __('Edit staff') : __('Add staff'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Staff'), 'url' => route('admin.staff.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $staff->name]) : __('Add staff')" />

    <form method="POST" action="{{ $editing ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="card grid grid-cols-1 content-start gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <x-admin.field name="name" :label="__('Full name')" :value="$staff->name" required maxlength="150" />
                <x-admin.field name="designation" :label="__('Designation')" :value="$staff->designation" maxlength="100" :placeholder="__('e.g. Secondary teacher')" />
                <x-admin.field name="department" :label="__('Department')" :value="$staff->department" maxlength="100" :placeholder="__('e.g. Science')" />
                <x-admin.field name="phone" type="tel" :label="__('Phone')" :value="$staff->phone" maxlength="20" placeholder="98XXXXXXXX" />
                <x-admin.field name="email" type="email" :label="__('Email')" :value="$staff->email" maxlength="150" />
                <x-admin.date-field name="joined_on" :label="__('Joined on')" :value="$staff->joined_on" />
            </div>
            <div class="space-y-6">
                <div class="card space-y-5 p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="\App\Enums\StaffStatus::options()" :value="$staff->status" required />
                    @if ($staff->user)
                        <div>
                            <x-admin.select name="user_id" :label="__('Sign-in account')" :options="$users" :value="$staff->user_id" :placeholder="__('None')"
                                            :help="__('Signs in with :name. A teacher account sees the sections they teach.', ['name' => $staff->user->signInName()])" />
                            @can('manage-users')
                                <a href="{{ route('admin.users.edit', $staff->user) }}" class="mt-2 inline-block link-action">{{ __('Manage this account') }}</a>
                            @endcan
                        </div>
                    @else
                        <fieldset x-data="{ login: @js(old('login', 'none')), setup: @js(old('login_setup', 'invite')) }" class="space-y-3">
                            <legend class="form-label">{{ __('Sign-in account') }}</legend>
                            @foreach (['none' => __('No sign-in for now'), 'new' => __('Give this staff member a login'), 'existing' => __('Link an account from Users')] as $value => $label)
                                <label class="flex items-center gap-2 text-sm text-ink"><input type="radio" name="login" value="{{ $value }}" x-model="login" class="size-4 border-slate-300 text-brand focus:ring-link/30"> {{ $label }}</label>
                            @endforeach
                            @error('login')<p class="form-error">{{ $message }}</p>@enderror

                            <div x-show="login === 'new'" x-cloak x-transition:enter.opacity.duration.150ms class="space-y-4 rounded-(--radius-control) bg-surface p-4">
                                <x-admin.select name="login_role" :label="__('Role')" :options="$roles" :value="old('login_role', 'teacher')" />
                                <p class="text-xs text-muted">{{ __('They sign in with the email or the mobile number above. Fill in at least one.') }}</p>
                                <div class="space-y-2 text-sm">
                                    <label class="flex items-start gap-2"><input type="radio" name="login_setup" value="invite" x-model="setup" class="mt-0.5 size-4 border-slate-300 text-brand focus:ring-link/30">
                                        <span>{{ __('Send them a link to set their password') }} <span class="block text-xs text-muted">{{ $canSendSms ? __('By email and SMS.') : __('By email (SMS is not set up).') }}</span></span></label>
                                    <label class="flex items-start gap-2"><input type="radio" name="login_setup" value="temporary" x-model="setup" class="mt-0.5 size-4 border-slate-300 text-brand focus:ring-link/30">
                                        <span>{{ __('Type a temporary password') }} <span class="block text-xs text-muted">{{ __('They choose their own at first sign-in.') }}</span></span></label>
                                </div>
                                <div x-show="setup === 'temporary'" x-cloak x-transition:enter.opacity.duration.150ms>
                                    <x-admin.field name="login_password" :label="__('Temporary password')" type="password" autocomplete="new-password"
                                                   :help="__('At least 6 characters.')" />
                                </div>
                            </div>

                            <div x-show="login === 'existing'" x-cloak x-transition:enter.opacity.duration.150ms>
                                <x-admin.select name="user_id" :label="__('Account')" :options="$users" :value="$staff->user_id" :placeholder="__('Choose an account')" />
                            </div>
                        </fieldset>
                    @endif
                    @if ($profiles)
                        <x-admin.select name="teacher_profile_id" :label="__('Our team profile')" :options="$profiles" :value="$staff->teacher_profile_id" :placeholder="__('None')" :help="__('Optional link to the public profile.')" />
                    @endif
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.staff.index')" :submit="__('Save staff record')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.staff.destroy', $staff)" :what="__('this staff record')" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
