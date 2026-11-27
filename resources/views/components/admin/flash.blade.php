@php
    // "status" is what many controllers flash for a plain success. Messages are translated here when ne.json
    // has them (fixed sentences); ones built with names or numbers stay as the controller wrote them.
    $messages = array_map(fn ($m) => is_string($m) ? __($m) : $m, array_filter([
        'success' => session('success') ?? session('status'),
        'info' => session('info'),
        'warning' => session('warning'),
        'error' => session('error'),
    ]));
@endphp
@foreach ($messages as $type => $message)
    {{-- Successes fade after a few seconds; problems stay until dismissed. --}}
    {{-- Slides in with CSS (no wait for scripts); Alpine fades it out. --}}
    <div x-data="{ show: true }" @if ($type === 'success' || $type === 'info') x-init="setTimeout(() => show = false, 7000)" @endif
         x-show="show" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
         role="{{ $type === 'error' || $type === 'warning' ? 'alert' : 'status' }}"
         @class([
             'motion-in mb-6 flex items-start justify-between gap-4 rounded-(--radius-control) border px-4 py-3 text-sm',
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
        <button type="button" @click="show = false" class="btn-icon -m-1 size-6 text-current opacity-60 hover:bg-transparent hover:opacity-100" aria-label="{{ __('Dismiss') }}"><x-heroicon-o-x-mark class="size-4" aria-hidden="true" /></button>
    </div>
@endforeach
@if ($errors->any() && ! $messages)
    <div class="motion-in mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
        {{ __('Some fields need attention: :error', ['error' => $errors->first()]) }}@if ($errors->count() > 1) {{ trans_choice('(and :count more, highlighted below)|(and :count more, highlighted below)', $errors->count() - 1) }}@endif
    </div>
@endif
