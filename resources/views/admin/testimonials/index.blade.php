@extends('layouts.admin')

@section('title', __('Testimonials'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Testimonials')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Testimonials')" :description="__('Words from parents, alumni and the community. Only approved testimonials appear on the website.')">
        <a href="{{ route('admin.testimonials.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a testimonial') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name or text')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('All') }}</option>
            <option value="published" @selected(request('status') === 'published')>{{ __('Approved') }}</option>
            <option value="draft" @selected(request('status') === 'draft')>{{ __('Waiting for approval') }}</option>
        </select>
    </x-admin.filters>

    @if ($testimonials->isEmpty())
        <x-admin.empty :title="request()->hasAny(['q', 'status']) ? __('No testimonials match these filters') : __('No testimonials yet')" :action="route('admin.testimonials.create')" :action-label="__('Add a testimonial')" icon="chat-bubble-left-right" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('From') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Testimonial') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($testimonials as $t)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3"><x-admin.move-buttons :action="route('admin.testimonials.move', $t)" :first="$loop->first" :last="$loop->last" :label="$t->name" /></td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.testimonials.edit', $t) }}" class="font-medium text-ink hover:text-brand">{{ $t->name }}</a>
                        @if ($t->relationship)<span class="block text-xs text-muted">{{ $t->relationship }}</span>@endif
                    </td>
                    <td class="max-w-md px-4 py-3 text-muted"><span class="line-clamp-2">{{ $t->body }}</span></td>
                    <td class="px-4 py-3">
                        <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $t->isPublished(), 'bg-slate-100 text-slate-700' => ! $t->isPublished()])>{{ $t->isPublished() ? __('Approved') : __('Not approved') }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <x-admin.content-status-toggle :action="route('admin.testimonials.status', $t)" :published="$t->isPublished()" :publish-label="__('Approve')" :unpublish-label="__('Hide')" />
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.testimonials.edit', $t) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.testimonials.destroy', $t)" :what="__('this testimonial')" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
