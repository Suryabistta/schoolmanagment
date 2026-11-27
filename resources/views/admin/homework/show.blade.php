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
        @can('manage-homework')
            <x-slot:more>
                <form method="POST" action="{{ route('admin.homework.destroy', $homework) }}" data-confirm="{{ __('Are you sure you want to delete this homework assignment?') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="menu-item text-red-700"><x-heroicon-o-trash class="size-4" aria-hidden="true" /> {{ __('Delete') }}</button>
                </form>
            </x-slot:more>
            <form method="POST" action="{{ route('admin.homework.toggle-status', $homework) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    @if ($homework->status === 'reviewed')
                        <x-heroicon-o-arrow-uturn-left class="size-4" aria-hidden="true" /> {{ __('Mark as Assigned') }}
                    @else
                        <x-heroicon-o-check-circle class="size-4" aria-hidden="true" /> {{ __('Mark as Reviewed') }}
                    @endif
                </button>
            </form>
            <a href="{{ route('admin.homework.edit', $homework) }}" class="btn btn-primary"><x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> {{ __('Edit') }}</a>
        @endcan
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="card p-5" aria-labelledby="h-instructions">
            <h2 id="h-instructions" class="card-title">{{ __('Instructions') }}</h2>
            <div class="mt-3 text-sm leading-relaxed whitespace-pre-line text-ink">{{ $homework->description }}</div>

            @if ($homework->attachment)
                <div class="mt-5 flex items-center gap-3 rounded-(--radius-control) bg-surface p-4">
                    <span class="icon-chip"><x-heroicon-o-paper-clip class="size-5" aria-hidden="true" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">{{ basename($homework->attachment) }}</p>
                        <p class="text-xs text-muted">{{ __('Uploaded worksheet / file') }}</p>
                    </div>
                    <a href="{{ $homework->attachmentUrl() }}" target="_blank" download class="btn btn-secondary btn-sm">{{ __('Download') }}</a>
                </div>
            @endif
        </section>

        <section class="card p-5" aria-labelledby="h-overview">
            <h2 id="h-overview" class="card-title">{{ __('Details') }}</h2>
            <dl class="mt-1 divide-y divide-line-soft text-sm [&>div]:py-3 [&>div:last-child]:pb-0 [&_dt]:text-xs [&_dt]:text-muted [&_dd]:mt-0.5">
                <div>
                    <dt>{{ __('Status') }}</dt>
                    <dd class="mt-1">
                        @if ($homework->status === 'reviewed')
                            <span class="badge badge-success">{{ __('Reviewed & Completed') }}</span>
                        @elseif ($homework->status === 'closed')
                            <span class="badge badge-neutral">{{ __('Closed') }}</span>
                        @else
                            <span class="badge badge-warning">{{ __('Active (Pending Submission)') }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>{{ __('Teacher') }}</dt>
                    <dd class="font-medium text-ink">{{ $homework->teacher->name }}</dd>
                    <dd class="text-xs text-muted">{{ $homework->teacher->designation ?? __('Teacher') }}</dd>
                </div>
                <div>
                    <dt>{{ __('Assigned date') }}</dt>
                    <dd class="text-ink">{{ \App\Support\NepaliDate::format($homework->assigned_on) }}</dd>
                </div>
                <div>
                    <dt>{{ __('Submission due date') }}</dt>
                    <dd class="font-medium text-ink">{{ \App\Support\NepaliDate::format($homework->due_on, 'bs') }}</dd>
                    <dd class="text-xs text-muted">{{ \App\Support\NepaliDate::format($homework->due_on, 'ad') }}</dd>
                </div>
                <div>
                    <dt>{{ __('Academic year') }}</dt>
                    <dd class="text-ink">{{ $homework->academicYear->name }}</dd>
                </div>
            </dl>
        </section>
    </div>
@endsection
