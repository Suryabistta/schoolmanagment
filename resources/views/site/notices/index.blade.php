@extends('layouts.site')

@section('title', __('Notices'))

@php
    $params = fn (array $extra = []) => array_filter(['q' => $search, 'category' => $activeCategory?->slug, 'archived' => $showExpired ? 1 : null, ...$extra], fn ($v) => filled($v));
@endphp

@section('content')
    <x-site.page-header :title="__('Notices')" :intro="__('Official announcements for students and parents.')" :crumbs="[['label' => __('Notices'), 'url' => route('notices.index')]]">
        @include('site.partials.publishing-tabs', ['current' => 'notices'])
    </x-site.page-header>

    <div class="container-site py-12 sm:py-14">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <x-site.filter-pills :label="__('Notice categories')" :options="collect([['label' => __('All'), 'url' => route('notices.index', $params(['category' => null])), 'active' => ! $activeCategory]])
                ->concat($categories->map(fn ($c) => ['label' => $c->name, 'url' => route('notices.index', $params(['category' => $c->slug])), 'active' => $activeCategory?->is($c)]))" />
            <x-site.search-form :action="route('notices.index')" :value="$search" :placeholder="__('Search notices')"
                                :keep="['category' => $activeCategory?->slug, 'archived' => $showExpired ? 1 : null]" />
        </div>

        @if ($showExpired)
            <p class="mt-6 rounded-(--radius-control) bg-gold-soft px-4 py-3 text-sm text-brand-900">
                {{ __('You\'re viewing expired notices.') }} <a href="{{ route('notices.index', $params(['archived' => null])) }}" class="font-semibold underline">{{ __('Show current notices') }}</a>
            </p>
        @endif

        @if ($notices->isEmpty())
            <x-site.empty :title="$search ? __('No notices match “:search”', ['search' => $search]) : __('There are no notices here right now')" icon="megaphone" class="mt-8">
                @if ($search || $activeCategory)<a href="{{ route('notices.index') }}" class="text-link hover:underline">{{ __('Show all notices') }}</a>@endif
            </x-site.empty>
        @else
            <ul class="mt-8 divide-y divide-line rounded-(--radius-card) border border-line bg-white px-5 shadow-(--shadow-card) sm:px-6">
                @foreach ($notices as $notice)
                    <x-site.notice-row :notice="$notice" />
                @endforeach
            </ul>
            <div class="mt-10">{{ $notices->links() }}</div>
        @endif

        @unless ($showExpired)
            <p class="mt-8 text-sm text-muted">{{ __('Looking for an older notice?') }} <a href="{{ route('notices.index', $params(['archived' => 1])) }}" class="font-medium text-link hover:underline">{{ __('Browse expired notices') }}</a></p>
        @endunless
    </div>
@endsection
