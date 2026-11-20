@extends('layouts.admin')

@section('title', 'Pages')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Pages']]" />@endsection

@section('content')
    <x-admin.page-header title="Pages" description="About Us, academic information, admission details, school policies and other pages.">
        @if (module_enabled('admissions'))
            <a href="{{ route('admin.faqs.index') }}" class="btn btn-secondary">Admission FAQs</a>
        @endif
        <a href="{{ route('admin.pages.create', $type ? ['type' => $type->value] : []) }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a page</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search titles">
        <label for="filter-type" class="sr-only">Section</label>
        <select id="filter-type" name="type" class="form-input w-auto">
            <option value="">All sections</option>
            @foreach (\App\Enums\PageType::cases() as $case)
                <option value="{{ $case->value }}" @selected($type === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">Status</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">All statuses</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        </select>
    </x-admin.filters>

    @if ($groups->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'type', 'status']) ? 'No pages match these filters' : 'No pages yet' }}"
                       :action="route('admin.pages.create')" action-label="Add a page" icon="document-text" />
    @else
        <div class="space-y-8">
            @foreach (\App\Enums\PageType::cases() as $case)
                @continue(! $groups->has($case->value))
                @php $pages = $groups[$case->value]; @endphp
                <section>
                    <h2 class="mb-2 text-sm font-semibold text-muted">{{ $case->label() }}</h2>
                    <x-admin.table>
                        <x-slot:head>
                            <tr>
                                <th class="w-24 px-4 py-3 font-medium">Order</th>
                                <th class="px-4 py-3 font-medium">Title</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Updated</th>
                                <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                            </tr>
                        </x-slot:head>
                        @foreach ($pages as $page)
                            @php $core = \App\Http\Controllers\Admin\PageController::isCore($page); @endphp
                            <tr class="hover:bg-surface">
                                <td class="px-4 py-3">
                                    <x-admin.move-buttons :action="route('admin.pages.move', $page)" :first="$loop->first" :last="$loop->last" :label="$page->title" />
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="font-medium text-ink hover:text-brand">{{ $page->title }}</a>
                                    @if ($core)<span class="ml-1 rounded bg-surface px-1.5 py-0.5 text-xs text-muted" title="Used by the website; can't be deleted">Built-in</span>@endif
                                </td>
                                <td class="px-4 py-3"><x-admin.status-badge :model="$page" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">{{ \App\Support\NepaliDate::format($page->updated_at) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.pages.status', $page) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $page->status->value === 'published' ? 'draft' : 'published' }}">
                                        <button class="text-sm font-medium text-link hover:underline">{{ $page->status->value === 'published' ? 'Unpublish' : 'Publish' }}</button>
                                    </form>
                                    <span class="mx-1.5 text-slate-300">|</span>
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                                    @unless ($core)
                                        <span class="mx-1.5 text-slate-300">|</span>
                                        <x-admin.delete-button :action="route('admin.pages.destroy', $page)" what="“{{ $page->title }}”" />
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                </section>
            @endforeach
        </div>
    @endif
@endsection
