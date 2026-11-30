@extends('layouts.admin')

@section('title', __('Issue gate pass'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Gate passes'), 'url' => route('admin.outpass.index')],
        ['label' => __('Issue gate pass')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Issue gate pass')" :description="__('The pass is approved when you save it. Print the slip for the gate.')" />

    <form method="POST" action="{{ route('admin.outpass.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <x-admin.student-picker name="student_id" for="outpass" :label="__('Student')" required />
            </div>
            <x-admin.select name="pass_type" :label="__('Pass type')" required
                :options="['day_outpass' => __('Day outpass (short visit)'), 'homepass' => __('Homepass (weekend or holiday)'), 'medical' => __('Medical or hospital'), 'emergency' => __('Emergency')]" />
            <x-admin.field name="reason" id="reason" :label="__('Reason')" required :placeholder="__('e.g. Doctor appointment / Family function')" />
            <x-admin.date-field name="departure_at" id="departure_at" :label="__('Leaves at')" :time="true" :value="now()" required />
            <x-admin.date-field name="expected_return_at" id="expected_return_at" :label="__('Back by')" :time="true" :value="now()->addHours(4)" required />
            <x-admin.field name="guardian_name" id="guardian_name" :label="__('Guardian or escort')" :placeholder="__('Person taking the student')" />
            <x-admin.field name="guardian_phone" id="guardian_phone" type="tel" :label="__('Guardian phone')" :placeholder="__('Contact phone')" class="tabular-nums" />
            <div class="sm:col-span-2">
                <x-admin.textarea name="notes" :label="__('Notes for the gate')" rows="2" :placeholder="__('Special authorization, luggage checked...')" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.outpass.index')" :submit="__('Issue gate pass')" />
    </form>
@endsection
