@extends('layouts.admin')

@section('title', __('Notices'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Notices')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Notices')" :description="__('Pinned notices come first; expired notices move to the archive.')">
        <a href="{{ route('admin.notices.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Post a notice') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search titles')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['published' => __('Published'), 'scheduled' => __('Scheduled'), 'draft' => __('Draft'), 'expired' => __('Expired')] as $v => $l)
                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <label for="filter-category" class="sr-only">{{ __('Category') }}</label>
        <select id="filter-category" name="category" class="form-select">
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
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.notices.edit', $notice) }}" class="font-medium text-ink hover:text-brand">{{ $notice->title }}</a>
                        @if ($notice->is_pinned)<span class="badge badge-brand ml-1 align-middle">{{ __('Pinned') }}</span>@endif
                        @if ($notice->attachment)<span class="badge badge-neutral ml-1 align-middle">PDF</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $notice->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$notice" /></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $notice->published_at ? \App\Support\NepaliDate::format($notice->published_at) : '—' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $notice->expires_at ? \App\Support\NepaliDate::format($notice->expires_at) : __('Never') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3 whitespace-nowrap">
                            @if ($notice->status->value === 'draft')
                                <form method="POST" action="{{ route('admin.notices.status', $notice) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="published"><button class="link-action">{{ __('Publish') }}</button></form>
                            @endif
                            <a href="{{ route('admin.notices.edit', $notice) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.notices.destroy', $notice)" what="“{{ $notice->title }}”" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $notices->links() }}</div>
    @endif
@endsection
