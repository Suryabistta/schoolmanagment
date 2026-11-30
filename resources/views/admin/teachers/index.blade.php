@extends('layouts.admin')

@section('title', __('Our team'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Our team')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Our team')" :description="__('Staff profiles on the Our Team page. Order is set within each group.')">
        <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a profile') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name or role')">
        <label for="filter-group" class="sr-only">{{ __('Group') }}</label>
        <select id="filter-group" name="group" class="form-select">
            <option value="">{{ __('All groups') }}</option>
            @foreach (\App\Enums\TeamGroup::cases() as $case)
                <option value="{{ $case->value }}" @selected($group === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($people->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'group']) ? __('No profiles match these filters') : __('No staff profiles yet')" :action="route('admin.teachers.create')" :action-label="__('Add a profile')" icon="user-group" />
    @else
        <div class="space-y-8">
            @foreach (\App\Enums\TeamGroup::cases() as $case)
                @php $members = $people->get($case->value); @endphp
                @if ($members)
                    <section>
                        <h2 class="card-title mb-3">{{ $case->label() }}</h2>
                        <x-admin.table>
                            <x-slot:head>
                                <tr>
                                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                                    <th class="w-1/3 px-4 py-3 font-medium">{{ __('Role') }}</th>
                                    <th class="w-36 px-4 py-3 font-medium">{{ __('On website') }}</th>
                                    <th class="w-44 px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </x-slot:head>
                            @foreach ($members as $person)
                                <tr>
                                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.teachers.move', $person)" :first="$loop->first" :last="$loop->last" :label="$person->name" /></td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.teachers.edit', $person) }}" class="flex items-center gap-3 font-medium text-ink hover:text-brand">
                                            @if ($person->photoUrl())
                                                <img src="{{ $person->photoUrl() }}" alt="" class="size-9 rounded-full object-cover">
                                            @else
                                                <span class="grid size-9 place-items-center rounded-full bg-brand-50 text-sm text-brand" aria-hidden="true">{{ mb_substr($person->name, 0, 1) }}</span>
                                            @endif
                                            {{ $person->name }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-muted">{{ $person->designation }}</td>
                                    <td class="px-4 py-3">
                                        <span @class(['badge', 'badge-success' => $person->is_active, 'badge-neutral' => ! $person->is_active])>{{ $person->is_active ? __('Shown') : __('Hidden') }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-3 whitespace-nowrap">
                                            <x-admin.content-status-toggle :action="route('admin.teachers.active', $person)" :published="$person->is_active" field="is_active" on="1" off="0" :publish-label="__('Show')" :unpublish-label="__('Hide')" />
                                            <a href="{{ route('admin.teachers.edit', $person) }}" class="link-action">{{ __('Edit') }}</a>
                                            <x-admin.delete-button :action="route('admin.teachers.destroy', $person)" :what="__(':name\'s profile', ['name' => $person->name])" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </x-admin.table>
                    </section>
                @endif
            @endforeach
        </div>
    @endif
@endsection
