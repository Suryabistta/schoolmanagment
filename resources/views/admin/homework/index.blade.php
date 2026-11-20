@extends('layouts.admin')

@section('title', 'Daily Homework & Digital Diary')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Homework']]" />
@endsection

@section('content')
    <x-admin.page-header title="Daily Homework & Digital Diary" description="Assign and review daily class homework with Nepali BS due dates and attachments.">
        @can('manage-homework')
            <a href="{{ route('admin.homework.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                <span>Assign Homework</span>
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
                <label for="school_class_id" class="form-label">Class</label>
                <select name="school_class_id" id="school_class_id" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">All Classes</option>
                    @foreach ($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select w-full" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="assigned" @selected(request('status') === 'assigned')>Assigned</option>
                    <option value="reviewed" @selected(request('status') === 'reviewed')>Reviewed</option>
                    <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="search" class="form-label">Search title / instruction</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Search..." class="form-input w-full">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if (request()->hasAny(['school_class_id', 'status', 'search']))
                    <a href="{{ route('admin.homework.index') }}" class="btn btn-ghost text-xs">Clear</a>
                @endif
            </div>
        </form>
    </div>

    @if ($homeworkList->isEmpty())
        <x-admin.empty title="No homework assigned yet" description="Click 'Assign Homework' to publish daily assignments." icon="book-open" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-xs font-semibold uppercase tracking-wider text-muted">
                            <th class="px-4 py-3">Class & Section</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">Assignment Title</th>
                            <th class="px-4 py-3">Due Date (BS / AD)</th>
                            <th class="px-4 py-3">Teacher</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($homeworkList as $item)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-3 font-semibold text-ink whitespace-nowrap">
                                    {{ $item->schoolClass->name }} (Sec {{ $item->section->name }})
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
                                        <span class="inline-flex items-center text-xs text-muted ml-1" title="Has attachment">
                                            📎
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <div class="font-medium text-ink">{{ $item->due_on_bs ?? '—' }} BS</div>
                                    <div class="text-2xs text-muted">{{ $item->due_on->format('Y-m-d') }} AD</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $item->teacher->name }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($item->status === 'reviewed')
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">
                                            Reviewed
                                        </span>
                                    @elseif ($item->status === 'closed')
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                            Closed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 border border-amber-200">
                                            Assigned
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.homework.show', $item) }}" class="text-xs font-medium text-primary hover:underline">
                                            View
                                        </a>
                                        @can('manage-homework')
                                            <a href="{{ route('admin.homework.edit', $item) }}" class="text-xs font-medium text-slate-600 hover:underline">
                                                Edit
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
