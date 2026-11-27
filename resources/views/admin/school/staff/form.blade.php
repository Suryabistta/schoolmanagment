@extends('layouts.admin')

@php $editing = $staff->exists; @endphp

@section('title', $editing ? 'Edit staff' : 'Add staff')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Staff', 'url' => route('admin.staff.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$staff->name : 'Add staff'" />

    <form method="POST" action="{{ $editing ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <x-admin.field name="name" label="Full name" :value="$staff->name" required maxlength="150" />
                <x-admin.field name="designation" label="Designation" :value="$staff->designation" maxlength="100" placeholder="e.g. Secondary teacher" />
                <x-admin.field name="department" label="Department" :value="$staff->department" maxlength="100" placeholder="e.g. Science" />
                <x-admin.field name="phone" type="tel" label="Phone" :value="$staff->phone" maxlength="20" placeholder="98XXXXXXXX" />
                <x-admin.field name="email" type="email" label="Email" :value="$staff->email" maxlength="150" />
                <x-admin.date-field name="joined_on" label="Joined on" :value="$staff->joined_on" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="\App\Enums\StaffStatus::options()" :value="$staff->status" required />
                    @if ($staff->user)
                        <div>
                            <x-admin.select name="user_id" :label="__('Sign-in account')" :options="$users" :value="$staff->user_id" :placeholder="__('None')"
                                            :help="__('Signs in with :name. A teacher account sees the sections they teach.', ['name' => $staff->user->signInName()])" />
                            @can('manage-users')
                                <a href="{{ route('admin.users.edit', $staff->user) }}" class="mt-1 inline-block text-sm font-medium text-link hover:underline">{{ __('Manage this account') }}</a>
                            @endcan
                        </div>
                    @else
                        <fieldset x-data="{ login: @js(old('login', 'none')), setup: @js(old('login_setup', 'invite')) }" class="space-y-3">
                            <legend class="form-label">{{ __('Sign-in account') }}</legend>
                            @foreach (['none' => __('No sign-in for now'), 'new' => __('Give this staff member a login'), 'existing' => __('Link an account from Users')] as $value => $label)
                                <label class="flex items-center gap-2 text-sm"><input type="radio" name="login" value="{{ $value }}" x-model="login"> {{ $label }}</label>
                            @endforeach
                            @error('login')<p class="form-error">{{ $message }}</p>@enderror

                            <div x-show="login === 'new'" x-cloak class="space-y-4 rounded-(--radius-control) bg-surface p-3">
                                <x-admin.select name="login_role" :label="__('Role')" :options="$roles" :value="old('login_role', 'teacher')" />
                                <p class="text-xs text-muted">{{ __('They sign in with the email or the mobile number above. Fill in at least one.') }}</p>
                                <div class="space-y-2 text-sm">
                                    <label class="flex items-start gap-2"><input type="radio" name="login_setup" value="invite" x-model="setup" class="mt-1">
                                        <span>{{ __('Send them a link to set their password') }} <span class="block text-xs text-muted">{{ $canSendSms ? __('By email and SMS.') : __('By email (SMS is not set up).') }}</span></span></label>
                                    <label class="flex items-start gap-2"><input type="radio" name="login_setup" value="temporary" x-model="setup" class="mt-1">
                                        <span>{{ __('Type a temporary password') }} <span class="block text-xs text-muted">{{ __('They choose their own at first sign-in.') }}</span></span></label>
                                </div>
                                <div x-show="setup === 'temporary'" x-cloak>
                                    <x-admin.field name="login_password" :label="__('Temporary password')" type="password" autocomplete="new-password"
                                                   :help="__('At least 10 characters with upper and lower case letters and a number.')" />
                                </div>
                            </div>

                            <div x-show="login === 'existing'" x-cloak>
                                <x-admin.select name="user_id" :label="__('Account')" :options="$users" :value="$staff->user_id" :placeholder="__('Choose an account')" />
                            </div>
                        </fieldset>
                    @endif
                    @if ($profiles)
                        <x-admin.select name="teacher_profile_id" label="Our team profile" :options="$profiles" :value="$staff->teacher_profile_id" placeholder="None" help="Optional link to the public profile." />
                    @endif
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.staff.index')" submit="Save staff record">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.staff.destroy', $staff)" what="this staff record" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
