{{-- $options = [value => label]. Extra attributes go to <select>. --}}
@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null])
@php $id = 'f-'.str_replace(['[', ']', '.'], '-', $name); $current = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value); @endphp
<div>
    <label for="{{ $id }}" class="form-label">{{ $label }} @if ($attributes->get('required'))<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" @error($name) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'form-input']) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($help)<p class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
