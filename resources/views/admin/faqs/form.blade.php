@extends('layouts.admin')

@php $editing = $faq->exists; @endphp

@section('title', $editing ? 'Edit question' : 'Add a question')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Admission FAQs', 'url' => route('admin.faqs.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit question' : 'Add a question'" />

    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="panel max-w-3xl space-y-5 p-5 sm:p-6">
            <x-admin.field name="question" label="Question" :value="$faq->question" required maxlength="300" />
            <x-admin.textarea name="answer" label="Answer" :value="$faq->answer" rows="5" required maxlength="5000" help="Plain text. Line breaks are kept." />
            <x-admin.checkbox name="is_active" label="Show on the Admissions page" :checked="$faq->is_active" />
        </div>
        <x-admin.form-actions :cancel="route('admin.faqs.index')" submit="Save question" />
    </form>
@endsection
