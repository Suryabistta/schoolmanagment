@extends('layouts.admin')

@section('title', __('Daily Homework & Digital Diary'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Homework')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Daily Homework & Digital Diary')" :description="__('Assign and review daily class homework with Nepali BS due dates and attachments.')">
        @can('manage-homework')
            <a href="{{ route('admin.homework.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                <span>{{ __('Assign Homework') }}</span>
            </a>
        @endcan
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="card mb-6 p-4">
        <form method="GET" action="{{ route('admin.homework.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-48">
                <label for="school_class_id" class="form-label">{{ __('Class') }}</label>
                <select name="school_class_id" id="school_class_id" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">{{ __('All Classes') }}</option>
                    @foreach ($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label for="status" class="form-label">{{ __('Status') }}</label>
                <select name="status" id="status" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="assigned" @selected(request('status') === 'assigned')>{{ __('Assigned') }}</option>
                    <option value="reviewed" @selected(request('status') === 'reviewed')>{{ __('Reviewed') }}</option>
                    <option value="closed" @selected(request('status') === 'closed')>{{ __('Closed') }}</option>
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="search" class="form-label">{{ __('Search title / instruction') }}</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" class="form-input w-full">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
                @if (request()->hasAny(['school_class_id', 'status', 'search']))
                    <a href="{{ route('admin.homework.index') }}" class="btn btn-ghost btn-sm">{{ __('Clear') }}</a>
                @endif
            </div>
        </form>
    </div>

    @if ($homeworkList->isEmpty())
        <x-admin.empty :title="__('No homework assigned yet')" :description="__('Click \'Assign Homework\' to publish daily assignments.')" icon="book-open" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-xs font-semibold uppercase tracking-wider text-muted">
                            <th class="px-4 py-3">{{ __('Class & Section') }}</th>
                            <th class="px-4 py-3">{{ __('Subject') }}</th>
                            <th class="px-4 py-3">{{ __('Assignment Title') }}</th>
                            <th class="px-4 py-3">{{ __('Due Date (BS / AD)') }}</th>
                            <th class="px-4 py-3">{{ __('Teacher') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($homeworkList as $item)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 font-semibold text-ink whitespace-nowrap">
                                    {{ __(':class (Sec :section)', ['class' => $item->schoolClass->name, 'section' => $item->section->name]) }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-800">
                                        {{ $item->subject->name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.homework.show', $item) }}" class="font-medium text-primary hover:underline">
                                        {{ $item->title }}
                                    </a>
                                    @if ($item->attachment)
                                        <span class="inline-flex items-center text-xs text-muted ml-1" title="{{ __('Has attachment') }}">
                                            📎
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <div class="font-medium text-ink">{{ \App\Support\NepaliDate::format($item->due_on, 'bs') }}</div>
                                    <div class="text-2xs text-muted">{{ \App\Support\NepaliDate::format($item->due_on, 'ad') }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $item->teacher->name }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($item->status === 'reviewed')
                                        <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ __('Reviewed') }}
                                        </span>
                                    @elseif ($item->status === 'closed')
                                        <span class="badge bg-slate-100 text-slate-700">
                                            {{ __('Closed') }}
                                        </span>
                                    @else
                                        <span class="badge bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ __('Assigned') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.homework.show', $item) }}" class="text-xs font-medium text-primary hover:underline">
                                            {{ __('View') }}
                                        </a>
                                        @can('manage-homework')
                                            <a href="{{ route('admin.homework.edit', $item) }}" class="text-xs font-medium text-slate-600 hover:underline">
                                                {{ __('Edit') }}
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($homeworkList->hasPages())
                <div class="border-t border-border px-4 py-3">
                    {{ $homeworkList->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
