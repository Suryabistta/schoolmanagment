{{-- Used inside an element with x-data="lightbox(items)". Items: {src, caption, embed?}. --}}
<template x-teleport="body">
    <div x-show="open" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="{{ __('Photo viewer') }}"
         class="fixed inset-0 z-50 flex flex-col bg-brand-900/95 text-white"
         @keydown.escape.window="close()" @keydown.arrow-right.window="next()" @keydown.arrow-left.window="prev()"
         @touchstart="touchStart($event)" @touchend="touchEnd($event)">
        <div class="flex items-center justify-between px-4 py-3 text-sm">
            <span x-text="(index + 1) + ' / ' + items.length"></span>
            <button type="button" @click="close()" x-ref="closeBtn" class="grid size-11 place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Close') }}">
                <x-heroicon-o-x-mark class="size-6" />
            </button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16" @click.self="close()">
            <template x-if="current().embed">
                <iframe :src="current().embed" class="aspect-video w-full max-w-5xl rounded" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen title="{{ __('Video') }}"></iframe>
            </template>
            <template x-if="!current().embed">
                <img :src="current().src" :alt="current().caption || ''" class="max-h-full max-w-full rounded object-contain">
            </template>
            <button type="button" x-show="items.length > 1" @click="prev()" class="absolute left-2 hidden size-12 place-items-center rounded-full bg-white/10 hover:bg-white/20 sm:grid" aria-label="{{ __('Previous') }}">
                <x-heroicon-o-chevron-left class="size-6" />
            </button>
            <button type="button" x-show="items.length > 1" @click="next()" class="absolute right-2 hidden size-12 place-items-center rounded-full bg-white/10 hover:bg-white/20 sm:grid" aria-label="{{ __('Next') }}">
                <x-heroicon-o-chevron-right class="size-6" />
            </button>
        </div>
        <p class="min-h-14 px-4 py-4 text-center text-sm text-white/85" x-text="current().caption || ''"></p>
    </div>
</template>
