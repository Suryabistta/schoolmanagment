@extends('layouts.admin')

@section('title', __('Edit Book: :title', ['title' => $book->title]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => $book->title]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit :name', ['name' => $book->title])" />

    <form method="POST" action="{{ route('admin.library.update', $book) }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')
        @include('admin.library._form', ['book' => $book])
        <x-admin.form-actions :cancel="route('admin.library.index')" :submit="__('Save changes')" />
    </form>
@endsection
