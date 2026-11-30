{{-- Optional search-result title and description, collapsed unless filled in or invalid. --}}
@props(['model', 'titleFallback' => null, 'descriptionFallback' => null])
@php
    $titleFallback ??= __('the title');
    $descriptionFallback ??= __('the summary');
@endphp
<details class="panel p-5" @if ($model->seo_title || $model->seo_description || $errors->hasAny(['seo_title', 'seo_description'])) open @endif>
    <summary class="cursor-pointer text-sm font-medium text-ink">{{ __('Search engines') }}</summary>
    <div class="mt-4 space-y-5">
        <x-admin.field name="seo_title" :label="__('Search title')" :value="$model->seo_title" maxlength="70" :help="__('Optional. Up to 70 characters. Defaults to :fallback.', ['fallback' => $titleFallback])" />
        <x-admin.textarea name="seo_description" :label="__('Search description')" :value="$model->seo_description" rows="3" maxlength="160" :help="__('Optional. Up to 160 characters. Defaults to :fallback.', ['fallback' => $descriptionFallback])" />
    </div>
</details>
