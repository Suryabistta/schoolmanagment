@extends('layouts.admin')

@section('title', __('Facilities'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Facilities')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Facilities')" :description="__('Labs, library, sports and other resources shown on the Facilities page and homepage.')">
        <a href="{{ route('admin.facilities.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a facility') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search facilities')" />

    @if ($facilities->isEmpty())
        <x-admin.empty :title="$search ? __('No facilities match your search') : __('No facilities yet')" :action="route('admin.facilities.create')" :action-label="__('Add a facility')" icon="building-library" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Facility') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Photos') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($facilities as $facility)
                <tr>
                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.facilities.move', $facility)" :first="$loop->first" :last="$loop->last" :label="$facility->title" /></td>
                    <td class="px-4 py-3"><a href="{{ route('admin.facilities.edit', $facility) }}" class="font-medium text-ink hover:text-brand">{{ $facility->title }}</a></td>
                    <td class="px-4 py-3 text-right text-muted tabular-nums">{{ $facility->images_count + ($facility->image ? 1 : 0) }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$facility" /></td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3 whitespace-nowrap">
                            <x-admin.content-status-toggle :action="route('admin.facilities.status', $facility)" :published="$facility->isPublished()" />
                            <a href="{{ route('admin.facilities.edit', $facility) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.facilities.destroy', $facility)" what="“{{ $facility->title }}”" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
