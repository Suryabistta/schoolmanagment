{{--
    The save bar at the bottom of every form: the primary action first, then Cancel, on the left under the
    fields; destructive or extra actions (the slot, e.g. x-admin.delete-button) sit at the far right. Sticks to
    the bottom of the window on long forms. Put inside a <form x-data="{ saving: false }" @submit="saving = true">.
    Pass a translated submit label; :disabled="true" keeps the button off (e.g. no SMS gateway yet).
--}}
@props(['cancel', 'submit' => null, 'disabled' => false])
<div class="form-actions">
    <button type="submit" class="btn btn-primary" @if ($disabled) disabled @else :disabled="saving" @endif>
        <svg x-show="saving" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
        {{ $submit ?? __('Save') }}
    </button>
    <a href="{{ $cancel }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
    @if ($slot->isNotEmpty())
        <div class="ml-auto flex items-center gap-3">{{ $slot }}</div>
    @endif
</div>
