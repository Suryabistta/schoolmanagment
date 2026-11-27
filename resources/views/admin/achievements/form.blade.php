@extends('layouts.admin')

@php $editing = $achievement->exists; @endphp

@section('title', $editing ? __('Edit achievement') : __('Add an achievement'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Achievements'), 'url' => route('admin.achievements.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit achievement') : __('Add an achievement')" :description="__('Publish only results and awards the school has verified.')">
        @if ($editing)<x-admin.status-badge :model="$achievement" />@endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.achievements.update', $achievement) : route('admin.achievements.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" :label="__('Title')" :value="$achievement->title" required maxlength="255" :placeholder="__('e.g. 100% pass rate in SEE 2082')" />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.select name="category" :label="__('Category')" :options="collect(\App\Enums\AchievementCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :value="$achievement->category" required />
                    <x-admin.date-field name="achieved_on" :label="__('Date achieved')" :value="$achievement->achieved_on" :help="__('The website shows it in BS and AD.')" />
                </div>
                <x-admin.textarea name="description" :label="__('Description')" :value="$achievement->description" rows="4" maxlength="2000" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$achievement->status" />
                    <x-admin.checkbox name="is_highlighted" :label="__('Highlight on homepage')" :checked="$achievement->is_highlighted" :help="__('Highlighted achievements are shown first.')" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="image" :label="__('Image')" :current="$achievement->image" :help="__('Certificate, trophy or event photo. JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.achievements.index')" :submit="__('Save achievement')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.achievements.destroy', $achievement)" :what="__('this achievement')" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
