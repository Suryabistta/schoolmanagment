import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { registerDomHooks } from './dom-hooks';
import { registerCountUp, registerScrollReveal, registerSiteComponents } from './site-ui';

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

registerSiteComponents(Alpine);

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();

registerScrollReveal();
registerCountUp();

// Inline event handlers are blocked by the script policy: data-auto-submit, data-confirm, data-print … (see dom-hooks.js).
// Registered before the double-submit guard below, so a cancelled confirmation never disables the buttons.
registerDomHooks();

// Stop double submissions (e.g. paying a fee twice): disable the form's submit buttons after the
// first submit and show "Saving…". Opt out with data-allow-resubmit; GET forms are left alone.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.method.toLowerCase() === 'get' || form.hasAttribute('data-allow-resubmit')) return;
    if (form.dataset.submitting === '1') { event.preventDefault(); return; }
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((b) => {
        b.setAttribute('aria-busy', 'true');
        setTimeout(() => { b.disabled = true; }, 0); // after the browser has sent the clicked button's value
        if (b.tagName === 'BUTTON' && !b.querySelector('svg') && b.textContent.trim()) {
            b.dataset.label = b.textContent;
            b.textContent = document.documentElement.lang === 'ne' ? 'पठाउँदै…' : 'Saving…';
        }
    });
    // If the page stays (e.g. a file download), re-enable after a while.
    setTimeout(() => {
        form.dataset.submitting = '';
        form.querySelectorAll('[aria-busy="true"]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-busy'); if (b.dataset.label) b.textContent = b.dataset.label; });
    }, 8000);
}, true);
