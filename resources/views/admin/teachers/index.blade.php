@extends('layouts.admin')

@section('title', __('Our team'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Our team')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Our team')" :description="__('Staff profiles on the Our Team page. Order is set within each group.')">
        <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a profile') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name or role')">
        <label for="filter-group" class="sr-only">{{ __('Group') }}</label>
        <select id="filter-group" name="group" class="form-input w-auto">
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
                        <h2 class="mb-3 text-sm font-semibold text-muted">{{ $case->label() }}</h2>
                        <x-admin.table>
                            <x-slot:head>
                                <tr>
                                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                                    <th class="px-4 py-3 font-medium">{{ __('Role') }}</th>
                                    <th class="px-4 py-3 font-medium">{{ __('On website') }}</th>
                                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </x-slot:head>
                            @foreach ($members as $person)
                                <tr class="hover:bg-surface">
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
                                        <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $person->is_active, 'bg-slate-100 text-slate-700' => ! $person->is_active])>{{ $person->is_active ? __('Shown') : __('Hidden') }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <x-admin.content-status-toggle :action="route('admin.teachers.active', $person)" :published="$person->is_active" field="is_active" on="1" off="0" :publish-label="__('Show')" :unpublish-label="__('Hide')" />
                                        <span class="mx-1.5 text-slate-300">|</span>
                                        <a href="{{ route('admin.teachers.edit', $person) }}" class="link-action">{{ __('Edit') }}</a>
                                        <span class="mx-1.5 text-slate-300">|</span>
                                        <x-admin.delete-button :action="route('admin.teachers.destroy', $person)" :what="__(':name\'s profile', ['name' => $person->name])" />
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
