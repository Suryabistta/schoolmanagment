@extends('layouts.admin')

@section('title', __('Library'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Library')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Library')">
        <a href="{{ route('admin.library.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add book') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Titles') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_titles']) }}</p>
            <p class="kpi-note">{{ trans_choice(':count copy in all|:count copies in all', $stats['total_copies'], ['count' => number_format($stats['total_copies'])]) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('On the shelf') }}</p>
            <p class="kpi-value">{{ number_format($stats['available_copies']) }}</p>
            <p class="kpi-note">{{ __('Copies ready to lend') }}</p>
        </div>
        <a href="{{ route('admin.library.issues', ['status' => 'issued']) }}" class="card card-interactive kpi">
            <p class="kpi-label">{{ __('Issued') }}</p>
            <p class="kpi-value">{{ number_format($stats['currently_issued']) }}</p>
            <p class="kpi-note">{{ __('Out with readers') }}</p>
        </a>
        <a href="{{ route('admin.library.issues', ['status' => 'overdue']) }}" class="card card-interactive kpi">
            <p class="kpi-label">{{ __('Overdue') }}</p>
            <p class="kpi-value">{{ number_format($stats['overdue_count']) }}</p>
            <p class="kpi-note">{{ __('Past the return date') }}</p>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.library.index') }}" class="toolbar" role="search">
        @if (request()->filled('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="library-search" class="sr-only">{{ __('Search title, author or accession no.') }}</label>
            <input id="library-search" type="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="{{ __('Search title, author, accession no...') }}" class="form-input">
        </div>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['search', 'category']))
            <a href="{{ route('admin.library.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($books->isEmpty())
        @if (request()->hasAny(['search', 'category']))
            <x-admin.empty :title="__('No books match this search')" icon="magnifying-glass">{{ __('Try the accession number, or part of the title or author.') }}</x-admin.empty>
        @else
            <x-admin.empty :title="__('No books yet')" icon="book-open" :action="route('admin.library.create')" :action-label="__('Add a book')">{{ __('Add each title once, with the number of copies the library has.') }}</x-admin.empty>
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Accession no.') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Title and author') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Shelf') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Available') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($books as $book)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{{ $book->accession_no }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.library.edit', $book) }}" class="font-medium text-ink hover:text-brand">{{ $book->title }}</a>
                        <span class="block text-xs text-muted">{{ __('By :author', ['author' => $book->author]) }}</span>
                    </td>
                    <td class="px-4 py-3"><span class="badge badge-neutral">{{ $book->category }}</span></td>
                    <td class="px-4 py-3 text-muted">{{ $book->rack_no ?? '—' }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                        <span @class(['font-medium', 'text-ink' => $book->available_copies > 0, 'text-red-700' => $book->available_copies <= 0])>{{ $book->available_copies }}</span>
                        <span class="text-muted">/ {{ $book->total_copies }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.library.edit', $book) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.library.destroy', $book)" what="“{{ $book->title }}”" :confirm="__('Remove this book from the catalogue?')" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $books->links() }}</div>
    @endif
@endsection
