@extends('layouts.admin')

@php
    $editing = $student->exists;
    $rows = old('guardians', $guardians);
    $primary = (int) old('primary_guardian', collect($guardians)->search(fn ($g) => ! empty($g['is_primary'])) ?: 0);
@endphp

@section('title', $editing ? 'Edit student' : 'Admit a student')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Students', 'url' => route('admin.students.index')], ['label' => $editing ? $student->fullName() : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$student->fullName() : 'Admit a student'" description="Record only what the school needs (Individual Privacy Act 2075). Date of birth, address and guardian details are visible to school admins only." />

    <form method="POST" action="{{ $editing ? route('admin.students.update', $student) : route('admin.students.store') }}" enctype="multipart/form-data" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-6">
                <section class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-labelledby="h-student">
                    <h2 id="h-student" class="font-semibold text-ink sm:col-span-2">Student</h2>
                    <x-admin.field name="first_name" label="First name" :value="$student->first_name" required maxlength="80" />
                    <x-admin.field name="last_name" label="Last name" :value="$student->last_name" required maxlength="80" />
                    <x-admin.field name="name_np" label="Name in Nepali" :value="$student->name_np" maxlength="150" lang="ne" placeholder="देवनागरीमा नाम" />
                    <x-admin.select name="gender" label="Gender" :options="\App\Enums\Gender::options()" :value="$student->gender" placeholder="Choose" required />
                    <div>
                        <label for="blood_group" class="form-label">Blood Group</label>
                        <select id="blood_group" name="blood_group" class="form-input">
                            <option value="">Unknown / Not tested</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                <option value="{{ $bg }}" @selected(old('blood_group', $student->blood_group) === $bg)>{{ $bg }}</option>
                            @endforeach
                        </select>
                        @error('blood_group') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <x-admin.field name="emis_no" label="Govt IEMIS Code" :value="$student->emis_no" maxlength="30" placeholder="9-digit student code" />
                    <x-admin.field name="birth_registration_no" label="Birth Reg. Certificate No" :value="$student->birth_registration_no" maxlength="50" placeholder="Ward birth certificate no." />
                    <x-admin.date-field name="date_of_birth" label="Date of birth" :value="$student->date_of_birth" />
                    <x-admin.date-field name="admitted_on" label="Admitted on" :value="$student->admitted_on" required />
                    <div class="sm:col-span-2">
                        <x-admin.field name="address" label="Address" :value="$student->address" maxlength="255" placeholder="Ward, municipality, district" />
                    </div>
                </section>

                <section class="panel space-y-5 p-5 sm:p-6" aria-labelledby="h-guardians">
                    <div>
                        <h2 id="h-guardians" class="font-semibold text-ink">Guardians</h2>
                        <p class="text-sm text-muted">Up to {{ \App\Http\Requests\Admin\School\StudentRequest::MAX_GUARDIANS }}. Siblings share a guardian record when the phone number matches. Leave a row blank to skip it.</p>
                    </div>
                    @for ($i = 0; $i < \App\Http\Requests\Admin\School\StudentRequest::MAX_GUARDIANS; $i++)
                        @php $g = $rows[$i] ?? []; @endphp
                        <fieldset class="grid gap-4 border-t border-line pt-4 first-of-type:border-0 first-of-type:pt-0 sm:grid-cols-3">
                            <legend class="sr-only">Guardian {{ $i + 1 }}</legend>
                            <x-admin.field name="guardians[{{ $i }}][name]" label="Name" :value="$g['name'] ?? null" maxlength="150" />
                            <x-admin.field name="guardians[{{ $i }}][phone]" type="tel" label="Phone" :value="$g['phone'] ?? null" maxlength="20" placeholder="98XXXXXXXX" />
                            <x-admin.select name="guardians[{{ $i }}][relation]" label="Relation" :options="\App\Enums\GuardianRelation::options()" :value="$g['relation'] ?? null" placeholder="Choose" />
                            @error("guardians.$i.relation")<p class="form-error sm:col-span-3 -mt-3">{{ $message }}</p>@enderror
                            <x-admin.field name="guardians[{{ $i }}][email]" type="email" label="Email" :value="$g['email'] ?? null" maxlength="150" />
                            <x-admin.field name="guardians[{{ $i }}][occupation]" label="Occupation" :value="$g['occupation'] ?? null" maxlength="100" />
                            <label class="flex items-center gap-2 self-end pb-2 text-sm"><input type="radio" name="primary_guardian" value="{{ $i }}" @checked($primary === $i)> Primary contact</label>
                        </fieldset>
                    @endfor
                    @error('guardians')<p class="form-error">{{ $message }}</p>@enderror
                </section>
            </div>

            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.field name="admission_no" label="Admission number" :value="$student->admission_no" maxlength="30" :help="$editing ? null : 'Leave blank to generate one, e.g. '.\App\Services\SchoolManagement\StudentService::bsYear(today()).'-0001.'" />
                    @if ($editing)
                        <x-admin.select name="status" label="Status" :options="\App\Enums\StudentStatus::options()" :value="$student->status" required />
                    @endif
                </div>
                @unless ($editing)
                    <div class="panel space-y-5 p-5">
                        <h2 class="font-semibold text-ink">Class placement</h2>
                        @if ($years && $sectionOptions)
                            <x-admin.select name="academic_year_id" label="Academic year" :options="$years" :value="$currentYearId" placeholder="Not placed yet" />
                            <x-admin.select name="section_id" label="Class and section" :options="$sectionOptions" placeholder="Choose" />
                            <x-admin.field name="roll_no" type="number" label="Roll number" min="1" max="9999" />
                        @else
                            <p class="text-sm text-muted">Add an academic year and classes first to place students in a class.</p>
                        @endif
                    </div>
                @endunless
                <div class="panel p-5">
                    <x-admin.image-field name="photo" label="Photo" :current="$student->photo" :current-url="$student->photoUrl()" help="Passport-style. JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="$editing ? route('admin.students.show', $student) : route('admin.students.index')" :submit="$editing ? 'Save student' : 'Admit student'" />
    </form>
@endsection
