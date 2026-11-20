import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

// Photo/video viewer shared by gallery, facility and event pages.
Alpine.data('lightbox', (items = []) => ({
    items,
    index: 0,
    open: false,
    startX: null,
    current() {
        return this.items[this.index] ?? {};
    },
    show(i) {
        this.index = i;
        this.open = true;
        document.body.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.closeBtn?.focus());
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
    },
    next() {
        if (this.open) this.index = (this.index + 1) % this.items.length;
    },
    prev() {
        if (this.open) this.index = (this.index - 1 + this.items.length) % this.items.length;
    },
    touchStart(e) {
        this.startX = e.changedTouches[0].clientX;
    },
    touchEnd(e) {
        const dx = e.changedTouches[0].clientX - (this.startX ?? 0);
        if (Math.abs(dx) > 50) dx < 0 ? this.next() : this.prev();
    },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
