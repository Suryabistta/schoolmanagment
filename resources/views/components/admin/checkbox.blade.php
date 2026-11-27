{{-- Boolean field. Sends 0 when unchecked so "false" is saved. --}}
@props(['name', 'label', 'checked' => false, 'help' => null])
<div>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex items-start gap-3">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="mt-0.5 size-4 shrink-0 rounded border-slate-300 accent-brand focus:ring-link/30">
        <span>
            <span class="block text-sm font-medium text-ink">{{ $label }}</span>
            @if ($help)<span class="block text-xs text-muted">{{ $help }}</span>@endif
        </span>
    </label>
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
