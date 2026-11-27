@extends('layouts.admin')

@php
    $editing = $student->exists;
    $rows = old('guardians', $guardians);
    $primary = (int) old('primary_guardian', collect($guardians)->search(fn ($g) => ! empty($g['is_primary'])) ?: 0);
@endphp

@section('title', $editing ? __('Edit student') : __('Admit a student'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => $editing ? $student->fullName() : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $student->fullName()]) : __('Admit a student')" :description="__('Only school admins see the date of birth, address and guardians (Privacy Act 2075).')" />

    <form method="POST" action="{{ $editing ? route('admin.students.update', $student) : route('admin.students.store') }}" enctype="multipart/form-data" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-6">
                <section class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-labelledby="h-student">
                    <h2 id="h-student" class="form-section-title sm:col-span-2">{{ __('Student') }}</h2>
                    <x-admin.field name="first_name" :label="__('First name')" :value="$student->first_name" required maxlength="80" />
                    <x-admin.field name="last_name" :label="__('Last name')" :value="$student->last_name" required maxlength="80" />
                    <x-admin.field name="name_np" :label="__('Name in Nepali')" :value="$student->name_np" maxlength="150" lang="ne" placeholder="देवनागरीमा नाम" />
                    <x-admin.select name="gender" :label="__('Gender')" :options="\App\Enums\Gender::options()" :value="$student->gender" :placeholder="__('Choose')" required />
                    <div>
                        <label for="blood_group" class="form-label">{{ __('Blood Group') }}</label>
                        <select id="blood_group" name="blood_group" class="form-select w-full">
                            <option value="">{{ __('Unknown / Not tested') }}</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                <option value="{{ $bg }}" @selected(old('blood_group', $student->blood_group) === $bg)>{{ $bg }}</option>
                            @endforeach
                        </select>
                        @error('blood_group') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <x-admin.field name="emis_no" :label="__('Govt IEMIS Code')" :value="$student->emis_no" maxlength="30" :placeholder="__('9-digit student code')" />
                    <x-admin.field name="birth_registration_no" :label="__('Birth Reg. Certificate No')" :value="$student->birth_registration_no" maxlength="50" :placeholder="__('Ward birth certificate no.')" />
                    <x-admin.date-field name="date_of_birth" :label="__('Date of birth')" :value="$student->date_of_birth" />
                    <x-admin.date-field name="admitted_on" :label="__('Admitted on')" :value="$student->admitted_on" required />
                    <div class="sm:col-span-2">
                        <x-admin.field name="address" :label="__('Address')" :value="$student->address" maxlength="255" :placeholder="__('Ward, municipality, district')" />
                    </div>
                </section>

                <section class="card space-y-5 p-5 sm:p-6" aria-labelledby="h-guardians">
                    <div>
                        <h2 id="h-guardians" class="form-section-title">{{ __('Guardians') }}</h2>
                        <p class="form-section-help">{{ __('Up to :count. Siblings share a guardian record when the phone number matches. Leave a row blank to skip it.', ['count' => \App\Http\Requests\Admin\School\StudentRequest::MAX_GUARDIANS]) }}</p>
                    </div>
                    @for ($i = 0; $i < \App\Http\Requests\Admin\School\StudentRequest::MAX_GUARDIANS; $i++)
                        @php $g = $rows[$i] ?? []; @endphp
                        <fieldset class="grid grid-cols-1 gap-5 border-t border-line-soft pt-5 first-of-type:border-0 first-of-type:pt-0 sm:grid-cols-3">
                            <legend class="sr-only">{{ __('Guardian :number', ['number' => $i + 1]) }}</legend>
                            <x-admin.field name="guardians[{{ $i }}][name]" :label="__('Name')" :value="$g['name'] ?? null" maxlength="150" />
                            <x-admin.field name="guardians[{{ $i }}][phone]" type="tel" :label="__('Phone')" :value="$g['phone'] ?? null" maxlength="20" placeholder="98XXXXXXXX" />
                            <x-admin.select name="guardians[{{ $i }}][relation]" :label="__('Relation')" :options="\App\Enums\GuardianRelation::options()" :value="$g['relation'] ?? null" :placeholder="__('Choose')" />
                            @error("guardians.$i.relation")<p class="form-error sm:col-span-3 -mt-3">{{ $message }}</p>@enderror
                            <x-admin.field name="guardians[{{ $i }}][email]" type="email" :label="__('Email')" :value="$g['email'] ?? null" maxlength="150" />
                            <x-admin.field name="guardians[{{ $i }}][occupation]" :label="__('Occupation')" :value="$g['occupation'] ?? null" maxlength="100" />
                            <label class="flex min-h-10 items-center gap-2 self-end text-sm text-ink"><input type="radio" name="primary_guardian" value="{{ $i }}" @checked($primary === $i) class="size-4 border-slate-300 text-brand focus:ring-link/30"> {{ __('Primary contact') }}</label>
                        </fieldset>
                    @endfor
                    @error('guardians')<p class="form-error">{{ $message }}</p>@enderror
                </section>
            </div>

            <div class="space-y-6">
                <div class="card space-y-5 p-5">
                    <x-admin.field name="admission_no" :label="__('Admission number')" :value="$student->admission_no" maxlength="30" :help="$editing ? null : __('Leave blank to generate one, e.g. :example.', ['example' => \App\Services\SchoolManagement\StudentService::bsYear(today()).'-0001'])" />
                    @if ($editing)
                        <x-admin.select name="status" :label="__('Status')" :options="\App\Enums\StudentStatus::options()" :value="$student->status" required />
                    @endif
                </div>
                @unless ($editing)
                    <div class="card space-y-5 p-5">
                        <h2 class="form-section-title">{{ __('Class placement') }}</h2>
                        @if ($years && $sectionOptions)
                            <x-admin.select name="academic_year_id" :label="__('Academic year')" :options="$years" :value="$currentYearId" :placeholder="__('Not placed yet')" />
                            <x-admin.select name="section_id" :label="__('Class and section')" :options="$sectionOptions" :placeholder="__('Choose')" />
                            <x-admin.field name="roll_no" type="number" :label="__('Roll number')" min="1" max="9999" />
                        @else
                            <p class="text-sm text-muted">{{ __('Add an academic year and classes first to place students in a class.') }}</p>
                        @endif
                    </div>
                @endunless
                <div class="card p-5">
                    <x-admin.image-field name="photo" :label="__('Photo')" :current="$student->photo" :current-url="$student->photoUrl()" :help="__('Passport-style. JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="$editing ? route('admin.students.show', $student) : route('admin.students.index')" :submit="$editing ? __('Save student') : __('Admit student')" />
    </form>
@endsection
