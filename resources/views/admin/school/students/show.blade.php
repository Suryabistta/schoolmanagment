@extends('layouts.admin')

@php $manage = auth()->user()->can('manage-students'); @endphp

@section('title', $student->fullName())
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => $student->fullName()]]" />@endsection

@section('content')
    <x-admin.page-header :title="$student->fullName()" :description="__('Admission no. :number', ['number' => $student->admission_no])">
        @if ($manage)
            <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-secondary" target="_blank">
                <x-heroicon-o-identification class="size-4" aria-hidden="true" /> {{ __('Print ID Card') }}
            </a>
            <a href="{{ route('admin.students.certificates.index', $student) }}" class="btn btn-secondary">
                <x-heroicon-o-document-text class="size-4" aria-hidden="true" /> {{ __('Certificates') }}
            </a>
            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-primary"><x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> {{ __('Edit') }}</a>
        @endif
    </x-admin.page-header>

    @if ($student->isErased())
        <p class="mb-6 rounded-(--radius-card) border border-line bg-surface p-4 text-sm text-ink" role="status">
            {{ __('This student\'s personal data was erased on :date. Fees, attendance and results are kept under the admission number.', ['date' => \App\Support\NepaliDate::format($student->erased_at)]) }}
        </p>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-profile">
                <h2 id="h-profile" class="mb-4 font-semibold text-ink">{{ __('Profile') }}</h2>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    @if ($student->name_np)
                        <div><dt class="text-muted">{{ __('Name in Nepali') }}</dt><dd class="text-ink" lang="ne">{{ $student->name_np }}</dd></div>
                    @endif
                    <div><dt class="text-muted">{{ __('Gender') }}</dt><dd class="text-ink">{{ $student->gender->label() }}</dd></div>
                    <div><dt class="text-muted">{{ __('Blood Group') }}</dt><dd class="text-ink font-bold {{ $student->blood_group ? 'text-rose-600' : '' }}">{{ $student->blood_group ?: '—' }}</dd></div>
                    <div><dt class="text-muted">{{ __('Status') }}</dt><dd><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></dd></div>
                    <div><dt class="text-muted">{{ __('Admitted on') }}</dt><dd class="text-ink">{{ \App\Support\NepaliDate::format($student->admitted_on) }}</dd></div>
                    @if ($details)
                        <div><dt class="text-muted">{{ __('Govt IEMIS Code') }}</dt><dd class="text-ink font-mono">{{ $student->emis_no ?: '—' }}</dd></div>
                        <div><dt class="text-muted">{{ __('Birth Registration No') }}</dt><dd class="text-ink font-mono">{{ $student->birth_registration_no ?: '—' }}</dd></div>
                        <div><dt class="text-muted">{{ __('Date of birth') }}</dt><dd class="text-ink">{{ $student->date_of_birth ? \App\Support\NepaliDate::format($student->date_of_birth) : '—' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-muted">{{ __('Address') }}</dt><dd class="text-ink">{{ $student->address ?: '—' }}</dd></div>
                    @endif
                </dl>
            </section>

            @can('manage-students')
                <section class="panel p-5 sm:p-6" aria-labelledby="h-student-app">
                    <h2 id="h-student-app" class="font-semibold text-ink">{{ __('Student app access') }}</h2>
                    <p class="mt-1 text-sm text-muted">{!! __('Lets the student sign in to the school app with admission number <span class="font-mono">:number</span> and a PIN, usually for grades 9–12. Students see their own homework, routine, results and attendance.', ['number' => e($student->admission_no)]) !!}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <span class="text-sm {{ $student->hasAppAccess() ? 'text-green-700' : 'text-muted' }}">{{ $student->hasAppAccess() ? __('App access on') : __('No app access') }}</span>
                        <form method="POST" action="{{ route('admin.students.app-pin', $student) }}"
                              data-confirm="{{ $student->hasAppAccess() ? __('Reset the PIN? The student will be signed out on every phone.') : __('Create an app PIN for this student?') }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary">{{ $student->hasAppAccess() ? __('Reset PIN') : __('Give app access') }}</button>
                        </form>
                        @if ($student->hasAppAccess())
                            <form method="POST" action="{{ route('admin.students.app-pin.destroy', $student) }}" data-confirm="{{ __('Remove app access for this student?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-action text-red-700">{{ __('Remove access') }}</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endcan

            @if ($details)
                <section class="panel p-5 sm:p-6" aria-labelledby="h-guardians">
                    <h2 id="h-guardians" class="mb-4 font-semibold text-ink">{{ __('Guardians') }}</h2>
                    @forelse ($student->guardians as $guardian)
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-line py-3 text-sm first:border-0 first:pt-0">
                            <div>
                                <span class="font-medium text-ink">{{ $guardian->name }}</span>
                                <span class="text-muted">· {{ \App\Enums\GuardianRelation::tryFrom($guardian->pivot->relation)?->label() ?? $guardian->pivot->relation }}</span>
                                @if ($guardian->pivot->is_primary)<span class="badge ml-1 bg-brand-50 text-brand">{{ __('Primary') }}</span>@endif
                                @if ($guardian->occupation)<span class="block text-xs text-muted">{{ $guardian->occupation }}</span>@endif
                            </div>
                            <div class="text-right">
                                <a href="tel:{{ $guardian->phone }}" class="text-link hover:underline">{{ $guardian->phone }}</a>
                                @if ($guardian->email)<span class="block text-xs text-muted">{{ $guardian->email }}</span>@endif
                                @can('manage-students')
                                    <div class="mt-2 flex flex-wrap justify-end gap-2">
                                        <span class="text-xs {{ $guardian->hasAppAccess() ? 'text-green-700' : 'text-muted' }}">
                                            {{ $guardian->hasAppAccess() ? __('App access on') : __('No app access') }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.guardians.app-pin', [$student, $guardian]) }}"
                                              data-confirm="{{ $guardian->hasAppAccess() ? __('Reset the app PIN? They will be signed out on every phone.') : __('Create an app PIN for this parent?') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-medium text-link hover:underline">{{ $guardian->hasAppAccess() ? __('Reset app PIN') : __('Give app access') }}</button>
                                        </form>
                                        @if ($guardian->hasAppAccess())
                                            <form method="POST" action="{{ route('admin.guardians.app-pin.destroy', [$student, $guardian]) }}"
                                                  data-confirm="{{ __('Remove app access for this parent?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-red-700 hover:underline">{{ __('Remove access') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('No guardian recorded.') }}</p>
                    @endforelse
                </section>
            @endif

            @if (module_enabled('attendance'))
                @include('admin.attendance.partials.student-summary')
            @endif

            @if (module_enabled('exams'))
                @include('admin.exams.partials.student-results')
            @endif

            <section class="panel p-5 sm:p-6" aria-labelledby="h-enrollments">
                <h2 id="h-enrollments" class="mb-4 font-semibold text-ink">{{ __('Class history') }}</h2>
                @if ($student->enrollments->isEmpty())
                    <p class="text-sm text-muted">{{ __('Not placed in any class yet.') }}</p>
                @else
                    <div class="overflow-x-auto table-stack relative">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-muted"><tr><th class="py-2 font-medium">{{ __('Year') }}</th><th class="py-2 font-medium">{{ __('Class') }}</th><th class="py-2 font-medium">{{ __('Roll') }}</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($student->enrollments as $enrollment)
                                <tr>
                                    <td class="py-2">{{ $enrollment->academicYear->name }}@if ($current && $enrollment->academic_year_id === $current->id) <span class="text-xs text-muted">{{ __('(current)') }}</span>@endif</td>
                                    <td class="py-2">{{ $enrollment->section->label() }}</td>
                                    <td class="py-2">{{ $enrollment->roll_no ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-5">
            <div class="panel grid place-items-center p-5">
                @if ($student->photoUrl())
                    <img src="{{ $student->photoUrl() }}" alt="{{ __('Photo of :name', ['name' => $student->fullName()]) }}" class="size-40 rounded-(--radius-card) object-cover">
                @else
                    <span class="grid size-40 place-items-center rounded-(--radius-card) bg-brand-50 text-4xl text-brand" aria-hidden="true">{{ mb_substr($student->first_name, 0, 1) }}</span>
                @endif
            </div>

            @if (! empty($feeSummary))
                @include('admin.fees.partials.student-dues', ['summary' => $feeSummary])
            @endif

            @if ($manage && isset($sectionOptions))
                <form method="POST" action="{{ route('admin.students.enroll', $student) }}" class="panel space-y-4 p-5" x-data="{ saving: false }" @submit="saving = true">
                    @csrf
                    @method('PUT')
                    <h2 class="font-semibold text-ink">{{ __('Place in a class') }}</h2>
                    @if ($years && $sectionOptions)
                        @php $currentEnrollment = $current ? $student->enrollments->firstWhere('academic_year_id', $current->id) : null; @endphp
                        <x-admin.select name="academic_year_id" :label="__('Academic year')" :options="$years" :value="$currentYearId" required />
                        <x-admin.select name="section_id" :label="__('Class and section')" :options="$sectionOptions" :value="$currentEnrollment?->section_id" :placeholder="__('Choose')" required />
                        <x-admin.field name="roll_no" type="number" :label="__('Roll number')" :value="$currentEnrollment?->roll_no" min="1" max="9999" />
                        <p class="form-help">{{ __('Replaces any placement the student already has in that year.') }}</p>
                        <button type="submit" class="btn btn-secondary w-full" :disabled="saving">{{ __('Save placement') }}</button>
                    @else
                        <p class="text-sm text-muted">{{ __('Add an academic year and classes first.') }}</p>
                    @endif
                </form>

                @can('exportData', $student)
                    <section class="panel space-y-4 p-5 text-sm" aria-labelledby="h-privacy" x-data="{ erase: {{ $errors->erase->any() ? 'true' : 'false' }} }">
                        <div>
                            <h2 id="h-privacy" class="font-semibold text-ink">{{ __('Privacy requests') }}</h2>
                            <p class="mt-1 text-muted">{{ __('Under the Individual Privacy Act, a student or their guardian may ask for the data the school holds, or ask for it to be erased once the student has left.') }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.students.data-export', $student) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary w-full"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download this student\'s data') }}</button>
                            <p class="form-help">{{ __('A ZIP with a readable summary, the same data as JSON, and the photos. The download is recorded in the activity log.') }}</p>
                        </form>
                        @if (! $student->isErased() && $student->status !== \App\Enums\StudentStatus::Active)
                            <div class="border-t border-line pt-4">
                                <button type="button" class="link-action text-red-700" @click="erase = !erase" :aria-expanded="erase.toString()" aria-controls="erase-form">{{ __('Erase personal data…') }}</button>
                                <form id="erase-form" method="POST" action="{{ route('admin.students.erase', $student) }}" x-show="erase" x-cloak x-transition:enter.opacity.duration.150ms class="mt-3 space-y-3 rounded-(--radius-control) bg-red-50 p-3"
                                      data-confirm="{{ __('Erase this student\'s personal data? This cannot be undone.') }}">
                                    @csrf
                                    <p class="text-red-900">{{ __('Removes the name, date of birth, address, photo, ID numbers, app access, chats, leave requests and gate passes, and guardians who have no other child here. Fees, attendance, results and certificates stay under the admission number so accounts and registers still add up.') }}</p>
                                    <div>
                                        <label for="f-confirm_admission_no" class="form-label">{!! __('Type the admission number <span class="font-mono">:number</span> to confirm', ['number' => e($student->admission_no)]) !!}</label>
                                        <input id="f-confirm_admission_no" name="confirm_admission_no" class="form-input font-mono" required autocomplete="off"
                                               @error('confirm_admission_no', 'erase') aria-invalid="true" aria-describedby="f-confirm_admission_no-error" @enderror>
                                        @error('confirm_admission_no', 'erase')<p id="f-confirm_admission_no-error" class="form-error">{{ $message }}</p>@enderror
                                    </div>
                                    <button type="submit" class="btn btn-danger w-full">{{ __('Erase personal data') }}</button>
                                </form>
                            </div>
                        @elseif ($student->status === \App\Enums\StudentStatus::Active)
                            <p class="border-t border-line pt-4 text-xs text-muted">{{ __('Erasing personal data is possible once the student has left, graduated or transferred.') }}</p>
                        @endif
                    </section>
                @endcan

                <div class="panel p-5 text-sm">
                    <x-admin.delete-button :action="route('admin.students.destroy', $student)" :label="__('Remove student')" what="{{ $student->fullName() }}" :confirm="__('The record is archived (class history is kept for reports) and disappears from lists. To record that the student left, change the status instead.')" />
                </div>
            @endif
        </div>
    </div>
@endsection
