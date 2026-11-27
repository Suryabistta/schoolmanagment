@extends('layouts.admin')

@section('title', __('Academic programs'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Academic programs')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Academic programs')" :description="__('The grade levels and programs your school offers, shown on the Academics page and homepage.')">
        <a href="{{ route('admin.academic-programs.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a program') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search programs')" />

    @if ($programs->isEmpty())
        <x-admin.empty :title="$search ? __('No programs match your search') : __('No programs yet')" :action="route('admin.academic-programs.create')" :action-label="__('Add a program')" icon="academic-cap" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Program') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Grades') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($programs as $program)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.academic-programs.move', $program)" :first="$loop->first" :last="$loop->last" :label="$program->name" /></td>
                    <td class="px-4 py-3"><a href="{{ route('admin.academic-programs.edit', $program) }}" class="font-medium text-ink hover:text-brand">{{ $program->name }}</a></td>
                    <td class="px-4 py-3 text-muted">{{ $program->grade_range ?: '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$program" /></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <x-admin.content-status-toggle :action="route('admin.academic-programs.status', $program)" :published="$program->isPublished()" />
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.academic-programs.edit', $program) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.academic-programs.destroy', $program)" what="“{{ $program->name }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
