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
    <x-admin.page-header :title="__('Certificates: :name', ['name' => $student->fullName()])" :description="__('Issue Character Certificates, Transfer Certificates, or Bonafide / Recommendation letters.')">
        <a href="{{ route('admin.students.certificates.create', $student) }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Issue a certificate') }}</a>
    </x-admin.page-header>

    @if ($certificates->isEmpty())
        <x-admin.empty :title="__('No certificates issued yet')" icon="document-text" :action="route('admin.students.certificates.create', $student)" :action-label="__('Issue a certificate')" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Number') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Type') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Issue date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Conduct') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($certificates as $cert)
                <tr>
                    <td class="px-4 py-3"><a href="{{ route('admin.certificates.show', $cert) }}" class="font-mono text-sm font-medium text-ink hover:text-brand" target="_blank">{{ $cert->certificate_no }}</a></td>
                    <td class="px-4 py-3 text-ink">{{ __($cert->typeLabel()) }}</td>
                    <td class="px-4 py-3">
                        <span class="block text-ink">{{ __(':date BS', ['date' => $cert->bs_date]) }}</span>
                        <span class="block text-xs text-muted">{{ __(':date AD', ['date' => $cert->issued_on->format('Y-m-d')]) }}</span>
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $cert->class_name ?? '—' }}@if ($cert->academicYear) · {{ $cert->academicYear->name }}@endif</td>
                    <td class="px-4 py-3"><span class="badge badge-success">{{ __($cert->conduct) }}</span></td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.certificates.show', $cert) }}" class="link-action" target="_blank">{{ __('View') }}</a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
