@extends('layouts.admin')

@section('title', 'Issue Student Gate Pass')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Gate Pass', 'url' => route('admin.outpass.index')],
        ['label' => 'Issue Pass']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Issue Student Gate Pass" description="Authorize campus exit for day outpass, homepass, or emergency/medical leave.">
        <a href="{{ route('admin.outpass.index') }}" class="btn btn-secondary">Back to Gate Log</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please fix the following errors:</h3>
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

            <div>
                <label for="student_id" class="form-label required">Select Student</label>
                <select name="student_id" id="student_id" class="form-select w-full" required>
                    <option value="">-- Choose Student --</option>
                    @foreach ($students as $st)
                        <option value="{{ $st->id }}" {{ old('student_id') == $st->id ? 'selected' : '' }}>
                            {{ $st->fullName() }} ({{ $st->admission_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pass_type" class="form-label required">Pass Type</label>
                    <select name="pass_type" id="pass_type" class="form-select w-full" required>
                        <option value="day_outpass" {{ old('pass_type') === 'day_outpass' ? 'selected' : '' }}>Day Outpass (Short Visit)</option>
                        <option value="homepass" {{ old('pass_type') === 'homepass' ? 'selected' : '' }}>Homepass (Weekend / Holiday)</option>
                        <option value="medical" {{ old('pass_type') === 'medical' ? 'selected' : '' }}>Medical / Hospital</option>
                        <option value="emergency" {{ old('pass_type') === 'emergency' ? 'selected' : '' }}>Emergency</option>
                    </select>
                </div>
                <div>
                    <label for="reason" class="form-label required">Reason for Leaving</label>
                    <input type="text" name="reason" id="reason" value="{{ old('reason') }}" placeholder="e.g. Doctor appointment / Family function" class="form-input w-full" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="departure_at" class="form-label required">Departure Time</label>
                    <input type="datetime-local" name="departure_at" id="departure_at" value="{{ old('departure_at', now()->format('Y-m-d\TH:i')) }}" class="form-input w-full font-mono" required>
                </div>
                <div>
                    <label for="expected_return_at" class="form-label required">Expected Return Time</label>
                    <input type="datetime-local" name="expected_return_at" id="expected_return_at" value="{{ old('expected_return_at', now()->addHours(4)->format('Y-m-d\TH:i')) }}" class="form-input w-full font-mono" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="guardian_name" class="form-label">Guardian / Escort Name</label>
                    <input type="text" name="guardian_name" id="guardian_name" value="{{ old('guardian_name') }}" placeholder="Person taking the student" class="form-input w-full">
                </div>
                <div>
                    <label for="guardian_phone" class="form-label">Guardian Phone</label>
                    <input type="tel" name="guardian_phone" id="guardian_phone" value="{{ old('guardian_phone') }}" placeholder="Contact phone" class="form-input w-full font-mono">
                </div>
            </div>

            <div>
                <label for="notes" class="form-label">Gate Security Notes (Optional)</label>
                <textarea name="notes" id="notes" rows="2" class="form-input w-full" placeholder="Special authorization, luggage checked...">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.outpass.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Approve &amp; Issue Gate Pass</button>
            </div>
        </form>
    </div>
@endsection
