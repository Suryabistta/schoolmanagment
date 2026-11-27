import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { registerDomHooks } from './dom-hooks';
import { registerCharts } from './charts';
import { registerStudentPicker } from './student-picker';
import { registerBsDate } from './bs-date';

// File attachments in the rich-text editor are disabled; images are managed via upload fields.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

// The rich-text editor (Trix) is downloaded only on pages that have one; <trix-editor> upgrades once it loads.
if (document.querySelector('trix-editor')) {
    import('trix');
}

// The page frame (components/admin/shell.blade.php): below 1024 px the sidebar is a drawer. Opening it moves
// focus into it (the page behind is inert); Esc, the backdrop or the close button shut it and focus returns
// to the menu button. Widening the window to desktop size closes it, so the page never stays inert.
Alpine.data('adminShell', () => ({
    sidebar: false,
    init() {
        const desktop = window.matchMedia('(min-width: 64rem)');
        desktop.addEventListener('change', (event) => { if (event.matches) this.sidebar = false; });
    },
    openSidebar() {
        this.sidebar = true;
        // After the drawer stops being invisible (visibility switches at the start of the transition).
        this.$nextTick(() => this.$refs.sidebarClose?.focus());
    },
    closeSidebar() {
        if (!this.sidebar) return;
        this.sidebar = false;
        this.$nextTick(() => this.$refs.menuButton?.focus());
    },
}));

// A sidebar group that folds away (config/navigation.php "collapsible"). The choice is remembered in this
// browser; storage can be unavailable (private mode, blocked), so every access is guarded.
Alpine.data('navGroup', (key, openByDefault, mustBeOpen) => ({
    open: openByDefault,
    init() {
        if (mustBeOpen) return; // the current page is in this group: always show it
        try {
            const saved = window.localStorage.getItem(key);
            if (saved !== null) this.open = saved === '1';
        } catch {
            // keep the default
        }
    },
    toggle() {
        this.open = !this.open;
        try {
            window.localStorage.setItem(key, this.open ? '1' : '0');
        } catch {
            // not remembered; still works for this page
        }
    },
}));

Alpine.plugin(collapse);
registerCharts(Alpine);
registerStudentPicker(Alpine);
registerBsDate(Alpine);
window.Alpine = Alpine;
Alpine.start();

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

// Stacked tables on phones: copy each column's header text onto its cells (and totals rows) as data-label.
function labelStackedTables(root = document) {
    root.querySelectorAll('.table-stack table').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr, tfoot tr').forEach((tr) => {
            let col = 0;
            [...tr.children].forEach((td) => {
                const label = heads[col];
                if (label && !td.hasAttribute('colspan')) td.dataset.label = label;
                col += Number(td.getAttribute('colspan') || 1);
            });
        });
    });
}
document.addEventListener('DOMContentLoaded', () => labelStackedTables());
