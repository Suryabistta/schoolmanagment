@extends('layouts.admin')

@section('title', __('Homepage'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Homepage')]]" />@endsection

@php
    $sectionInfo = \App\Http\Controllers\Admin\HomepageController::SECTIONS;
    $reasonItems = old('reasons', $reasons);
@endphp

@section('content')
    <x-admin.page-header :title="__('Homepage')" :description="__('Choose which sections appear on the homepage and edit their headings.')">
        <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary">{{ __('View homepage') }}</a>
    </x-admin.page-header>

    {{-- Banner slides --}}
    <section class="panel mb-6 p-5 sm:p-6" aria-labelledby="slides-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="slides-heading" class="font-semibold text-ink">{{ __('Main banner') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('The large image at the top of the homepage. With more than one active slide, they rotate. With none, the school name and description are shown.') }}</p>
            </div>
            <a href="{{ route('admin.homepage.slides.create') }}" class="btn btn-secondary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a slide') }}</a>
        </div>
        @if ($slides->isNotEmpty())
            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($slides as $slide)
                    <li class="flex flex-wrap items-center gap-4 px-4 py-3">
                        <x-admin.move-buttons :action="route('admin.homepage.slides.move', $slide)" :first="$loop->first" :last="$loop->last" :label="__('slide')" />
                        <div class="h-12 w-20 shrink-0 overflow-hidden rounded bg-brand-50">
                            @if ($slide->imageUrl())<img src="{{ $slide->imageUrl() }}" alt="" class="size-full object-cover">@endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-ink">{{ $slide->heading }}</p>
                            <p class="text-xs {{ $slide->is_active ? 'text-emerald-700' : 'text-muted' }}">{{ $slide->is_active ? __('Showing') : __('Hidden') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.homepage.slides.edit', $slide) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.homepage.slides.destroy', $slide)" :what="__('this slide')" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Statistics --}}
    <section class="panel mb-6 p-5 sm:p-6" aria-labelledby="stats-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="stats-heading" class="font-semibold text-ink">{{ __('Statistics') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Up to four numbers look best, e.g. students, teachers, years of experience.') }}</p>
            </div>
            <a href="{{ route('admin.homepage.statistics.create') }}" class="btn btn-secondary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a statistic') }}</a>
        </div>
        @if ($statistics->isNotEmpty())
            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($statistics as $stat)
                    <li class="flex flex-wrap items-center gap-4 px-4 py-3">
                        <x-admin.move-buttons :action="route('admin.homepage.statistics.move', $stat)" :first="$loop->first" :last="$loop->last" :label="__('statistic')" />
                        <p class="min-w-0 flex-1"><span class="font-semibold text-brand tabular-nums">{{ $stat->value }}{{ $stat->suffix }}</span> <span class="text-ink">{{ $stat->label }}</span>
                            @unless ($stat->is_active)<span class="ml-1 text-xs text-muted">{{ __('(hidden)') }}</span>@endunless</p>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.homepage.statistics.edit', $stat) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.homepage.statistics.destroy', $stat)" :what="__('this statistic')" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Sections --}}
    <form method="POST" action="{{ route('admin.homepage.update') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <section class="panel p-5 sm:p-6" aria-labelledby="sections-heading">
            <h2 id="sections-heading" class="font-semibold text-ink">{{ __('Sections') }}</h2>
            <p class="mt-1 text-sm text-muted">
                {{ __("Sections appear in this order. A switched-on section only shows when it has content to display and, where noted, when its feature is included in the school's plan.") }}
                {{ __('Leave a heading empty to use the default.') }}
            </p>

            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach (\App\Models\HomepageSection::KEYS as $key)
                    @php
                        [$label, $module, $description] = $sectionInfo[$key];
                        $section = $sections->get($key);
                        $available = $module === null || module_enabled($module);
                        $isOn = (bool) old("sections.$key.is_active", $section?->is_active ?? true);
                    @endphp
                    <li class="px-4 py-4" x-data="{ open: {{ $errors->has("sections.$key.*") ? 'true' : 'false' }} }">
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="hidden" name="sections[{{ $key }}][is_active]" value="0">
                            <label class="flex min-w-0 flex-1 items-start gap-3">
                                <input type="checkbox" name="sections[{{ $key }}][is_active]" value="1" @checked($isOn) class="mt-0.5 size-4 rounded border-slate-300 text-brand">
                                <span class="min-w-0">
                                    <span class="block font-medium text-ink">{{ __($label) }}</span>
                                    <span class="block text-xs text-muted">{{ __($description) }}</span>
                                    @unless ($available)
                                        <span class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('Not in your plan, so hidden on the website') }}</span>
                                    @endunless
                                </span>
                            </label>
                            <button type="button" @click="open = !open" :aria-expanded="open" class="link-action">{{ __('Edit heading') }}</button>
                        </div>
                        <div x-show="open" x-collapse x-cloak class="mt-4 grid grid-cols-1 gap-4 pl-7 sm:grid-cols-2">
                            <x-admin.field :name="'sections['.$key.'][title]'" :id="'f-'.$key.'-title'" :label="__('Heading')" :value="$section?->title" maxlength="255" />
                            <x-admin.field :name="'sections['.$key.'][subtitle]'" :id="'f-'.$key.'-subtitle'" :label="__('Short introduction')" :value="$section?->subtitle" maxlength="500" />
                            <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2" lang="ne">
                                <x-admin.field :name="'sections['.$key.'][ne_title]'" :id="'f-'.$key.'-ne-title'" :label="__('Heading (नेपाली, optional)')" :value="$section?->translations['ne']['title'] ?? null" maxlength="255" />
                                <x-admin.field :name="'sections['.$key.'][ne_subtitle]'" :id="'f-'.$key.'-ne-subtitle'" :label="__('Short introduction (नेपाली, optional)')" :value="$section?->translations['ne']['subtitle'] ?? null" maxlength="500" />
                            </div>
                            @if ($key === 'welcome')
                                <div class="sm:col-span-2">
                                    <label for="f-welcome-content-editor" class="form-label">{{ __('Welcome text') }}</label>
                                    <input id="f-welcome-content" type="hidden" name="sections[welcome][content]" value="{{ old('sections.welcome.content', $section?->content) }}">
                                    <trix-editor id="f-welcome-content-editor" input="f-welcome-content" class="prose-site form-input min-h-40 max-w-none"></trix-editor>
                                    <p class="form-help">{{ __('The principal\'s photo, name and quote come from the "Principal\'s message" page.') }}</p>
                                </div>
                                <div class="sm:col-span-2" lang="ne">
                                    <label for="f-welcome-ne-editor" class="form-label">{{ __('Welcome text (नेपाली, optional)') }}</label>
                                    <input id="f-welcome-ne" type="hidden" name="sections[welcome][ne_content]" value="{{ old('sections.welcome.ne_content', $section?->translations['ne']['content'] ?? null) }}">
                                    <trix-editor id="f-welcome-ne-editor" input="f-welcome-ne" class="prose-site form-input min-h-32 max-w-none"></trix-editor>
                                    <p class="form-help">{{ __('Shown on the Nepali website. Leave empty to show the English text.') }}</p>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Why choose us --}}
        <section class="panel mt-6 p-5 sm:p-6" aria-labelledby="reasons-heading"
                 x-data="{ items: @js(array_values($reasonItems)), max: {{ \App\Http\Requests\Admin\HomepageRequest::MAX_REASONS }} }">
            <h2 id="reasons-heading" class="font-semibold text-ink">{{ __('Why choose us') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Up to :max short reasons. Six works well.', ['max' => \App\Http\Requests\Admin\HomepageRequest::MAX_REASONS]) }}</p>
            @error('reasons')<p class="form-error">{{ $message }}</p>@enderror

            <ol class="mt-5 space-y-4">
                <template x-for="(item, i) in items" :key="i">
                    <li class="grid grid-cols-1 gap-3 rounded-(--radius-control) border border-line p-4 sm:grid-cols-[12rem_minmax(0,1fr)_auto]">
                        <div>
                            <label class="form-label" :for="'reason-icon-' + i">{{ __('Icon') }}</label>
                            <select class="form-input" :id="'reason-icon-' + i" :name="'reasons[' + i + '][icon]'" x-model="item.icon">
                                @foreach ($icons as $value => $iconLabel)
                                    <option value="{{ $value }}">{{ __($iconLabel) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="form-label" :for="'reason-title-' + i">{{ __('Title') }}</label>
                                <input class="form-input" :id="'reason-title-' + i" :name="'reasons[' + i + '][title]'" x-model="item.title" maxlength="100" required>
                            </div>
                            <div>
                                <label class="form-label" :for="'reason-text-' + i">{{ __('Text') }}</label>
                                <textarea class="form-input" rows="2" :id="'reason-text-' + i" :name="'reasons[' + i + '][text]'" x-model="item.text" maxlength="300" required></textarea>
                            </div>
                        </div>
                        <div class="flex gap-1 sm:flex-col">
                            <button type="button" class="btn btn-secondary px-2" @click="if (i > 0) [items[i - 1], items[i]] = [items[i], items[i - 1]]" :disabled="i === 0" aria-label="{{ __('Move up') }}"><x-heroicon-m-chevron-up class="size-4" /></button>
                            <button type="button" class="btn btn-secondary px-2" @click="if (i < items.length - 1) [items[i + 1], items[i]] = [items[i], items[i + 1]]" :disabled="i === items.length - 1" aria-label="{{ __('Move down') }}"><x-heroicon-m-chevron-down class="size-4" /></button>
                            <button type="button" class="btn btn-secondary px-2 text-red-700" @click="items.splice(i, 1)" aria-label="{{ __('Remove reason') }}"><x-heroicon-o-trash class="size-4" /></button>
                        </div>
                    </li>
                </template>
            </ol>
            @if ($errors->has('reasons.*'))
                <p class="form-error">{{ __('Each reason needs an icon, a title and some text.') }}</p>
            @endif
            <button type="button" class="btn btn-secondary mt-4" x-show="items.length < max" @click="items.push({ icon: 'academic-cap', title: '', text: '' })">
                <x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a reason') }}
            </button>
        </section>

        <x-admin.form-actions :cancel="route('admin.dashboard')" :submit="__('Save homepage')" />
    </form>
@endsection
