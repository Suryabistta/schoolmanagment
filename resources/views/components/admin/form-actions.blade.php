{{-- Sticky save bar. Put inside a <form x-data="{ saving: false }" @submit="saving = true">. Pass a translated submit label. --}}
@props(['cancel', 'submit' => null])
<div class="sticky bottom-0 -mx-4 mt-8 flex justify-end gap-3 border-t border-line bg-white/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-(--radius-card) sm:border">
    {{ $slot }}
    <a href="{{ $cancel }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    <button type="submit" class="btn btn-primary" :disabled="saving">
        <svg x-show="saving" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
        {{ $submit ?? __('Save') }}
    </button>
</div>
