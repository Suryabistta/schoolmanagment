@extends('layouts.admin')

@php $editing = $achievement->exists; @endphp

@section('title', $editing ? 'Edit achievement' : 'Add an achievement')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Achievements', 'url' => route('admin.achievements.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit achievement' : 'Add an achievement'" description="Publish only results and awards the school has verified.">
        @if ($editing)<x-admin.status-badge :model="$achievement" />@endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.achievements.update', $achievement) : route('admin.achievements.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" label="Title" :value="$achievement->title" required maxlength="255" placeholder="e.g. 100% pass rate in SEE 2082" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.select name="category" label="Category" :options="collect(\App\Enums\AchievementCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :value="$achievement->category" required />
                    <x-admin.field name="achieved_on" label="Date achieved" type="date" :value="$achievement->achieved_on?->format('Y-m-d')" help="Enter the AD date; the website also shows it in BS." />
                </div>
                <x-admin.textarea name="description" label="Description" :value="$achievement->description" rows="4" maxlength="2000" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$achievement->status" />
                    <x-admin.checkbox name="is_highlighted" label="Highlight on homepage" :checked="$achievement->is_highlighted" help="Highlighted achievements are shown first." />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="image" label="Image" :current="$achievement->image" help="Certificate, trophy or event photo. JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.achievements.index')" submit="Save achievement">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.achievements.destroy', $achievement)" what="this achievement" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
