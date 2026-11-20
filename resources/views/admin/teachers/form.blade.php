@extends('layouts.admin')

@php $editing = $teacher->exists; @endphp

@section('title', $editing ? 'Edit profile' : 'Add a profile')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Our team', 'url' => route('admin.teachers.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$teacher->name : 'Add a profile'" />

    <form method="POST" action="{{ $editing ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <x-admin.field name="name" label="Full name" :value="$teacher->name" required maxlength="255" />
                <x-admin.field name="designation" label="Role" :value="$teacher->designation" required maxlength="150" placeholder="e.g. Mathematics teacher" />
                <x-admin.select name="group" label="Group" :options="collect(\App\Enums\TeamGroup::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :value="$teacher->group" required />
                <x-admin.field name="qualification" label="Qualification" :value="$teacher->qualification" maxlength="255" placeholder="e.g. M.Ed., Tribhuvan University" />
                <x-admin.field name="experience" label="Experience" :value="$teacher->experience" maxlength="100" placeholder="e.g. 12 years" />
                <div class="sm:col-span-2">
                    <x-admin.textarea name="bio" label="Short biography" :value="$teacher->bio" rows="4" maxlength="2000" />
                </div>
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.checkbox name="is_active" label="Show on website" :checked="$teacher->is_active" help="Untick to hide this profile without deleting it." />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="photo" label="Photo" :current="$teacher->photo" help="A clear portrait works best. JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.teachers.index')" submit="Save profile">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.teachers.destroy', $teacher)" what="this profile" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
