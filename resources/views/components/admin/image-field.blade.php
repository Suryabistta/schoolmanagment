{{-- Image upload with preview of the current file, a live preview of the new one, and a remove option. --}}
{{-- Pass current-url for a private image (e.g. a student photo); otherwise current is a public-disk path. --}}
@props(['name', 'label', 'current' => null, 'currentUrl' => null, 'help' => null, 'accept' => 'image/jpeg,image/png,image/webp'])
@php $currentUrl ??= \App\Services\MediaService::url($current); @endphp
<div x-data="{ preview: @js($currentUrl), remove: false }">
    <span class="form-label">{{ $label }}</span>
    <div class="flex items-center gap-4">
        <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-(--radius-control) border border-dashed border-slate-300 bg-surface">
            <img x-show="preview && !remove" :src="preview" alt="" class="size-full object-contain">
            <x-heroicon-o-photo x-show="!preview || remove" class="size-7 text-slate-400" aria-hidden="true" />
        </div>
        <div class="min-w-0 space-y-2 text-sm">
            <input type="file" name="{{ $name }}" accept="{{ $accept }}" class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand"
                   @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false }">
            @if ($current)
                <label class="flex items-center gap-2 text-muted"><input type="checkbox" name="remove_{{ $name }}" value="1" x-model="remove" class="rounded border-slate-300"> {{ __('Remove current image') }}</label>
            @endif
        </div>
    </div>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
