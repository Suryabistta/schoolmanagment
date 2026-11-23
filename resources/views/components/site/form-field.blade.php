{{-- Public-site input. $bag is the named error bag of the form (e.g. "inquiry"). --}}
@props(['name', 'label', 'type' => 'text', 'bag' => 'default', 'help' => null, 'optional' => false])
@php
    $id = 'f-'.$bag.'-'.$name;
    $error = $errors->getBag($bag)->first($name);
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-ink">
        {{ $label }} @if ($optional)<span class="font-normal text-muted">{{ __('(optional)') }}</span>@endif
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                  {{ $attributes->merge(['class' => 'block w-full rounded-(--radius-control) border border-slate-300 bg-white px-3.5 py-2.5 text-[0.9375rem] focus:border-link focus:ring-2 focus:ring-link/20 focus:outline-none']) }}>{{ old($name) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               {{ $attributes->merge(['class' => 'block h-12 w-full rounded-(--radius-control) border border-slate-300 bg-white px-3.5 text-[0.9375rem] focus:border-link focus:ring-2 focus:ring-link/20 focus:outline-none']) }}>
    @endif
    @if ($help && ! $error)<p class="mt-1 text-xs text-muted">{{ $help }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="mt-1 text-sm font-medium text-red-700">{{ $error }}</p>@endif
</div>
