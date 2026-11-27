// Behaviours that used to be inline event handlers (onchange=, onsubmit=, onclick=). The pages run under a
// strict script policy (script-src with a per-request nonce), which blocks inline handlers, so markup opts in
// with data attributes and these delegated listeners do the work:
//
//   <select data-auto-submit>            submits its form as soon as the choice changes (filter bars)
//   <select data-auto-submit data-clear-on-change="preset">   …after emptying the form's "preset" field
//   <form data-confirm="Delete this?">   asks before the form is sent; Cancel keeps the page as it is
//   <button data-confirm="…">            asks before the click goes through (a submit button, or an action button)
//   <button data-print>                  opens the print dialog
//   <button data-history-back>           goes back, or to the home page when there is no history
//   <select data-filter-options="#id">   shows only the target select's options whose data-class-id matches the
//                                        chosen option's data-class-id (homework: subjects of the chosen class)
//   <button data-timetable-copy-first-day>  copies day 1's subject, teacher and room to days 2–6 (timetable editor)
//
// Registered before the double-submit guard, so a cancelled confirmation never leaves buttons disabled.

export function registerDomHooks() {
    document.addEventListener('change', (event) => {
        const control = event.target;
        if (!(control instanceof Element)) return;

        if (control.matches('[data-auto-submit]') && control.form) {
            const clear = control.dataset.clearOnChange;
            if (clear && control.form.elements.namedItem(clear)) control.form.elements.namedItem(clear).value = '';
            control.form.submit();
            return;
        }

        if (control.matches('select[data-filter-options]')) {
            const target = document.querySelector(control.dataset.filterOptions);
            const classId = control.selectedOptions[0]?.dataset.classId;
            if (!target) return;
            [...target.options].forEach((option) => {
                if (!option.value) return;
                option.style.display = !classId || option.dataset.classId === classId ? '' : 'none';
            });
        }
    });

    // Forms: confirm when the form is about to be sent (submit button, Enter key, or requestSubmit()).
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    // Buttons and links: confirm before the click does anything (Enter in a field clicks the default button too).
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('button[data-confirm], a[data-confirm], input[data-confirm]') : null;
        if (trigger && !window.confirm(trigger.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        if (target.closest('[data-print]')) {
            window.print();
        } else if (target.closest('[data-history-back]')) {
            if (window.history.length > 1) window.history.back();
            else window.location.assign('/');
        } else if (target.closest('[data-timetable-copy-first-day]')) {
            copyFirstDayToWeek();
        }
    });
}

/** Timetable editor: day 1 (Sunday) → days 2–6, for every period on the page. */
function copyFirstDayToWeek() {
    const field = (name, day, period) => document.querySelector(`[data-field="${name}"][data-day="${day}"][data-period="${period}"]`);
    const periods = new Set([...document.querySelectorAll('[data-field][data-day="1"][data-period]')].map((el) => el.dataset.period));
    periods.forEach((period) => {
        const values = Object.fromEntries(['subject', 'teacher', 'room'].map((name) => [name, field(name, 1, period)?.value || '']));
        for (let day = 2; day <= 6; day++) {
            Object.entries(values).forEach(([name, value]) => {
                const el = field(name, day, period);
                if (el) el.value = value;
            });
        }
    });
}
