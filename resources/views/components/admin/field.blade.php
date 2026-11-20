{{-- Text-like input with label, help text and validation error. Extra attributes go to the <input>. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
@endphp
<div>
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->get('required'))<span class="text-red-600" aria-hidden="true">*</span>@endif
    </label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($errorKey, $value) }}" @endif
           @error($errorKey) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
           {{ $attributes->except('id')->merge(['class' => 'form-input']) }}>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($errorKey)<p id="{{ $id }}-error" class="form-error">{{ $message }}</p>@enderror
</div>
