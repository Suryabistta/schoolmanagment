@extends('layouts.admin')

@section('title', __('Pages'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Pages')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Pages')" :description="__('About Us, academic information, admission details, school policies and other pages.')">
        @if (module_enabled('admissions'))
            <x-slot:more>
                <a href="{{ route('admin.faqs.index') }}" class="menu-item"><x-heroicon-o-question-mark-circle class="size-4" aria-hidden="true" /> {{ __('Admission FAQs') }}</a>
            </x-slot:more>
        @endif
        <a href="{{ route('admin.pages.create', $type ? ['type' => $type->value] : []) }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a page') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search titles')">
        <label for="filter-type" class="sr-only">{{ __('Website section') }}</label>
        <select id="filter-type" name="type" class="form-select">
            <option value="">{{ __('All sections') }}</option>
            @foreach (\App\Enums\PageType::cases() as $case)
                <option value="{{ $case->value }}" @selected($type === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select">
            <option value="">{{ __('All statuses') }}</option>
            <option value="published" @selected(request('status') === 'published')>{{ __('Published') }}</option>
            <option value="draft" @selected(request('status') === 'draft')>{{ __('Draft') }}</option>
        </select>
    </x-admin.filters>

    @if ($groups->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'type', 'status']) ? __('No pages match these filters') : __('No pages yet') }}"
                       :action="route('admin.pages.create')" :action-label="__('Add a page')" icon="document-text" />
    @else
        <div class="space-y-8">
            @foreach (\App\Enums\PageType::cases() as $case)
                @continue(! $groups->has($case->value))
                @php $pages = $groups[$case->value]; @endphp
                <section>
                    <h2 class="card-title mb-3">{{ $case->label() }}</h2>
                    <x-admin.table>
                        <x-slot:head>
                            <tr>
                                <th class="w-24 px-4 py-3 font-medium">{{ __('Order') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                                <th class="w-36 px-4 py-3 font-medium">{{ __('Status') }}</th>
                                <th class="w-72 px-4 py-3 font-medium">{{ __('Updated') }}</th>
                                <th class="w-52 px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                            </tr>
                        </x-slot:head>
                        @foreach ($pages as $page)
                            @php $core = \App\Http\Controllers\Admin\PageController::isCore($page); @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <x-admin.move-buttons :action="route('admin.pages.move', $page)" :first="$loop->first" :last="$loop->last" :label="$page->title" />
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="font-medium text-ink hover:text-brand">{{ $page->title }}</a>
                                    @if ($core)<span class="badge badge-neutral ml-1 align-middle" title="{{ __('Used by the website; can\'t be deleted') }}">{{ __('Built-in') }}</span>@endif
                                </td>
                                <td class="px-4 py-3"><x-admin.status-badge :model="$page" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">{{ \App\Support\NepaliDate::format($page->updated_at) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-3 whitespace-nowrap">
                                        <form method="POST" action="{{ route('admin.pages.status', $page) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $page->status->value === 'published' ? 'draft' : 'published' }}">
                                            <button class="link-action">{{ $page->status->value === 'published' ? __('Unpublish') : __('Publish') }}</button>
                                        </form>
                                        <a href="{{ route('admin.pages.edit', $page) }}" class="link-action">{{ __('Edit') }}</a>
                                        @unless ($core)
                                            <x-admin.delete-button :action="route('admin.pages.destroy', $page)" what="“{{ $page->title }}”" />
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                </section>
            @endforeach
        </div>
    @endif
@endsection
