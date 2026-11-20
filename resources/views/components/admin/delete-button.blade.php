{{-- Delete with a confirmation dialog. --}}
@props(['action', 'label' => 'Delete', 'confirm' => 'This cannot be undone from the admin panel.', 'what' => 'this item'])
<div x-data="{ open: false }" class="inline">
    <button type="button" @click="open = true" {{ $attributes->merge(['class' => 'text-sm font-medium text-red-700 hover:underline']) }}>{{ $label }}</button>
    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-brand-900/40 p-4" @keydown.escape.window="open = false">
            <div role="alertdialog" aria-modal="true" aria-labelledby="del-title" @click.outside="open = false" class="w-full max-w-sm rounded-(--radius-card) bg-white p-6 text-left shadow-xl">
                <h2 id="del-title" class="text-lg font-semibold text-ink">Delete {{ $what }}?</h2>
                <p class="mt-2 text-sm text-muted">{{ $confirm }}</p>
                <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-3">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn btn-secondary" @click="open = false">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </template>
</div>
