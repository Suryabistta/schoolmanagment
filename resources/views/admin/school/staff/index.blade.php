@extends('layouts.admin')

@section('title', __('Staff'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Staff')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Staff')" :description="__('Internal staff records. Give a staff member a login from their record so they can sign in and see the sections they teach.')">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.staff.id-cards') }}" class="btn btn-secondary">
                <x-heroicon-o-identification class="size-4" aria-hidden="true" /> {{ __('Staff ID Cards') }}
            </a>
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add staff') }}</a>
        </div>
        <a href="{{ route('admin.staff.import') }}" class="btn btn-secondary"><x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" /> {{ __('Import') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name, phone, designation, department')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('Any status') }}</option>
            @foreach (\App\Enums\StaffStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($staff->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'status']) ? __('No staff match these filters') : __('No staff records yet')" :action="route('admin.staff.create')" :action-label="__('Add staff')" icon="briefcase" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Designation') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class teacher of') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Account') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($staff as $member)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.staff.edit', $member) }}" class="block font-medium text-ink hover:text-brand">{{ $member->name }}</a>
                        @if ($member->phone)<span class="block text-xs text-muted">{{ $member->phone }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $member->designation }}@if ($member->department)<span class="block text-xs">{{ $member->department }}</span>@endif</td>
                    <td class="px-4 py-3 text-muted">{{ $member->classSections->map(fn ($s) => $s->label())->join(', ') ?: '—' }}</td>
                    <td class="px-4 py-3 text-muted">{{ $member->user ? $member->user->name.' ('.$member->user->role->label().')' : '—' }}</td>
                    <td class="px-4 py-3"><span class="badge {{ $member->status->badgeClasses() }}">{{ $member->status->label() }}</span></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.staff.edit', $member) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.staff.destroy', $member)" :what="__(':name\'s record', ['name' => $member->name])" :confirm="__('Sections where they are class teacher will have no class teacher. Prefer setting the status to Left to keep history.')" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $staff->links() }}</div>
    @endif
@endsection
