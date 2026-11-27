@extends('layouts.admin')

@php $editing = $term->exists; @endphp

@section('title', $editing ? __('Edit exam') : __('Add an exam'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Exam terms'), 'url' => route('admin.exams.terms.index')], ['label' => $editing ? $term->name : __('New exam')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $term->name]) : __('Add an exam')" />

    <form method="POST" action="{{ $editing ? route('admin.exams.terms.update', $term) : route('admin.exams.terms.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            @unless ($editing)
                <x-admin.select name="academic_year_id" :label="__('Academic year')" :options="$years" :value="$term->academic_year_id" required />
            @endunless
            <x-admin.field name="name" :label="__('Exam name')" :value="$term->name" required maxlength="100" :placeholder="__('e.g. First terminal')" />
            <x-admin.field name="name_np" :label="__('Name in Nepali')" :value="$term->name_np" maxlength="100" lang="ne" :placeholder="__('e.g. प्रथम त्रैमासिक परीक्षा')" />
            <x-admin.field name="weightage" type="number" :label="__('Weightage (%)')" :value="$term->weightage" required min="0" max="100" :help="__('Share of the annual result. 0 leaves it out of the annual result.')" />
            <x-admin.field name="sort_order" type="number" :label="__('Order')" :value="$term->sort_order" min="0" max="999" />
            <x-admin.date-field name="starts_on" :label="__('Exam starts')" :value="$term->starts_on" />
            <x-admin.date-field name="result_on" :label="__('Result date')" :value="$term->result_on" :help="__('Printed on the marksheet.')" />
        </div>

        <x-admin.form-actions :cancel="route('admin.exams.terms.index')" :submit="__('Save exam')" />
    </form>
@endsection
