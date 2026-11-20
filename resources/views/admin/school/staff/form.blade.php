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
                    <x-admin.select name="user_id" label="Sign-in account" :options="$users" :value="$staff->user_id" placeholder="None" help="Create accounts under Users. A teacher account sees its class-teacher sections." />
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
