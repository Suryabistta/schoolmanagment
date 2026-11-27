{{-- Image upload with preview of the current file, a live preview of the new one, and a remove option. --}}
{{-- Pass current-url for a private image (e.g. a student photo); otherwise current is a public-disk path. --}}
@props(['name', 'label', 'current' => null, 'currentUrl' => null, 'help' => null, 'accept' => 'image/jpeg,image/png,image/webp'])
@php $currentUrl ??= \App\Services\MediaService::url($current); @endphp
<div x-data="{ preview: @js($currentUrl), remove: false, fileName: '' }">
    <span class="form-label">{{ $label }}</span>
    <div class="flex items-center gap-4">
        <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-(--radius-control) border border-dashed border-slate-300 bg-surface">
            <img x-show="preview && !remove" :src="preview" alt="" class="size-full object-contain">
            <x-heroicon-o-photo x-show="!preview || remove" class="size-7 text-slate-400" aria-hidden="true" />
        </div>
        <div class="min-w-0 flex-1 space-y-2 text-sm">
            {{-- The native file input is visually hidden (its "No file chosen" text clips in narrow columns); the label is the button. --}}
            <label class="btn btn-secondary btn-sm cursor-pointer focus-within:ring-2 focus-within:ring-link/40">
                <x-heroicon-o-arrow-up-tray class="size-4" aria-hidden="true" />
                <span x-text="fileName || preview ? @js(__('Change image')) : @js(__('Choose image'))">{{ $currentUrl ? __('Change image') : __('Choose image') }}</span>
                <span class="sr-only">: {{ $label }}</span>
                <input type="file" name="{{ $name }}" accept="{{ $accept }}" class="sr-only"
                       @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false; fileName = f.name }">
            </label>
            <p x-show="fileName" x-cloak x-text="fileName" class="truncate text-xs text-muted"></p>
            @if ($current)
                <label class="flex items-center gap-2 text-muted"><input type="checkbox" name="remove_{{ $name }}" value="1" x-model="remove" class="rounded border-slate-300"> {{ __('Remove current image') }}</label>
            @endif
        </div>
    </div>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
