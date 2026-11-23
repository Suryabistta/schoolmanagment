@php
    // "status" is what many controllers flash for a plain success.
    $messages = array_filter([
        'success' => session('success') ?? session('status'),
        'info' => session('info'),
        'warning' => session('warning'),
        'error' => session('error'),
    ]);
@endphp
@foreach ($messages as $type => $message)
    {{-- Successes fade after a few seconds; problems stay until dismissed. --}}
    <div x-data="{ show: true }" x-show="show" @if ($type === 'success' || $type === 'info') x-init="setTimeout(() => show = false, 7000)" @endif x-transition.opacity
         role="{{ $type === 'error' || $type === 'warning' ? 'alert' : 'status' }}"
         @class([
             'mb-6 flex items-start justify-between gap-4 rounded-(--radius-control) border px-4 py-3 text-sm',
             'border-emerald-200 bg-emerald-50 text-emerald-900' => $type === 'success',
             'border-sky-200 bg-sky-50 text-sky-900' => $type === 'info',
             'border-amber-200 bg-amber-50 text-amber-900' => $type === 'warning',
             'border-red-200 bg-red-50 text-red-900' => $type === 'error',
         ])>
        <span class="flex items-start gap-2">
            @switch($type)
                @case('success')<x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />@break
                @case('error')<x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />@break
                @case('warning')<x-heroicon-o-exclamation-triangle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />@break
                @default<x-heroicon-o-information-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            @endswitch
            <span>{{ $message }}</span>
        </span>
        <button type="button" @click="show = false" class="shrink-0 rounded opacity-60 hover:opacity-100 focus-visible:ring-2 focus-visible:ring-link" aria-label="Dismiss"><x-heroicon-o-x-mark class="size-4" /></button>
    </div>
@endforeach
@if ($errors->any() && ! $messages)
    <div class="mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
        Some fields need attention: {{ $errors->first() }}@if ($errors->count() > 1) (and {{ $errors->count() - 1 }} more, highlighted below)@endif
    </div>
@endif
