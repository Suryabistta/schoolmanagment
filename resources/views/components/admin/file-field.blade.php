{{-- PDF / document upload with link to the current file and a remove option. --}}
@props(['name', 'label', 'current' => null, 'currentUrl' => null, 'help' => null, 'accept' => 'application/pdf'])
<div>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}</label>
    @if ($current)
        <p class="mb-2 flex flex-wrap items-center gap-3 text-sm">
            <a href="{{ $currentUrl }}" target="_blank" class="inline-flex items-center gap-1.5 text-link hover:underline"><x-heroicon-o-document-text class="size-4" aria-hidden="true" /> {{ __('View current file') }}</a>
            <label class="flex items-center gap-2 text-muted"><input type="checkbox" name="remove_{{ $name }}" value="1" class="rounded border-slate-300"> {{ __('Remove') }}</label>
        </p>
    @endif
    <input id="f-{{ $name }}" type="file" name="{{ $name }}" accept="{{ $accept }}" class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
