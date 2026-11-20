@extends('layouts.admin')

@section('title', 'Our team')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Our team']]" />@endsection

@section('content')
    <x-admin.page-header title="Our team" description="Staff profiles on the Our Team page. Order is set within each group.">
        <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a profile</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search name or role">
        <label for="filter-group" class="sr-only">Group</label>
        <select id="filter-group" name="group" class="form-input w-auto">
            <option value="">All groups</option>
            @foreach (\App\Enums\TeamGroup::cases() as $case)
                <option value="{{ $case->value }}" @selected($group === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($people->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'group']) ? 'No profiles match these filters' : 'No staff profiles yet'" :action="route('admin.teachers.create')" action-label="Add a profile" icon="user-group" />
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
                                    <th class="w-24 px-4 py-3 font-medium">Order</th>
                                    <th class="px-4 py-3 font-medium">Name</th>
                                    <th class="px-4 py-3 font-medium">Role</th>
                                    <th class="px-4 py-3 font-medium">On website</th>
                                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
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
                                        <span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-800' => $person->is_active, 'bg-slate-100 text-slate-700' => ! $person->is_active])>{{ $person->is_active ? 'Shown' : 'Hidden' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <x-admin.content-status-toggle :action="route('admin.teachers.active', $person)" :published="$person->is_active" field="is_active" on="1" off="0" publish-label="Show" unpublish-label="Hide" />
                                        <span class="mx-1.5 text-slate-300">|</span>
                                        <a href="{{ route('admin.teachers.edit', $person) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                                        <span class="mx-1.5 text-slate-300">|</span>
                                        <x-admin.delete-button :action="route('admin.teachers.destroy', $person)" what="{{ $person->name }}'s profile" />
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
