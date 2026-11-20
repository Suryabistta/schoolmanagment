@extends('layouts.admin')

@section('title', 'Facilities')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Facilities']]" />@endsection

@section('content')
    <x-admin.page-header title="Facilities" description="Labs, library, sports and other resources shown on the Facilities page and homepage.">
        <a href="{{ route('admin.facilities.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a facility</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search facilities" />

    @if ($facilities->isEmpty())
        <x-admin.empty :title="$search ? 'No facilities match your search' : 'No facilities yet'" :action="route('admin.facilities.create')" action-label="Add a facility" icon="building-library" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">Order</th>
                    <th class="px-4 py-3 font-medium">Facility</th>
                    <th class="px-4 py-3 font-medium">Photos</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($facilities as $facility)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.facilities.move', $facility)" :first="$loop->first" :last="$loop->last" :label="$facility->title" /></td>
                    <td class="px-4 py-3"><a href="{{ route('admin.facilities.edit', $facility) }}" class="font-medium text-ink hover:text-brand">{{ $facility->title }}</a></td>
                    <td class="px-4 py-3 text-muted">{{ $facility->images_count + ($facility->image ? 1 : 0) }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$facility" /></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <x-admin.content-status-toggle :action="route('admin.facilities.status', $facility)" :published="$facility->isPublished()" />
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.facilities.edit', $facility) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.facilities.destroy', $facility)" what="“{{ $facility->title }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
