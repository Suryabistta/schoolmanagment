@extends('layouts.admin')

@section('title', __('Notices'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Notices')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Notices')" :description="__('Official announcements. Pinned notices appear first; expired notices move to the archive automatically.')">
        <a href="{{ route('admin.notices.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Post a notice') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search titles')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['published' => __('Published'), 'scheduled' => __('Scheduled'), 'draft' => __('Draft'), 'expired' => __('Expired')] as $v => $l)
                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <label for="filter-category" class="sr-only">{{ __('Category') }}</label>
        <select id="filter-category" name="category" class="form-input w-auto">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($notices->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'status', 'category']) ? __('No notices match these filters') : __('No notices yet') }}"
                       :action="route('admin.notices.create')" :action-label="__('Post a notice')" icon="megaphone" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium"><x-admin.sort-link column="title" :label="__('Title')" /></th>
                    <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><x-admin.sort-link column="published_at" :label="__('Published')" /></th>
                    <th class="px-4 py-3 font-medium"><x-admin.sort-link column="expires_at" :label="__('Expires')" /></th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($notices as $notice)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.notices.edit', $notice) }}" class="font-medium text-ink hover:text-brand">{{ $notice->title }}</a>
                        <span class="ml-1 inline-flex gap-1 align-middle">
                            @if ($notice->is_pinned)<span class="rounded bg-gold-soft px-1.5 py-0.5 text-xs text-brand-900">{{ __('Pinned') }}</span>@endif
                            @if ($notice->attachment)<span class="rounded bg-surface px-1.5 py-0.5 text-xs text-muted">PDF</span>@endif
                        </span>
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $notice->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$notice" /></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $notice->published_at ? \App\Support\NepaliDate::format($notice->published_at) : '—' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $notice->expires_at ? \App\Support\NepaliDate::format($notice->expires_at) : __('Never') }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if ($notice->status->value === 'draft')
                            <form method="POST" action="{{ route('admin.notices.status', $notice) }}" class="inline">@csrf @method('PATCH')<input type="hidden" name="status" value="published"><button class="link-action">{{ __('Publish') }}</button></form>
                            <span class="mx-1.5 text-slate-300">|</span>
                        @endif
                        <a href="{{ route('admin.notices.edit', $notice) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.notices.destroy', $notice)" what="“{{ $notice->title }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $notices->links() }}</div>
    @endif
@endsection
