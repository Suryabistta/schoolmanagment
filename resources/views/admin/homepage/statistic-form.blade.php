@extends('layouts.admin')

@php $editing = $statistic->exists; @endphp

@section('title', $editing ? __('Edit statistic') : __('Add a statistic'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Homepage'), 'url' => route('admin.homepage.index')], ['label' => $editing ? __('Edit statistic') : __('New statistic')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit statistic') : __('Add a statistic')" />

    <form method="POST" action="{{ $editing ? route('admin.homepage.statistics.update', $statistic) : route('admin.homepage.statistics.store') }}"
          class="max-w-2xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-[1fr_8rem]">
                <x-admin.field name="value" :label="__('Number')" :value="$statistic->value" required maxlength="20" placeholder="850" />
                <x-admin.field name="suffix" :label="__('After the number')" :value="$statistic->suffix" maxlength="10" placeholder="+" />
            </div>
            <x-admin.field name="label" :label="__('Label')" :value="$statistic->label" required maxlength="100" :placeholder="__('Students enrolled')" />
            <x-admin.checkbox name="is_active" :label="__('Show on the homepage')" :checked="$statistic->is_active" />
        </div>
        <x-admin.form-actions :cancel="route('admin.homepage.index')" :submit="__('Save statistic')" />
    </form>
@endsection
