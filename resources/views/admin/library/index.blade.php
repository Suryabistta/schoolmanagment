@extends('layouts.admin')

@section('title', __('Library Management'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Library Management')" :description="__('Catalog school books, track shelf racks, and monitor circulation & issues.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.library.issues') }}" class="btn btn-secondary">
                <x-heroicon-o-book-open class="size-4 mr-1.5" />
                <span>{{ __('Circulation & Issues') }}</span>
            </a>
            <a href="{{ route('admin.library.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Add Book') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Titles') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_titles']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Copies') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_copies']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Available') }}</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['available_copies']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Currently Issued') }}</p>
            <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($stats['currently_issued']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Overdue') }}</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['overdue_count']) }}</p>
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.library.index') }}" class="flex flex-1 items-center gap-3 w-full sm:w-auto">
                <div class="relative flex-1 max-w-sm">
                    <label for="library-search" class="sr-only">{{ __('Search title, author or accession no.') }}</label>
                    <input id="library-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search title, author, accession no...') }}" class="form-input w-full pl-9">
                    <x-heroicon-o-magnifying-glass class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true" />
                </div>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
                @if (request()->hasAny(['search', 'category']))
                    <a href="{{ route('admin.library.index') }}" class="text-xs text-muted hover:underline">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        @if ($books->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-book-open class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No books in catalog.') }}</p>
                <a href="{{ route('admin.library.create') }}" class="btn btn-primary mt-4">{{ __('Add First Book') }}</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="py-3 px-4">{{ __('Accession No') }}</th>
                            <th class="py-3 px-4">{{ __('Title & Author') }}</th>
                            <th class="py-3 px-4">{{ __('Category') }}</th>
                            <th class="py-3 px-4">{{ __('Rack / Shelf') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Copies (Avail / Tot)') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($books as $book)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-700">
                                    {{ $book->accession_no }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $book->title }}</div>
                                    <div class="text-xs text-muted">{{ __('By :author', ['author' => $book->author]) }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ $book->category }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600 font-mono text-xs">
                                    {{ $book->rack_no ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-semibold {{ $book->available_copies > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $book->available_copies }}
                                    </span>
                                    <span class="text-muted">/ {{ $book->total_copies }}</span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('admin.library.edit', $book) }}" class="text-primary hover:underline text-xs font-medium">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.library.destroy', $book) }}" class="inline" onsubmit="return confirm(@js(__('Remove this book from the catalogue?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Delete') }}</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection
