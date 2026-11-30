@extends('layouts.console')

@section('title', __('Schools'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Schools')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Schools')">
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a school') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search by name or subdomain')">
        <label class="sr-only" for="filter-status">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select" data-auto-submit>
            <option value="">{{ __('All statuses') }}</option>
            @foreach (\App\Enums\SchoolStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @include('console.schools.table')
    <div class="mt-6">{{ $schools->links() }}</div>
@endsection
