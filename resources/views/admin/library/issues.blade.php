@extends('layouts.admin')

@section('title', __('Library Circulation & Issues'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Circulation & Issues')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Circulation & Issues')" :description="__('Issue books to students or faculty, mark returns, and manage overdue fines.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.library.index') }}" class="btn btn-secondary">
                <x-heroicon-o-academic-cap class="size-4 mr-1.5" />
                <span>{{ __('Book Catalog') }}</span>
            </a>
            <a href="{{ route('admin.library.issues.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Issue a Book') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="card p-6">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('admin.library.issues') }}" class="text-xs font-medium px-3 py-1.5 rounded-full {{ !request('status') ? 'bg-primary text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ __('All') }}</a>
            <a href="{{ route('admin.library.issues', ['status' => 'issued']) }}" class="text-xs font-medium px-3 py-1.5 rounded-full {{ request('status') === 'issued' ? 'bg-primary text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ __('Currently Issued') }}</a>
            <a href="{{ route('admin.library.issues', ['status' => 'overdue']) }}" class="text-xs font-medium px-3 py-1.5 rounded-full {{ request('status') === 'overdue' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">{{ __('Overdue') }}</a>
            <a href="{{ route('admin.library.issues', ['status' => 'returned']) }}" class="text-xs font-medium px-3 py-1.5 rounded-full {{ request('status') === 'returned' ? 'bg-primary text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ __('Returned') }}</a>
        </div>

        @if ($issues->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-book-open class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No circulation records found.') }}</p>
                <a href="{{ route('admin.library.issues.create') }}" class="btn btn-primary mt-4">{{ __('Issue a Book Now') }}</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="py-3 px-4">{{ __('Book Title') }}</th>
                            <th class="py-3 px-4">{{ __('Borrower') }}</th>
                            <th class="py-3 px-4">{{ __('Issued On') }}</th>
                            <th class="py-3 px-4">{{ __('Return by') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4">{{ __('Fine (NPR)') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($issues as $issue)
                            @php
                                $isOverdue = $issue->status === 'issued' && $issue->due_at->lt(today());
                            @endphp
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $issue->book?->title ?? '—' }}</div>
                                    <div class="text-xs font-mono text-muted">{{ $issue->book?->accession_no }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($issue->student)
                                        <div class="font-medium text-slate-800">{{ $issue->student->fullName() }}</div>
                                        <div class="text-xs text-muted">{{ __('Student (:number)', ['number' => $issue->student->admission_no]) }}</div>
                                    @elseif ($issue->staff)
                                        <div class="font-medium text-slate-800">{{ $issue->staff->name }}</div>
                                        <div class="text-xs text-muted">{{ __('Staff (:designation)', ['designation' => $issue->staff->designation]) }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ \App\Support\NepaliDate::format($issue->issued_at) }}
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    <span class="{{ $isOverdue ? 'text-rose-700 font-bold' : '' }}">
                                        {{ \App\Support\NepaliDate::format($issue->due_at) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($issue->status === 'returned')
                                        <span class="badge bg-emerald-50 text-emerald-700">{{ __('Returned') }}</span>
                                    @elseif ($isOverdue)
                                        <span class="badge bg-rose-50 text-rose-700 font-semibold animate-pulse">{{ __('Overdue') }}</span>
                                    @else
                                        <span class="badge bg-sky-50 text-sky-700">{{ __('Issued') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $issue->fine_amount > 0 ? \App\Services\Fees\Money::rupees($issue->fine_amount) : '—' }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if ($issue->status === 'issued')
                                        <form method="POST" action="{{ route('admin.library.issues.return', $issue) }}" onsubmit="return confirm(@js(__('Mark this book as returned today?')))">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                {{ __('Mark Returned') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">{{ __('Completed') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $issues->links() }}
            </div>
        @endif
    </div>
@endsection
