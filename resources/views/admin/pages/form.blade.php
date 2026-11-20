@extends('layouts.admin')

@php
    $editing = $page->exists;
    $core = \App\Http\Controllers\Admin\PageController::isCore($page);
    $isPrincipal = $page->slug === \App\Models\Page::PRINCIPAL_MESSAGE;
    $publicUrl = match ($page->type) {
        \App\Enums\PageType::Academic => fn ($p) => route('academics.page', $p),
        \App\Enums\PageType::General => fn ($p) => route('page.show', $p),
        \App\Enums\PageType::Admission => fn ($p) => route('admissions').'#'.$p->slug,
        default => fn ($p) => route('about.show', $p),
    };
@endphp

@section('title', $editing ? 'Edit page' : 'Add a page')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Pages', 'url' => route('admin.pages.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit page' : 'Add a page'">
        @if ($editing)
            <x-admin.status-badge :model="$page" />
            @if ($page->isPublished())<a href="{{ $publicUrl($page) }}" target="_blank" class="btn btn-secondary">View on website</a>@endif
        @endif
    </x-admin.page-header>

    @if ($core)
        <p class="mb-6 rounded-(--radius-control) border border-line bg-white px-4 py-3 text-sm text-muted">
            This page is built into the website, so its section and web address are fixed and it can't be deleted. You can still edit its content or move it to drafts.
        </p>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <div class="panel space-y-5 p-5 sm:p-6">
                    <x-admin.field name="title" label="Title" :value="$page->title" required maxlength="255" />
                    <x-admin.textarea name="excerpt" label="Summary" :value="$page->excerpt" rows="2" maxlength="500"
                                      :help="$isPrincipal ? 'A short quote from the message. It appears on the homepage.' : 'One or two sentences shown on section pages and to search engines.'" />
                    <x-admin.rich-text name="content" label="Content" :value="$page->content" />
                </div>

                @if ($isPrincipal)
                    <div class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                        <h2 class="font-semibold text-ink sm:col-span-2">Principal</h2>
                        <x-admin.field name="data[name]" label="Name" :value="$page->datum('name')" maxlength="150" />
                        <x-admin.field name="data[designation]" label="Designation" :value="$page->datum('designation')" maxlength="150" placeholder="Principal" />
                        <div class="sm:col-span-2"><x-admin.field name="data[qualification]" label="Qualification" :value="$page->datum('qualification')" maxlength="200" placeholder="e.g. M.Ed., Tribhuvan University" /></div>
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$page->status" />
                    @if ($core)
                        <input type="hidden" name="type" value="{{ $page->type->value }}">
                        <p class="text-sm"><span class="form-label">Section</span>{{ $page->type->label() }}</p>
                    @else
                        <x-admin.select name="type" label="Section" :options="collect(\App\Enums\PageType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :value="$page->type"
                                        help="Where the page is listed on the website." />
                    @endif
                </div>
                <div class="panel space-y-5 p-5">
                    <x-admin.image-field name="image" :label="$isPrincipal ? 'Principal\'s photo' : 'Image'" :current="$page->image"
                                         help="JPG, PNG or WebP, up to 4 MB." />
                    @if ($core)
                        <p class="text-sm"><span class="form-label">Web address</span><code class="text-muted">{{ $page->slug }}</code></p>
                    @else
                        <x-admin.field name="slug" label="Web address" :value="$page->slug" placeholder="generated from the title" help="Lower-case words separated by hyphens." />
                    @endif
                </div>
                <x-admin.seo-fields :model="$page" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.pages.index')" submit="Save page">
            @if ($editing && ! $core)
                <x-admin.delete-button :action="route('admin.pages.destroy', $page)" what="this page" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
