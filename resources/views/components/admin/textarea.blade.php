@props(['name', 'label', 'value' => null, 'help' => null, 'rows' => 3])
@php $id = 'f-'.$name; @endphp
<div>
    <label for="{{ $id }}" class="form-label">{{ $label }} @if ($attributes->get('required'))<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @error($name) aria-invalid="true" @enderror
              {{ $attributes->merge(['class' => 'form-input']) }}>{{ old($name, $value) }}</textarea>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
