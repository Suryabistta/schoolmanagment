@extends('layouts.admin')

@php $editing = $statistic->exists; @endphp

@section('title', $editing ? 'Edit statistic' : 'Add a statistic')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Homepage', 'url' => route('admin.homepage.index')], ['label' => $editing ? 'Edit statistic' : 'New statistic']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit statistic' : 'Add a statistic'" />

    <form method="POST" action="{{ $editing ? route('admin.homepage.statistics.update', $statistic) : route('admin.homepage.statistics.store') }}"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel max-w-2xl space-y-5 p-5 sm:p-6">
            <div class="grid gap-5 sm:grid-cols-[1fr_8rem]">
                <x-admin.field name="value" label="Number" :value="$statistic->value" required maxlength="20" placeholder="850" />
                <x-admin.field name="suffix" label="After the number" :value="$statistic->suffix" maxlength="10" placeholder="+" />
            </div>
            <x-admin.field name="label" label="Label" :value="$statistic->label" required maxlength="100" placeholder="Students enrolled" />
            <x-admin.checkbox name="is_active" label="Show on the homepage" :checked="$statistic->is_active" />
        </div>
        <x-admin.form-actions :cancel="route('admin.homepage.index')" submit="Save statistic" />
    </form>
@endsection
