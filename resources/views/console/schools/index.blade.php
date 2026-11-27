@extends('layouts.console')

@section('title', __('Schools'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Schools')]]" />@endsection

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Schools') }}</h1>
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a school') }}</a>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-3">
        <label class="sr-only" for="q">{{ __('Search schools') }}</label>
        <input id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search by name or subdomain') }}" class="form-input max-w-xs">
        <label class="sr-only" for="status">{{ __('Status') }}</label>
        <select id="status" name="status" class="form-input w-auto" data-auto-submit>
            <option value="">{{ __('All statuses') }}</option>
            @foreach (\App\Enums\SchoolStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
    </form>

    @include('console.schools.table')
    <div class="mt-6">{{ $schools->links() }}</div>
@endsection
