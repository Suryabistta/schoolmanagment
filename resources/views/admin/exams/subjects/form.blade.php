@extends('layouts.admin')

@php $editing = $subject->exists; @endphp

@section('title', $editing ? 'Edit subject' : 'Add a subject')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Subjects', 'url' => route('admin.exams.subjects.index')], ['label' => $editing ? $subject->name : 'New subject']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$subject->name : 'Add a subject'" />

    <form method="POST" action="{{ $editing ? route('admin.exams.subjects.update', $subject) : route('admin.exams.subjects.store') }}" x-data="{ saving: false, practical: {{ (float) old('practical_full_marks', $subject->practical_full_marks) > 0 ? 'true' : 'false' }}, elective: {{ old('kind', $subject->kind?->value) === 'elective' ? 'true' : 'false' }} }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.select name="school_class_id" label="Class" :options="$classes" :value="$subject->school_class_id" placeholder="Choose a class" required />
            <x-admin.field name="name" label="Subject name" :value="$subject->name" required maxlength="100" placeholder="e.g. Science and Technology" />
            <x-admin.field name="name_np" label="Name in Nepali" :value="$subject->name_np" maxlength="100" lang="ne" placeholder="e.g. विज्ञान तथा प्रविधि" help="Shown on the Nepali marksheet." />
            <x-admin.field name="code" label="Subject code" :value="$subject->code" maxlength="20" />
            <x-admin.select name="kind" :label="__('Kind')" :options="$kinds" :value="$subject->kind" x-on:change="elective = $event.target.value === 'elective'"
                :help="__('Compulsory: every student of the class. Elective: only the students ticked under Exams → Electives.')" />
            <div x-show="elective" x-cloak class="grid gap-5 sm:col-span-2 sm:grid-cols-2">
                <div>
                    <x-admin.field name="elective_group" :label="__('Elective group')" :value="$subject->elective_group" maxlength="50" list="elective-groups" :placeholder="__('e.g. Optional I')"
                        :help="__('Electives with the same group: each student picks a set number of them. Leave blank for a stand-alone optional subject.')" />
                    <datalist id="elective-groups">@foreach ($groupNames as $g)<option value="{{ $g }}">@endforeach</datalist>
                </div>
                <x-admin.field name="elective_picks" type="number" :label="__('Students pick')" :value="$subject->elective_picks ?? 1" min="1" max="10"
                    :help="__('How many subjects of this group each student takes. Applies to the whole group.')" />
            </div>
            <x-admin.field name="credit_hours" type="number" step="0.25" label="Credit hours" :value="$subject->credit_hours" required min="0.5" max="20" help="Weights this subject in the GPA." />
            <x-admin.field name="sort_order" type="number" label="Order" :value="$subject->sort_order" min="0" max="999" />
            <x-admin.field name="theory_full_marks" type="number" step="0.5" label="Theory full marks" :value="$subject->theory_full_marks" required min="1" max="1000" />
            <x-admin.field name="theory_pass_marks" type="number" step="0.5" label="Theory pass marks" :value="$subject->theory_pass_marks" required min="0" help="NEB: 35% of full marks. Below this the theory grade is NG." />
            <x-admin.field name="practical_full_marks" type="number" step="0.5" label="Practical full marks" :value="$subject->practical_full_marks" min="0" max="1000" help="0 if there is no practical / internal assessment." x-on:input="practical = $event.target.value > 0" />
            <div x-show="practical">
                <x-admin.field name="practical_pass_marks" type="number" step="0.5" label="Practical pass marks" :value="$subject->practical_pass_marks" min="0" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.exams.subjects.index')" submit="Save subject" />
    </form>
@endsection
