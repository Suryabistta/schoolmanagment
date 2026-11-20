@extends('layouts.admin')

@php $manage = auth()->user()->can('manage-students'); @endphp

@section('title', $student->fullName())
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Students', 'url' => route('admin.students.index')], ['label' => $student->fullName()]]" />@endsection

@section('content')
    <x-admin.page-header :title="$student->fullName()" :description="'Admission no. '.$student->admission_no">
        @if ($manage)
            <a href="{{ route('admin.students.id-card', $student) }}" class="btn btn-secondary" target="_blank">
                <x-heroicon-o-identification class="size-4" aria-hidden="true" /> Print ID Card
            </a>
            <a href="{{ route('admin.students.certificates.index', $student) }}" class="btn btn-secondary">
                <x-heroicon-o-document-text class="size-4" aria-hidden="true" /> Certificates
            </a>
            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-primary"><x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> Edit</a>
        @endif
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-profile">
                <h2 id="h-profile" class="mb-4 font-semibold text-ink">Profile</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    @if ($student->name_np)
                        <div><dt class="text-muted">Name in Nepali</dt><dd class="text-ink" lang="ne">{{ $student->name_np }}</dd></div>
                    @endif
                    <div><dt class="text-muted">Gender</dt><dd class="text-ink">{{ $student->gender->label() }}</dd></div>
                    <div><dt class="text-muted">Blood Group</dt><dd class="text-ink font-bold {{ $student->blood_group ? 'text-rose-600' : '' }}">{{ $student->blood_group ?: '—' }}</dd></div>
                    <div><dt class="text-muted">Status</dt><dd><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></dd></div>
                    <div><dt class="text-muted">Admitted on</dt><dd class="text-ink">{{ \App\Support\NepaliDate::format($student->admitted_on) }}</dd></div>
                    @if ($details)
                        <div><dt class="text-muted">Govt IEMIS Code</dt><dd class="text-ink font-mono">{{ $student->emis_no ?: '—' }}</dd></div>
                        <div><dt class="text-muted">Birth Registration No</dt><dd class="text-ink font-mono">{{ $student->birth_registration_no ?: '—' }}</dd></div>
                        <div><dt class="text-muted">Date of birth</dt><dd class="text-ink">{{ $student->date_of_birth ? \App\Support\NepaliDate::format($student->date_of_birth) : '—' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-muted">Address</dt><dd class="text-ink">{{ $student->address ?: '—' }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($details)
                <section class="panel p-5 sm:p-6" aria-labelledby="h-guardians">
                    <h2 id="h-guardians" class="mb-4 font-semibold text-ink">Guardians</h2>
                    @forelse ($student->guardians as $guardian)
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-line py-3 text-sm first:border-0 first:pt-0">
                            <div>
                                <span class="font-medium text-ink">{{ $guardian->name }}</span>
                                <span class="text-muted">· {{ \App\Enums\GuardianRelation::tryFrom($guardian->pivot->relation)?->label() ?? $guardian->pivot->relation }}</span>
                                @if ($guardian->pivot->is_primary)<span class="ml-1 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand">Primary</span>@endif
                                @if ($guardian->occupation)<span class="block text-xs text-muted">{{ $guardian->occupation }}</span>@endif
                            </div>
                            <div class="text-right">
                                <a href="tel:{{ $guardian->phone }}" class="text-link hover:underline">{{ $guardian->phone }}</a>
                                @if ($guardian->email)<span class="block text-xs text-muted">{{ $guardian->email }}</span>@endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No guardian recorded.</p>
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
                <h2 id="h-enrollments" class="mb-4 font-semibold text-ink">Class history</h2>
                @if ($student->enrollments->isEmpty())
                    <p class="text-sm text-muted">Not placed in any class yet.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-muted"><tr><th class="py-2 font-medium">Year</th><th class="py-2 font-medium">Class</th><th class="py-2 font-medium">Roll</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($student->enrollments as $enrollment)
                                <tr>
                                    <td class="py-2">{{ $enrollment->academicYear->name }}@if ($current && $enrollment->academic_year_id === $current->id) <span class="text-xs text-muted">(current)</span>@endif</td>
                                    <td class="py-2">{{ $enrollment->section->label() }}</td>
                                    <td class="py-2">{{ $enrollment->roll_no ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <div class="space-y-5">
            <div class="panel grid place-items-center p-5">
                @if ($student->photoUrl())
                    <img src="{{ $student->photoUrl() }}" alt="Photo of {{ $student->fullName() }}" class="size-40 rounded-(--radius-card) object-cover">
                @else
                    <span class="grid size-40 place-items-center rounded-(--radius-card) bg-brand-50 text-4xl text-brand" aria-hidden="true">{{ mb_substr($student->first_name, 0, 1) }}</span>
                @endif
            </div>

            @if ($manage && isset($sectionOptions))
                <form method="POST" action="{{ route('admin.students.enroll', $student) }}" class="panel space-y-4 p-5" x-data="{ saving: false }" @submit="saving = true">
                    @csrf
                    @method('PUT')
                    <h2 class="font-semibold text-ink">Place in a class</h2>
                    @if ($years && $sectionOptions)
                        @php $currentEnrollment = $current ? $student->enrollments->firstWhere('academic_year_id', $current->id) : null; @endphp
                        <x-admin.select name="academic_year_id" label="Academic year" :options="$years" :value="$currentYearId" required />
                        <x-admin.select name="section_id" label="Class and section" :options="$sectionOptions" :value="$currentEnrollment?->section_id" placeholder="Choose" required />
                        <x-admin.field name="roll_no" type="number" label="Roll number" :value="$currentEnrollment?->roll_no" min="1" max="9999" />
                        <p class="form-help">Replaces any placement the student already has in that year.</p>
                        <button type="submit" class="btn btn-secondary w-full" :disabled="saving">Save placement</button>
                    @else
                        <p class="text-sm text-muted">Add an academic year and classes first.</p>
                    @endif
                </form>

                <div class="panel p-5 text-sm">
                    <x-admin.delete-button :action="route('admin.students.destroy', $student)" label="Remove student" what="{{ $student->fullName() }}" confirm="The record is archived (class history is kept for reports) and disappears from lists. To record that the student left, change the status instead." />
                </div>
            @endif
        </div>
    </div>
@endsection
