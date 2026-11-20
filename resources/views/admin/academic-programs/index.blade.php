@extends('layouts.admin')

@section('title', 'Academic programs')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Academic programs']]" />@endsection

@section('content')
    <x-admin.page-header title="Academic programs" description="The grade levels and programs your school offers, shown on the Academics page and homepage.">
        <a href="{{ route('admin.academic-programs.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a program</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search programs" />

    @if ($programs->isEmpty())
        <x-admin.empty :title="$search ? 'No programs match your search' : 'No programs yet'" :action="route('admin.academic-programs.create')" action-label="Add a program" icon="academic-cap" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">Order</th>
                    <th class="px-4 py-3 font-medium">Program</th>
                    <th class="px-4 py-3 font-medium">Grades</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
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
                        <a href="{{ route('admin.academic-programs.edit', $program) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.academic-programs.destroy', $program)" what="“{{ $program->name }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
