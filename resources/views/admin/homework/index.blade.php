@extends('layouts.admin')

@section('title', __('Homework'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Homework')]]" />
@endsection

@section('content')
    @php $filtered = request()->hasAny(['school_class_id', 'status', 'search']); @endphp

    <x-admin.page-header :title="__('Homework')">
        @can('manage-homework')
            <a href="{{ route('admin.homework.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Assign homework') }}</a>
        @endcan
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.homework.index') }}" class="toolbar" role="search">
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="search" class="sr-only">{{ __('Search title / instruction') }}</label>
            <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="{{ __('Search title / instruction') }}" maxlength="100" class="form-input">
        </div>
        <label for="school_class_id" class="sr-only">{{ __('Class') }}</label>
        <select name="school_class_id" id="school_class_id" class="form-select" data-auto-submit>
            <option value="">{{ __('All classes') }}</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <label for="status" class="sr-only">{{ __('Status') }}</label>
        <select name="status" id="status" class="form-select" data-auto-submit>
            <option value="">{{ __('Any status') }}</option>
            <option value="assigned" @selected(request('status') === 'assigned')>{{ __('Assigned') }}</option>
            <option value="reviewed" @selected(request('status') === 'reviewed')>{{ __('Reviewed') }}</option>
            <option value="closed" @selected(request('status') === 'closed')>{{ __('Closed') }}</option>
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if ($filtered)
            <a href="{{ route('admin.homework.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($homeworkList->isEmpty())
        @if ($filtered)
            <x-admin.empty :title="__('No homework matches these filters')" icon="book-open" />
        @else
            <x-admin.empty :title="__('No homework assigned yet')" icon="book-open" :action="auth()->user()->can('manage-homework') ? route('admin.homework.create') : null" :action-label="__('Assign homework')" />
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Class and section') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Subject') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Due by') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Teacher') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($homeworkList as $item)
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.homework.show', $item) }}" class="font-medium text-ink hover:text-brand">{{ $item->title }}</a>
                        @if ($item->attachment)
                            <x-heroicon-o-paper-clip class="ml-1 inline size-4 align-text-bottom text-muted" aria-hidden="true" /><span class="sr-only">{{ __('Has attachment') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-ink">{{ __(':class (Sec :section)', ['class' => $item->schoolClass->name, 'section' => $item->section->name]) }}</td>
                    <td class="px-4 py-3 text-ink">{{ $item->subject->name }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="block text-ink">{{ \App\Support\NepaliDate::format($item->due_on, 'bs') }}</span>
                        <span class="block text-xs text-muted">{{ \App\Support\NepaliDate::format($item->due_on, 'ad') }}</span>
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $item->teacher->name }}</td>
                    <td class="px-4 py-3">
                        @if ($item->status === 'reviewed')
                            <span class="badge badge-success">{{ __('Reviewed') }}</span>
                        @elseif ($item->status === 'closed')
                            <span class="badge badge-neutral">{{ __('Closed') }}</span>
                        @else
                            <span class="badge badge-warning">{{ __('Assigned') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.homework.show', $item) }}" class="link-action">{{ __('View') }}</a>
                            @can('manage-homework')
                                <a href="{{ route('admin.homework.edit', $item) }}" class="link-action">{{ __('Edit') }}</a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $homeworkList->links() }}</div>
    @endif
@endsection
