@extends('layouts.admin')

@php $editing = $term->exists; @endphp

@section('title', $editing ? 'Edit exam' : 'Add an exam')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Exam terms', 'url' => route('admin.exams.terms.index')], ['label' => $editing ? $term->name : 'New exam']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$term->name : 'Add an exam'" />

    <form method="POST" action="{{ $editing ? route('admin.exams.terms.update', $term) : route('admin.exams.terms.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            @unless ($editing)
                <x-admin.select name="academic_year_id" label="Academic year" :options="$years" :value="$term->academic_year_id" required />
            @endunless
            <x-admin.field name="name" label="Exam name" :value="$term->name" required maxlength="100" placeholder="e.g. First terminal" />
            <x-admin.field name="name_np" label="Name in Nepali" :value="$term->name_np" maxlength="100" lang="ne" placeholder="e.g. प्रथम त्रैमासिक परीक्षा" />
            <x-admin.field name="weightage" type="number" label="Weightage (%)" :value="$term->weightage" required min="0" max="100" help="Share of the annual result. 0 leaves it out of the annual result." />
            <x-admin.field name="sort_order" type="number" label="Order" :value="$term->sort_order" min="0" max="999" />
            <x-admin.date-field name="starts_on" label="Exam starts" :value="$term->starts_on" />
            <x-admin.date-field name="result_on" label="Result date" :value="$term->result_on" help="Printed on the marksheet." />
        </div>

        <x-admin.form-actions :cancel="route('admin.exams.terms.index')" submit="Save exam" />
    </form>
@endsection
