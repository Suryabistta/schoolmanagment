{{-- Delete with a confirmation dialog. Pass already-translated label / confirm / what, e.g. :what="__('this notice')". --}}
@props(['action', 'label' => null, 'confirm' => null, 'what' => null])
<div x-data="{ open: false }" x-id="['delete-title']" class="inline"
     x-effect="if (open) $nextTick(() => $refs.cancel?.focus())">
    <button type="button" x-ref="trigger" @click="open = true" aria-haspopup="dialog" {{ $attributes->merge(['class' => 'link-action text-red-700']) }}>{{ $label ?? __('Delete') }}</button>
    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity.duration.200ms class="dialog-backdrop" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }">
            <div x-show="open" x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                 role="alertdialog" aria-modal="true" :aria-labelledby="$id('delete-title')" @click.outside="open = false" class="dialog-panel">
                <h2 :id="$id('delete-title')" class="text-lg font-semibold text-ink">{{ __('Delete :what?', ['what' => $what ?? __('this item')]) }}</h2>
                <p class="mt-2 text-sm text-muted">{{ $confirm ?? __('This cannot be undone from the admin panel.') }}</p>
                <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-3">
                    @csrf
                    @method('DELETE')
                    <button type="button" x-ref="cancel" class="btn btn-secondary" @click="open = false; $refs.trigger.focus()">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('Delete') }}</button>
                </form>
            </div>
        </div>
    </template>
</div>
