@extends('layouts.admin')

@section('title', __('Circulation'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Circulation')]
    ]" />
@endsection

@section('content')
    {{-- Dates in table cells: the AD date on one line, the BS date in brackets under it (when both are shown). --}}
    @php
        $dateLines = fn ($date, bool $withTime = false) => str_replace(' (', '<br>(', e(\App\Support\NepaliDate::format($date, withTime: $withTime)));
    @endphp
    <x-admin.page-header :title="__('Circulation')" :description="__('Books lent to students and staff, with their return dates and fines.')">
        <a href="{{ route('admin.library.issues.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Issue a book') }}</a>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.library.issues') }}" class="toolbar">
        <label for="issues-status" class="sr-only">{{ __('Status') }}</label>
        <select id="issues-status" name="status" class="form-select" data-auto-submit>
            @foreach (['' => __('All statuses'), 'issued' => __('On loan'), 'overdue' => __('Overdue'), 'returned' => __('Returned')] as $value => $label)
                <option value="{{ $value }}" @selected((string) request('status') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->filled('status'))
            <a href="{{ route('admin.library.issues') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($issues->isEmpty())
        @if (request()->filled('status'))
            <x-admin.empty :title="__('No books match this filter')" icon="book-open" />
        @else
            <x-admin.empty :title="__('No books issued yet')" icon="book-open" :action="route('admin.library.issues.create')" :action-label="__('Issue a book')">{{ __('Each loan shows here until the book comes back.') }}</x-admin.empty>
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Book') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Borrower') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Issued on') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Return by') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Fine') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($issues as $issue)
                @php($isOverdue = $issue->status === 'issued' && $issue->due_at->lt(today()))
                <tr>
                    <td class="min-w-44 px-4 py-3">
                        <span class="block font-medium text-ink">{{ $issue->book?->title ?? '—' }}</span>
                        <span class="block text-xs text-muted tabular-nums">{{ $issue->book?->accession_no }}</span>
                    </td>
                    <td class="min-w-44 px-4 py-3">
                        @if ($issue->student)
                            <span class="block font-medium text-ink">{{ $issue->student->fullName() }}</span>
                            <span class="block text-xs whitespace-nowrap text-muted">{{ __('Student (:number)', ['number' => $issue->student->admission_no]) }}</span>
                        @elseif ($issue->staff)
                            <span class="block font-medium text-ink">{{ $issue->staff->name }}</span>
                            <span class="block text-xs text-muted">{{ __('Staff (:designation)', ['designation' => $issue->staff->designation]) }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($issue->issued_at) !!}</td>
                    <td @class(['px-4 py-3 whitespace-nowrap tabular-nums', 'font-medium text-red-700' => $isOverdue, 'text-muted' => ! $isOverdue])>{!! $dateLines($issue->due_at) !!}</td>
                    <td class="px-4 py-3">
                        @if ($issue->status === 'returned')
                            <span class="badge badge-success">{{ __('Returned') }}</span>
                        @elseif ($isOverdue)
                            <span class="badge badge-danger">{{ __('Overdue') }}</span>
                        @else
                            <span class="badge badge-info">{{ __('Issued') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $issue->fine_amount > 0 ? \App\Services\Fees\Money::rupees($issue->fine_amount) : '—' }}</td>
                    {{-- No whitespace inside when empty, so the phone layout drops the cell (:empty). --}}
                    <td class="px-4 py-3">@if ($issue->status === 'issued')<div class="flex justify-end gap-3">
                            <form method="POST" action="{{ route('admin.library.issues.return', $issue) }}" data-confirm="{{ __('Mark this book as returned today?') }}">
                                @csrf
                                <button type="submit" class="link-action whitespace-nowrap">{{ __('Mark returned') }}</button>
                            </form>
                        </div>@endif</td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $issues->links() }}</div>
    @endif
@endsection
