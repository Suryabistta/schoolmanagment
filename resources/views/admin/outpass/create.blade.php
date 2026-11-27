@extends('layouts.admin')

@section('title', __('Issue Student Gate Pass'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Gate Pass'), 'url' => route('admin.outpass.index')],
        ['label' => __('Issue Pass')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Issue Student Gate Pass')" :description="__('Authorize campus exit for day outpass, homepass, or emergency/medical leave.')">
        <a href="{{ route('admin.outpass.index') }}" class="btn btn-secondary">{{ __('Back to Gate Log') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.outpass.store') }}" class="card p-6 space-y-4">
            @csrf

            <x-admin.student-picker name="student_id" for="outpass" :label="__('Student')" required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pass_type" class="form-label required">{{ __('Pass Type') }}</label>
                    <select name="pass_type" id="pass_type" class="form-select w-full" required>
                        <option value="day_outpass" {{ old('pass_type') === 'day_outpass' ? 'selected' : '' }}>{{ __('Day Outpass (Short Visit)') }}</option>
                        <option value="homepass" {{ old('pass_type') === 'homepass' ? 'selected' : '' }}>{{ __('Homepass (Weekend / Holiday)') }}</option>
                        <option value="medical" {{ old('pass_type') === 'medical' ? 'selected' : '' }}>{{ __('Medical / Hospital') }}</option>
                        <option value="emergency" {{ old('pass_type') === 'emergency' ? 'selected' : '' }}>{{ __('Emergency') }}</option>
                    </select>
                </div>
                <div>
                    <label for="reason" class="form-label required">{{ __('Reason for Leaving') }}</label>
                    <input type="text" name="reason" id="reason" value="{{ old('reason') }}" placeholder="{{ __('e.g. Doctor appointment / Family function') }}" class="form-input w-full" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-admin.date-field name="departure_at" id="departure_at" :label="__('Departure Time')" :time="true" :value="now()" required />
                <x-admin.date-field name="expected_return_at" id="expected_return_at" :label="__('Expected Return Time')" :time="true" :value="now()->addHours(4)" required />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="guardian_name" class="form-label">{{ __('Guardian / Escort Name') }}</label>
                    <input type="text" name="guardian_name" id="guardian_name" value="{{ old('guardian_name') }}" placeholder="{{ __('Person taking the student') }}" class="form-input w-full">
                </div>
                <div>
                    <label for="guardian_phone" class="form-label">{{ __('Guardian Phone') }}</label>
                    <input type="tel" name="guardian_phone" id="guardian_phone" value="{{ old('guardian_phone') }}" placeholder="{{ __('Contact phone') }}" class="form-input w-full font-mono">
                </div>
            </div>

            <div>
                <label for="notes" class="form-label">{{ __('Gate Security Notes (Optional)') }}</label>
                <textarea name="notes" id="notes" rows="2" class="form-input w-full" placeholder="{{ __('Special authorization, luggage checked...') }}">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.outpass.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Approve & Issue Gate Pass') }}</button>
            </div>
        </form>
    </div>
@endsection
