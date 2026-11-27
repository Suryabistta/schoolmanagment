@extends('layouts.admin')

@section('title', __(':title - Homework', ['title' => $homework->title]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Homework'), 'url' => route('admin.homework.index')],
        ['label' => $homework->title]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$homework->title" :description="__(':class (Section :section)', ['class' => $homework->schoolClass->name, 'section' => $homework->section->name]).' · '.$homework->subject->name">
        <div class="flex items-center gap-2">
            @can('manage-homework')
                <form method="POST" action="{{ route('admin.homework.toggle-status', $homework) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">
                        @if ($homework->status === 'reviewed')
                            <span>{{ __('Mark as Assigned') }}</span>
                        @else
                            <x-heroicon-o-check-circle class="size-4 text-emerald-600" aria-hidden="true" />
                            <span>{{ __('Mark as Reviewed') }}</span>
                        @endif
                    </button>
                </form>
                <a href="{{ route('admin.homework.edit', $homework) }}" class="btn btn-secondary">
                    <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                    <span>{{ __('Edit') }}</span>
                </a>
                <form method="POST" action="{{ route('admin.homework.destroy', $homework) }}" onsubmit="return confirm(@js(__('Are you sure you want to delete this homework assignment?')))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost text-rose-600 hover:bg-rose-50" aria-label="{{ __('Delete') }}">
                        <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                    </button>
                </form>
            @endcan
            <a href="{{ route('admin.homework.index') }}" class="btn btn-secondary">{{ __('Back to list') }}</a>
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
                <h2 class="text-sm font-semibold uppercase tracking-wider text-muted mb-3">{{ __('Task Instructions') }}</h2>
                <div class="prose max-w-none text-ink text-sm leading-relaxed whitespace-pre-wrap">
{{ $homework->description }}
                </div>

                @if ($homework->attachment)
                    <div class="mt-6 pt-6 border-t border-border">
                        <h3 class="text-xs font-semibold text-muted uppercase tracking-wider mb-2">{{ __('Attachment') }}</h3>
                        <div class="flex items-center gap-3 rounded-lg border border-border bg-slate-50 p-3">
                            <span class="text-2xl">📎</span>
                            <div class="flex-1 truncate">
                                <div class="text-xs font-medium text-ink truncate">{{ basename($homework->attachment) }}</div>
                                <div class="text-2xs text-muted">{{ __('Uploaded worksheet / file') }}</div>
                            </div>
                            <a href="{{ $homework->attachmentUrl() }}" target="_blank" download class="btn btn-secondary btn-sm">
                                {{ __('Download') }}
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Assignment Overview') }}</h3>

                <div>
                    <div class="text-2xs text-muted">{{ __('Status') }}</div>
                    <div class="mt-1">
                        @if ($homework->status === 'reviewed')
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200">
                                {{ __('Reviewed & Completed') }}
                            </span>
                        @elseif ($homework->status === 'closed')
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                {{ __('Closed') }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 border border-amber-200">
                                {{ __('Active (Pending Submission)') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">{{ __('Assigned Teacher') }}</div>
                    <div class="text-sm font-semibold text-ink mt-0.5">{{ $homework->teacher->name }}</div>
                    <div class="text-2xs text-muted">{{ $homework->teacher->designation ?? __('Teacher') }}</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">{{ __('Assigned On') }}</div>
                    <div class="text-sm font-medium text-ink mt-0.5">{{ \App\Support\NepaliDate::format($homework->assigned_on) }}</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">{{ __('Submission Due Date') }}</div>
                    <div class="text-sm font-bold text-ink mt-0.5">{{ \App\Support\NepaliDate::format($homework->due_on, 'bs') }}</div>
                    <div class="text-2xs text-muted">({{ \App\Support\NepaliDate::format($homework->due_on, 'ad') }})</div>
                </div>

                <div class="border-t border-border pt-3">
                    <div class="text-2xs text-muted">{{ __('Academic Year') }}</div>
                    <div class="text-sm font-medium text-ink mt-0.5">{{ $homework->academicYear->name }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
