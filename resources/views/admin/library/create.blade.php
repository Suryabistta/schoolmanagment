@extends('layouts.admin')

@section('title', __('Add Book to Catalog'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Add Book')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Add Book to Catalog')" :description="__('Register a new book title in the school library database.')">
        <a href="{{ route('admin.library.index') }}" class="btn btn-secondary">{{ __('Back to Catalog') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.library.store') }}" class="card p-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="accession_no" class="form-label required">{{ __('Accession Number') }}</label>
                    <input type="text" name="accession_no" id="accession_no" value="{{ old('accession_no') }}" placeholder="{{ __('e.g. LIB-00124') }}" class="form-input w-full font-mono" required>
                </div>
                <div>
                    <label for="isbn" class="form-label">{{ __('ISBN (Optional)') }}</label>
                    <input type="text" name="isbn" id="isbn" value="{{ old('isbn') }}" placeholder="{{ __('e.g. 978-0132350884') }}" class="form-input w-full font-mono">
                </div>
            </div>

            <div>
                <label for="title" class="form-label required">{{ __('Book Title') }}</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="{{ __('e.g. Clean Code') }}" class="form-input w-full" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="author" class="form-label required">{{ __('Author') }}</label>
                    <input type="text" name="author" id="author" value="{{ old('author') }}" placeholder="{{ __('e.g. Robert C. Martin') }}" class="form-input w-full" required>
                </div>
                <div>
                    <label for="publisher" class="form-label">{{ __('Publisher (Optional)') }}</label>
                    <input type="text" name="publisher" id="publisher" value="{{ old('publisher') }}" placeholder="{{ __('e.g. Prentice Hall') }}" class="form-input w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="category" class="form-label required">{{ __('Category') }}</label>
                    <input type="text" name="category" id="category" value="{{ old('category', 'Textbook') }}" placeholder="{{ __('e.g. Science, Fiction, Textbook') }}" class="form-input w-full" required>
                </div>
                <div>
                    <label for="rack_no" class="form-label">{{ __('Rack / Shelf No') }}</label>
                    <input type="text" name="rack_no" id="rack_no" value="{{ old('rack_no') }}" placeholder="{{ __('e.g. R-3, S-2') }}" class="form-input w-full">
                </div>
                <div>
                    <label for="total_copies" class="form-label required">{{ __('Total Copies') }}</label>
                    <input type="number" name="total_copies" id="total_copies" value="{{ old('total_copies', 1) }}" min="1" class="form-input w-full" required>
                </div>
            </div>

            <div>
                <label for="price" class="form-label">{{ __('Unit Price (NPR)') }}</label>
                <input type="number" step="0.01" name="price" id="price" value="{{ old('price') }}" placeholder="{{ __('e.g. 750.00') }}" class="form-input w-full sm:w-1/2">
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.library.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save Book') }}</button>
            </div>
        </form>
    </div>
@endsection
