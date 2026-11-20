@php
    $messages = array_filter(['success' => session('success'), 'error' => session('error')]);
@endphp
@foreach ($messages as $type => $message)
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity
         role="{{ $type === 'error' ? 'alert' : 'status' }}"
         @class([
             'mb-6 flex items-start justify-between gap-4 rounded-(--radius-control) border px-4 py-3 text-sm',
             'border-emerald-200 bg-emerald-50 text-emerald-900' => $type === 'success',
             'border-red-200 bg-red-50 text-red-900' => $type === 'error',
         ])>
        <span>{{ $message }}</span>
        <button type="button" @click="show = false" class="shrink-0 opacity-60 hover:opacity-100" aria-label="Dismiss"><x-heroicon-o-x-mark class="size-4" /></button>
    </div>
@endforeach
@if ($errors->any() && ! $messages)
    <div class="mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
        Some fields need attention. Check the highlighted fields below.
    </div>
@endif
