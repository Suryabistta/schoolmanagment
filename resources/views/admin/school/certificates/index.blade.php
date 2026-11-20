@extends('layouts.admin')

@section('title', 'Certificates: ' . $student->fullName())
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Students', 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => 'Certificates']
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Certificates: {{ $student->fullName() }}</h1>
            <p class="text-sm text-muted">Issue Character Certificates, Transfer Certificates, or Bonafide / Recommendation letters.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.students.certificates.create', $student) }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                <span>Issue New Certificate</span>
            </a>
            <a href="{{ route('admin.students.show', $student) }}" class="btn btn-secondary">Back to student</a>
        </div>
    </div>

    @if ($certificates->isEmpty())
        <x-admin.empty title="No certificates issued yet" icon="document-text">
            No official certificates have been generated for this student yet. Click "Issue New Certificate" to create one.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Certificate No</th>
                            <th scope="col" class="px-4 py-3">Certificate Type</th>
                            <th scope="col" class="px-4 py-3">Issued Date (BS / AD)</th>
                            <th scope="col" class="px-4 py-3">Academic Year / Class</th>
                            <th scope="col" class="px-4 py-3">Conduct</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($certificates as $cert)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-bold text-ink">
                                    <a href="{{ route('admin.certificates.show', $cert) }}" class="text-link hover:underline" target="_blank">{{ $cert->certificate_no }}</a>
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $cert->typeLabel() }}</td>
                                <td class="px-4 py-3 text-muted text-xs">
                                    <span class="block text-ink font-medium">{{ $cert->bs_date }} BS</span>
                                    <span class="block text-[11px] text-muted">{{ $cert->issued_on->format('Y-m-d') }} AD</span>
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    {{ $cert->class_name ?? '—' }}
                                    @if ($cert->academicYear) · {{ $cert->academicYear->name }} @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">{{ $cert->conduct }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.certificates.show', $cert) }}" class="btn btn-secondary text-xs" target="_blank">
                                        <x-heroicon-o-printer class="size-3.5 inline mr-1" /> View & Print
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
