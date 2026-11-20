@extends('layouts.admin')

@section('title', $homework->title . ' - Homework')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Homework', 'url' => route('admin.homework.index')],
        ['label' => $homework->title]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$homework->title" :description="$homework->schoolClass->name . ' (Section ' . $homework->section->name . ') · ' . $homework->subject->name">
        <div class="flex items-center gap-2">
            @can('manage-homework')
                <form method="POST" action="{{ route('admin.homework.toggle-status', $homework) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">
                        @if ($homework->status === 'reviewed')
                            <span>Mark as Assigned</span>
                        @else
                            <x-heroicon-o-check-circle class="size-4 text-emerald-600" aria-hidden="true" />
                            <span>Mark as Reviewed</span>
                        @endif
                    </button>
                </form>
                <a href="{{ route('admin.homework.edit', $homework) }}" class="btn btn-secondary">
                    <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                    <span>Edit</span>
                </a>
                <form method="POST" action="{{ route('admin.homework.destroy', $homework) }}" onsubmit="return confirm('Are you sure you want to delete this homework assignment?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost text-rose-600 hover:bg-rose-50">
                        <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                    </button>
                </form>
            @endcan
            <a href="{{ route('admin.homework.index') }}" class="btn btn-secondary">Back to list</a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-muted mb-3">Task Instructions</h2>
                <div class="prose max-w-none text-ink text-sm leading-relaxed whitespace-pre-wrap">
{{ $homework->description }}
                </div>

                @if ($homework->attachment)
                    <div class="mt-6 pt-6 border-t border-border">
                        <h3 class="text-xs font-semibold text-muted uppercase tracking-wider mb-2">Attachment</h3>
                        <div class="flex items-center gap-3 rounded-lg border border-border bg-slate-50 p-3">
                            <span class="text-2xl">📎</span>
                            <div class="flex-1 truncate">
                                <div class="text-xs font-medium text-ink truncate">{{ basename($homework->attachment) }}</div>
                                <div class="text-2xs text-muted">Uploaded worksheet / file</div>
                            </div>
                            <a href="{{ $homework->attachmentUrl() }}" target="_blank" download class="btn btn-secondary text-xs">
                                Download
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Assignment Overview</h3>

                <div>
                    <div class="text-2xs text-muted">Status</div>
                    <div class="mt-1">
                        @if ($homework->status === 'reviewed')
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200">
                                Reviewed & Completed
                            </span>
                        @elseif ($homework->status === 'closed')
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                Closed
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 border border-amber-200">
                                Active (Pending Submission)
                            </span>
                        @endif
                    </div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">Assigned Teacher</div>
                    <div class="text-sm font-semibold text-ink mt-0.5">{{ $homework->teacher->name }}</div>
                    <div class="text-2xs text-muted">{{ $homework->teacher->designation ?? 'Teacher' }}</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">Assigned On</div>
                    <div class="text-sm font-medium text-ink mt-0.5">{{ $homework->assigned_on->format('Y-m-d') }} AD</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">Submission Due Date</div>
                    <div class="text-sm font-bold text-ink mt-0.5">{{ $homework->due_on_bs ?? '—' }} BS</div>
                    <div class="text-2xs text-muted">({{ $homework->due_on->format('d M, Y') }} AD)</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">Academic Year</div>
                    <div class="text-sm font-medium text-ink mt-0.5">{{ $homework->academicYear->name }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
