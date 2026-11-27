@extends('layouts.admin')

@section('title', __('Add book'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Add book')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Add book')" />

    <form method="POST" action="{{ route('admin.library.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @include('admin.library._form', ['book' => null])
        <x-admin.form-actions :cancel="route('admin.library.index')" :submit="__('Save book')" />
    </form>
@endsection
