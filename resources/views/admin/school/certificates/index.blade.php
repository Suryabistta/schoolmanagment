@extends('layouts.admin')

@section('title', __('Certificates: :name', ['name' => $student->fullName()]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Students'), 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => __('Certificates')]
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Certificates: :name', ['name' => $student->fullName()]) }}</h1>
            <p class="text-sm text-muted">{{ __('Issue Character Certificates, Transfer Certificates, or Bonafide / Recommendation letters.') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.students.certificates.create', $student) }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                <span>{{ __('Issue New Certificate') }}</span>
            </a>
            <a href="{{ route('admin.students.show', $student) }}" class="btn btn-secondary">{{ __('Back to student') }}</a>
        </div>
    </div>

    @if ($certificates->isEmpty())
        <x-admin.empty :title="__('No certificates issued yet')" icon="document-text">
            {{ __('No official certificates have been generated for this student yet. Click "Issue New Certificate" to create one.') }}
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden table-stack relative">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Certificate No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Certificate Type') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Issued Date (BS / AD)') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Academic Year / Class') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Conduct') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($certificates as $cert)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-bold text-ink">
                                    <a href="{{ route('admin.certificates.show', $cert) }}" class="text-link hover:underline" target="_blank">{{ $cert->certificate_no }}</a>
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">{{ __($cert->typeLabel()) }}</td>
                                <td class="px-4 py-3 text-muted text-xs">
                                    <span class="block text-ink font-medium">{{ __(':date BS', ['date' => $cert->bs_date]) }}</span>
                                    <span class="block text-[11px] text-muted">{{ __(':date AD', ['date' => $cert->issued_on->format('Y-m-d')]) }}</span>
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    {{ $cert->class_name ?? '—' }}
                                    @if ($cert->academicYear) · {{ $cert->academicYear->name }} @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="badge bg-emerald-50 text-emerald-800">{{ __($cert->conduct) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.certificates.show', $cert) }}" class="btn btn-secondary btn-sm" target="_blank">
                                        <x-heroicon-o-printer class="size-3.5 inline mr-1" /> {{ __('View & Print') }}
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
