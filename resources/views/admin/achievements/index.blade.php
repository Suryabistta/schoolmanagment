@extends('layouts.admin')

@section('title', __('Achievements'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Achievements')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Achievements')" :description="__('Verified results, awards and recognition. Highlighted items lead the homepage section.')">
        <a href="{{ route('admin.achievements.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add an achievement') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search titles')">
        <label for="filter-category" class="sr-only">{{ __('Category') }}</label>
        <select id="filter-category" name="category" class="form-input w-auto">
            <option value="">{{ __('All categories') }}</option>
            @foreach (\App\Enums\AchievementCategory::cases() as $case)
                <option value="{{ $case->value }}" @selected($category === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('All statuses') }}</option>
            <option value="published" @selected(request('status') === 'published')>{{ __('Published') }}</option>
            <option value="draft" @selected(request('status') === 'draft')>{{ __('Draft') }}</option>
        </select>
    </x-admin.filters>

    @if ($achievements->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'category', 'status']) ? __('No achievements match these filters') : __('No achievements yet')" :action="route('admin.achievements.create')" :action-label="__('Add an achievement')" icon="trophy" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Achievement') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($achievements as $item)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.achievements.move', $item)" :first="$loop->first && $achievements->onFirstPage()" :last="$loop->last && ! $achievements->hasMorePages()" :label="$item->title" /></td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.achievements.edit', $item) }}" class="font-medium text-ink hover:text-brand">{{ $item->title }}</a>
                        @if ($item->is_highlighted)<span class="ml-1 rounded bg-gold-soft px-1.5 py-0.5 text-xs text-brand-900">{{ __('Highlighted') }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $item->category->label() }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $item->achieved_on ? \App\Support\NepaliDate::format($item->achieved_on) : '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$item" /></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <x-admin.content-status-toggle :action="route('admin.achievements.status', $item)" :published="$item->isPublished()" />
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.achievements.edit', $item) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.achievements.destroy', $item)" what="“{{ $item->title }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $achievements->links() }}</div>
    @endif
@endsection
