@extends('layouts.admin')

@section('title', 'Issue Certificate: ' . $student->fullName())
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Students', 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => 'Certificates', 'url' => route('admin.students.certificates.index', $student)],
        ['label' => 'Issue']
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Issue Certificate: {{ $student->fullName() }}</h1>
            <p class="text-sm text-muted">Generate official Character, Transfer, or Bonafide Recommendation Certificate.</p>
        </div>
        <a href="{{ route('admin.students.certificates.index', $student) }}" class="btn btn-secondary">Cancel</a>
    </div>

    <div class="max-w-2xl panel p-5 sm:p-6" x-data="{ certType: '{{ old('type', $type) }}' }">
        <form method="POST" action="{{ route('admin.students.certificates.store', $student) }}" class="space-y-4">
            @csrf

            <div>
                <label for="type" class="form-label">Certificate Type <span class="text-red-500">*</span></label>
                <select id="type" name="type" x-model="certType" class="form-input" required>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="issued_on" class="form-label">Issue Date (AD) <span class="text-red-500">*</span></label>
                    <input type="date" id="issued_on" name="issued_on" value="{{ old('issued_on', today()->format('Y-m-d')) }}" class="form-input" required>
                    @error('issued_on') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="issued_on_bs" class="form-label">Issue Date (Bikram Sambat - BS)</label>
                    <input type="text" id="issued_on_bs" name="issued_on_bs" value="{{ old('issued_on_bs', $bsDate) }}" placeholder="e.g. 2083-08-05" class="form-input font-mono">
                    @error('issued_on_bs') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="class_name" class="form-label">Class / Grade Completed or Studying</label>
                    <input type="text" id="class_name" name="class_name" value="{{ old('class_name', $student->currentEnrollment?->section?->label()) }}" placeholder="e.g. Grade 10 (SEE)" class="form-input">
                    @error('class_name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="conduct" class="form-label">Moral Conduct & Character <span class="text-red-500">*</span></label>
                    <select id="conduct" name="conduct" class="form-input" required>
                        <option value="Good" @selected(old('conduct') === 'Good')>Good (राम्रो)</option>
                        <option value="Very Good" @selected(old('conduct') === 'Very Good')>Very Good (धेरै राम्रो)</option>
                        <option value="Excellent" @selected(old('conduct') === 'Excellent')>Excellent (उत्कृष्ट)</option>
                        <option value="Satisfactory" @selected(old('conduct') === 'Satisfactory')>Satisfactory (सन्तोषजनक)</option>
                    </select>
                    @error('conduct') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div x-show="certType === 'character' || certType === 'transfer'" class="grid grid-cols-2 gap-4" x-cloak>
                <div>
                    <label for="gpa" class="form-label">GPA / Grade / Division (Optional)</label>
                    <input type="text" id="gpa" name="gpa" value="{{ old('gpa') }}" placeholder="e.g. 3.65 (A+)" class="form-input">
                    @error('gpa') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="certType === 'transfer'">
                    <label for="reason_for_leaving" class="form-label">Reason for Leaving School</label>
                    <input type="text" id="reason_for_leaving" name="reason_for_leaving" value="{{ old('reason_for_leaving', 'Parent relocation / Passed grade') }}" class="form-input">
                    @error('reason_for_leaving') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="remarks" class="form-label">Additional Remarks / Special Recommendation (Optional)</label>
                <textarea id="remarks" name="remarks" rows="2" class="form-input" placeholder="e.g. He/She was an active participant in school extracurricular activities and sports.">{{ old('remarks') }}</textarea>
                @error('remarks') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 border-t border-line flex items-center justify-between">
                <a href="{{ route('admin.students.certificates.index', $student) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Generate & Print Certificate</button>
            </div>
        </form>
    </div>
@endsection
