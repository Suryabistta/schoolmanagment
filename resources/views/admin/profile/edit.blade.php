@extends('layouts.admin')

@section('title', 'My account')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'My account']]" />@endsection

@section('content')
    <x-admin.page-header title="My account" :description="'Signed in as '.$user->role->label().'.'" />

    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-ink">Your details</h2>
            <x-admin.field name="name" label="Full name" :value="$user->name" required maxlength="100" />
            <x-admin.field name="email" label="Email" type="email" :value="$user->email" required />
            <button type="submit" class="btn btn-primary">Save details</button>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-ink">Change password</h2>
            <x-admin.field name="current_password" label="Current password" type="password" required autocomplete="current-password" />
            <x-admin.field name="password" label="New password" type="password" required autocomplete="new-password" help="At least 10 characters with upper and lower case letters and a number." />
            <x-admin.field name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn btn-primary">Change password</button>
        </form>
    </div>
@endsection
