{{-- Date entered either in AD (date picker) or in Bikram Sambat (YYYY-MM-DD text, sent as "{name}_bs"; wins when filled). See AcceptsBsDates. --}}
@props(['name', 'label', 'value' => null, 'help' => null, 'required' => false])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $ad = old($name, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
    $bsNow = $value instanceof \DateTimeInterface ? \App\Support\NepaliDate::bs($value, 'Y-m-d') : null;
@endphp
<fieldset>
    <legend class="form-label">{{ $label }} @if ($required)<span class="text-red-600" aria-hidden="true">*</span>@endif</legend>
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label for="{{ $id }}" class="sr-only">{{ $label }} (AD)</label>
            <input id="{{ $id }}" name="{{ $name }}" type="date" value="{{ $ad }}" @error($name) aria-invalid="true" @enderror class="form-input" aria-describedby="{{ $id }}-hint">
        </div>
        <div>
            <label for="{{ $id }}-bs" class="sr-only">{{ $label }} (BS)</label>
            <input id="{{ $id }}-bs" name="{{ $name }}_bs" type="text" inputmode="numeric" value="{{ old($name.'_bs') }}" placeholder="BS: YYYY-MM-DD" maxlength="10" pattern="\d{4}-\d{1,2}-\d{1,2}" class="form-input" aria-describedby="{{ $id }}-hint">
        </div>
    </div>
    <p id="{{ $id }}-hint" class="form-help">
        Pick the AD date, or type the BS date (it takes priority).@if ($bsNow) Saved: {{ $bsNow }} BS.@endif
        @if ($help) {{ $help }}@endif
    </p>
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</fieldset>
