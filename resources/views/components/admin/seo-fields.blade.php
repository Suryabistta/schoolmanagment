{{-- Optional search-result title and description, collapsed unless filled in or invalid. --}}
@props(['model', 'titleFallback' => 'the title', 'descriptionFallback' => 'the summary'])
<details class="panel p-5" @if ($model->seo_title || $model->seo_description || $errors->hasAny(['seo_title', 'seo_description'])) open @endif>
    <summary class="cursor-pointer text-sm font-medium text-ink">Search engines</summary>
    <div class="mt-4 space-y-5">
        <x-admin.field name="seo_title" label="Search title" :value="$model->seo_title" maxlength="70" :help="'Optional. Up to 70 characters. Defaults to '.$titleFallback.'.'" />
        <x-admin.textarea name="seo_description" label="Search description" :value="$model->seo_description" rows="3" maxlength="160" :help="'Optional. Up to 160 characters. Defaults to '.$descriptionFallback.'.'" />
    </div>
</details>
