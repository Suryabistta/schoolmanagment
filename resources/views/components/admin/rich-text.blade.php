{{-- Trix editor bound to a hidden input. Output is sanitized on save (App\Casts\CleanHtml). --}}
@props(['name', 'label', 'value' => null, 'help' => null])
@php $id = 'f-'.$name; @endphp
<div>
    <label for="{{ $id }}-editor" class="form-label">{{ $label }}</label>
    <input id="{{ $id }}" type="hidden" name="{{ $name }}" value="{{ old($name, $value) }}">
    <trix-editor id="{{ $id }}-editor" input="{{ $id }}" @error($name) aria-invalid="true" @enderror class="prose-site form-input min-h-60 max-w-none"></trix-editor>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
