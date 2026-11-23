import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import 'trix';
import { registerCharts } from './charts';

// File attachments in the rich-text editor are disabled; images are managed via upload fields.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

Alpine.plugin(collapse);
registerCharts(Alpine);
window.Alpine = Alpine;
Alpine.start();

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

// Stacked tables on phones: copy each column's header text onto its cells as data-label.
function labelStackedTables(root = document) {
    root.querySelectorAll('.table-stack table').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((tr) => {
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
