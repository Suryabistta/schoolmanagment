@extends('layouts.admin')

@php $editing = $user->exists; @endphp

@section('title', $editing ? 'Edit user' : 'Add a user')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Users', 'url' => route('admin.users.index')], ['label' => $editing ? $user->name : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$user->name : 'Add a user'">
        @if ($editing && $user->is_active)
            <form method="POST" action="{{ route('admin.users.send-reset', $user) }}">@csrf<button class="btn btn-secondary">Email a password reset link</button></form>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel space-y-5 p-5 sm:p-6">
            <x-admin.field name="name" label="Full name" :value="$user->name" required maxlength="100" />
            <x-admin.field name="email" label="Email" type="email" :value="$user->email" required autocomplete="off" />
            <x-admin.select name="role" label="Role" required :value="$user->role"
                            :options="collect(\App\Enums\Role::schoolRoles())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()"
                            help="School admins manage users and website settings. Content editors manage news, notices, events, gallery and pages." />
            @if ($editing)
                <x-admin.checkbox name="is_active" label="Account active" :checked="$user->is_active" help="Deactivated users are signed out and cannot sign in. Their history is kept." />
            @endif
            <x-admin.field name="password" :label="$editing ? 'Set a new password' : 'Temporary password'" type="password" autocomplete="new-password" :required="! $editing"
                           :help="$editing ? 'Leave empty to keep the current password. Prefer the reset link above.' : 'At least 10 characters with upper and lower case letters and a number. Ask them to change it after signing in.'" />
        </div>
        <x-admin.form-actions :cancel="route('admin.users.index')" :submit="$editing ? 'Save changes' : 'Create account'" />
    </form>
@endsection
