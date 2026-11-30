@extends('layouts.admin')

@section('title', __('Issue Certificate: :name', ['name' => $student->fullName()]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Students'), 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => __('Certificates'), 'url' => route('admin.students.certificates.index', $student)],
        ['label' => __('Issue')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Issue Certificate: :name', ['name' => $student->fullName()])" :description="__('Generate official Character, Transfer, or Bonafide Recommendation Certificate.')" />

    <form method="POST" action="{{ route('admin.students.certificates.store', $student) }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf

        <div class="card space-y-5 p-5 sm:p-6" x-data="{ certType: @js(old('type', $type)) }">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="type" class="form-label required">{{ __('Certificate Type') }}</label>
                    <select id="type" name="type" x-model="certType" class="form-select w-full" required>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', $type) === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <x-admin.date-field name="issued_on" id="issued_on" :label="__('Issue date')" :value="today()" required
                                    :help="__('Printed on the certificate in BS.')" />

                <div>
                    <label for="class_name" class="form-label">{{ __('Class / Grade Completed or Studying') }}</label>
                    <input type="text" id="class_name" name="class_name" value="{{ old('class_name', $student->currentEnrollment?->section?->label()) }}" placeholder="{{ __('e.g. Grade 10 (SEE)') }}" class="form-input">
                    @error('class_name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="conduct" class="form-label required">{{ __('Moral Conduct & Character') }}</label>
                    <select id="conduct" name="conduct" class="form-select w-full" required>
                        <option value="Good" @selected(old('conduct') === 'Good')>Good (राम्रो)</option>
                        <option value="Very Good" @selected(old('conduct') === 'Very Good')>Very Good (धेरै राम्रो)</option>
                        <option value="Excellent" @selected(old('conduct') === 'Excellent')>Excellent (उत्कृष्ट)</option>
                        <option value="Satisfactory" @selected(old('conduct') === 'Satisfactory')>Satisfactory (सन्तोषजनक)</option>
                    </select>
                    @error('conduct') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div x-show="certType === 'character' || certType === 'transfer'" x-transition:enter.opacity.duration.150ms x-cloak>
                    <label for="gpa" class="form-label">{{ __('GPA / Grade / Division (Optional)') }}</label>
                    <input type="text" id="gpa" name="gpa" value="{{ old('gpa') }}" placeholder="{{ __('e.g. 3.65 (A+)') }}" class="form-input">
                    @error('gpa') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="certType === 'transfer'" x-transition:enter.opacity.duration.150ms x-cloak>
                    <label for="reason_for_leaving" class="form-label">{{ __('Reason for Leaving School') }}</label>
                    <input type="text" id="reason_for_leaving" name="reason_for_leaving" value="{{ old('reason_for_leaving', 'Parent relocation / Passed grade') }}" class="form-input">
                    @error('reason_for_leaving') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="remarks" class="form-label">{{ __('Additional Remarks / Special Recommendation (Optional)') }}</label>
                <textarea id="remarks" name="remarks" rows="3" class="form-textarea" placeholder="{{ __('e.g. He/She was an active participant in school extracurricular activities and sports.') }}">{{ old('remarks') }}</textarea>
                @error('remarks') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.students.certificates.index', $student)" :submit="__('Generate & Print Certificate')" />
    </form>
@endsection
