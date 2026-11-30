@extends('layouts.admin')

@php $editing = $faq->exists; @endphp

@section('title', $editing ? __('Edit question') : __('Add a question'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Admission FAQs'), 'url' => route('admin.faqs.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit question') : __('Add a question')" />

    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel space-y-5 p-5 sm:p-6">
            <x-admin.field name="question" :label="__('Question')" :value="$faq->question" required maxlength="300" />
            <x-admin.textarea name="answer" :label="__('Answer')" :value="$faq->answer" rows="5" required maxlength="5000" :help="__('Plain text. Line breaks are kept.')" />
            <x-admin.checkbox name="is_active" :label="__('Show on the Admissions page')" :checked="$faq->is_active" />
        </div>
        <x-admin.form-actions :cancel="route('admin.faqs.index')" :submit="__('Save question')" />
    </form>
@endsection
