// <x-admin.date-field>: pick a date in Bikram Sambat (or AD) and post the AD value the server expects.
// BS ⇄ AD uses the month lengths of the PHP conversion library (App\Support\NepaliDate::calendar()), printed
// once per page as <script type="application/json" id="bs-calendar">, so the browser and the server agree.
// Dates are handled as whole days since 1970-01-01 (UTC), which avoids time-zone and daylight-saving slips.

const DAY_MS = 86400000;
const MODE_KEY = 'admin-date-mode';
let table = null;

function load() {
    if (table) return table;
    const el = document.getElementById('bs-calendar');
    if (!el) return null;
    const data = JSON.parse(el.textContent);
    const [y, m, d] = data.anchor.split('-').map(Number);
    const starts = []; // day number of 1 Baisakh of each BS year in the library's table
    let day = Date.UTC(y, m - 1, d) / DAY_MS;
    for (const row of data.months) {
        starts.push(day);
        day += row.reduce((sum, length) => sum + length, 0);
    }
    // Offer only the AD days the server can also print in BS (NepaliDate::PICKER_MIN … PICKER_MAX).
    const t = { ...data, baseYear: data.firstYear, starts, minDay: Math.max(starts[0], isoToDay(data.min)), maxDay: Math.min(day - 1, isoToDay(data.max)) };
    t.firstYear = splitDay(t, t.minDay).year;
    t.lastYear = splitDay(t, t.maxDay).year;
    table = t;
    return table;
}

/** Day number → BS { year, month, day } using the table (no range check). */
function splitDay(t, n) {
    let i = t.starts.length - 1;
    while (i > 0 && t.starts[i] > n) i--;
    let rest = n - t.starts[i];
    const row = t.months[i];
    let month = 0;
    while (month < 11 && rest >= row[month]) rest -= row[month++];
    return { year: t.baseYear + i, month: month + 1, day: rest + 1 };
}

const pad = (n) => String(n).padStart(2, '0');
const toLatinDigits = (text) => String(text).replace(/[०-९]/g, (c) => String(c.charCodeAt(0) - 0x0966));

export function daysInBsMonth(year, month) {
    const t = load();
    return t?.months[year - t.baseYear]?.[month - 1] ?? 0;
}

/** BS year/month/day → day number, or null if it is not a date the picker offers. */
export function bsToDay(year, month, day) {
    const t = load();
    const row = t?.months[year - t.baseYear];
    if (!row || month < 1 || month > 12 || day < 1 || day > row[month - 1]) return null;
    let n = t.starts[year - t.baseYear];
    for (let i = 0; i < month - 1; i++) n += row[i];
    n += day - 1;
    return n >= t.minDay && n <= t.maxDay ? n : null;
}

/** Day number → { year, month, day } in BS, or null outside the range the picker offers. */
export function dayToBs(n) {
    const t = load();
    if (!t || n === null || n < t.minDay || n > t.maxDay) return null;
    return splitDay(t, n);
}

export function dayToIso(n) {
    const date = new Date(n * DAY_MS);
    return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
}

export function isoToDay(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || '');
    if (!m) return null;
    const n = Date.UTC(+m[1], +m[2] - 1, +m[3]) / DAY_MS;
    return dayToIso(n) === m[0] ? n : null; // rejects 2026-02-31
}

/** "2083-8-1", "२०८३/०८/०१" or "2083.08.01" → day number, or null. */
export function parseBs(text) {
    const m = /^\s*(\d{4})[-/. ](\d{1,2})[-/. ](\d{1,2})\s*$/.exec(toLatinDigits(text));
    return m ? bsToDay(+m[1], +m[2], +m[3]) : null;
}

function todayDay() {
    const now = new Date();
    return Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()) / DAY_MS;
}

function readMode(fallback) {
    try {
        const saved = window.localStorage.getItem(MODE_KEY);
        return saved === 'ad' || saved === 'bs' ? saved : fallback;
    } catch {
        return fallback;
    }
}

export function registerBsDate(Alpine) {
    Alpine.data('bsDate', ({ ad, time, withTime, required, submit, mode, posts }) => ({
        day: isoToDay(ad),
        time: time || '',
        withTime,
        required,
        mode: readMode(mode),
        text: '',
        error: '',
        open: false,
        popStyle: '',
        reposition: null,
        viewYear: 0,
        viewMonth: 0,
        focusDay: null,
        t: load(),

        init() {
            this.text = this.bsIso(this.day);
            const now = dayToBs(this.day ?? todayDay()) ?? { year: this.t?.firstYear ?? 2080, month: 1 };
            this.viewYear = now.year;
            this.viewMonth = now.month;
            this.$watch('text', () => this.$refs.text?.setCustomValidity(''));
        },

        /** What the form posts: AD "Y-m-d", or "Y-m-d\TH:i" like <input type="datetime-local">, or BS "Y-m-d" (posts: 'bs'). */
        get value() {
            if (this.day === null) return '';
            if (posts === 'bs') return this.bsIso(this.day);
            return this.withTime ? `${dayToIso(this.day)}T${this.time || '00:00'}` : dayToIso(this.day);
        },

        get adIso() {
            return this.day === null ? '' : dayToIso(this.day);
        },

        set adIso(iso) {
            this.day = isoToDay(iso);
            this.text = this.bsIso(this.day);
            this.error = '';
        },

        digits(n) {
            const text = String(n);
            return this.t?.i18n.devanagari ? text.replace(/[0-9]/g, (c) => '०१२३४५६७८९'[c]) : text;
        },

        bsIso(n) {
            const bs = dayToBs(n);
            return bs ? `${bs.year}-${pad(bs.month)}-${pad(bs.day)}` : '';
        },

        bsLabel(n) {
            const bs = dayToBs(n);
            return bs ? `${this.digits(bs.day)} ${this.t.i18n.bsMonths[bs.month - 1]} ${this.digits(bs.year)} ${this.t.i18n.bs}` : '';
        },

        adLabel(n) {
            const date = new Date(n * DAY_MS);
            return `${this.digits(date.getUTCDate())} ${this.t.i18n.adMonths[date.getUTCMonth()]} ${this.digits(date.getUTCFullYear())} ${this.t.i18n.ad}`;
        },

        /** The other calendar's date under the field: "= Friday, 27 Nov 2026 AD". */
        get hint() {
            if (this.error) return this.error;
            if (this.day === null) return '';
            const weekday = this.t.i18n.weekdays[new Date(this.day * DAY_MS).getUTCDay()];
            return `= ${weekday}, ${this.mode === 'bs' ? this.adLabel(this.day) : this.bsLabel(this.day)}`;
        },

        /** The BS text box: accept the date when it is complete and valid; explain otherwise. */
        typed(final = false) {
            const text = this.text.trim();
            if (text === '') {
                this.day = null;
                this.error = '';
                return;
            }
            const n = parseBs(text);
            if (n !== null) {
                this.day = n;
                this.error = '';
                const bs = dayToBs(n);
                this.viewYear = bs.year;
                this.viewMonth = bs.month;
                if (final) this.text = this.bsIso(n);
                return;
            }
            if (!final) return; // still typing
            this.day = null;
            this.error = this.t.i18n.invalid;
            this.$refs.text?.setCustomValidity(this.t.i18n.invalid);
        },

        setMode(mode) {
            this.mode = mode;
            this.error = '';
            this.$refs.text?.setCustomValidity('');
            try {
                window.localStorage.setItem(MODE_KEY, mode);
            } catch {
                // not remembered; still works on this page
            }
            window.dispatchEvent(new CustomEvent('admin-date-mode', { detail: mode }));
        },

        // Calendar popover ------------------------------------------------------------------------

        get monthDays() {
            return daysInBsMonth(this.viewYear, this.viewMonth);
        },

        /** Weeks of the shown BS month, Sunday first; null cells pad the first and last week. */
        get weeks() {
            const first = bsToDay(this.viewYear, this.viewMonth, 1);
            if (first === null) return [];
            const cells = Array(new Date(first * DAY_MS).getUTCDay()).fill(null);
            for (let d = 0; d < this.monthDays; d++) cells.push(first + d);
            while (cells.length % 7) cells.push(null);
            const weeks = [];
            for (let i = 0; i < cells.length; i += 7) weeks.push(cells.slice(i, i + 7));
            return weeks;
        },

        get years() {
            if (!this.t) return [];
            return Array.from({ length: this.t.lastYear - this.t.firstYear + 1 }, (_, i) => this.t.firstYear + i);
        },

        cellLabel(n) {
            return `${this.bsLabel(n)} (${this.adLabel(n)})`;
        },

        adDayOf(n) {
            return this.digits(new Date(n * DAY_MS).getUTCDate());
        },

        bsDayOf(n) {
            return this.digits(dayToBs(n).day);
        },

        isToday(n) {
            return n === todayDay();
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            if (!this.t) return;
            const start = this.day ?? todayDay();
            const bs = dayToBs(start) ?? { year: this.viewYear, month: this.viewMonth };
            this.viewYear = bs.year;
            this.viewMonth = bs.month;
            this.focusDay = dayToBs(start) ? start : bsToDay(bs.year, bs.month, 1);
            this.place();
            this.open = true;
            // Fixed position, so a scrolling table or card never clips the calendar; follow the field when the page scrolls.
            this.reposition = () => this.place();
            window.addEventListener('scroll', this.reposition, true);
            window.addEventListener('resize', this.reposition);
            this.$nextTick(() => {
                this.place();
                this.focusCell();
            });
        },

        /** Below the field (above it when there is no room), kept inside the window. */
        place() {
            const anchor = this.$refs.anchor?.getBoundingClientRect();
            const pop = this.$refs.popover;
            if (!anchor || !pop) return;
            const width = pop.offsetWidth || 288; // before the first paint: the w-72 box and about six weeks of days
            const height = pop.offsetHeight || 340;
            const left = Math.max(8, Math.min(anchor.left, window.innerWidth - width - 8));
            const below = anchor.bottom + 4;
            const top = below + height > window.innerHeight - 8 && anchor.top - height - 4 > 8 ? anchor.top - height - 4 : below;
            this.popStyle = `top: ${Math.round(top)}px; left: ${Math.round(left)}px`;
        },

        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            window.removeEventListener('scroll', this.reposition, true);
            window.removeEventListener('resize', this.reposition);
            if (returnFocus) this.$nextTick(() => this.$refs.trigger?.focus());
        },

        focusCell() {
            this.$nextTick(() => this.$refs.popover?.querySelector(`[data-day="${this.focusDay}"]`)?.focus());
        },

        shiftMonth(step) {
            let month = this.viewMonth + step;
            let year = this.viewYear;
            if (month < 1) { month = 12; year--; }
            if (month > 12) { month = 1; year++; }
            if (year < this.t.firstYear || year > this.t.lastYear) return;
            const keepDay = dayToBs(this.focusDay)?.day ?? 1;
            this.viewYear = year;
            this.viewMonth = month;
            this.focusDay = bsToDay(year, month, Math.min(keepDay, daysInBsMonth(year, month)));
        },

        /** The month/year selects in the popover header. */
        jump() {
            this.viewYear = Number(this.viewYear);
            this.viewMonth = Number(this.viewMonth);
            const keepDay = dayToBs(this.focusDay)?.day ?? 1;
            this.focusDay = bsToDay(this.viewYear, this.viewMonth, Math.min(keepDay, this.monthDays));
        },

        /** Arrow keys move by day and week, Page Up/Down by month, Home/End to the week's ends. */
        keydown(event) {
            const moves = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            let next = null;
            if (event.key in moves) next = this.focusDay + moves[event.key];
            else if (event.key === 'Home') next = this.focusDay - new Date(this.focusDay * DAY_MS).getUTCDay();
            else if (event.key === 'End') next = this.focusDay + 6 - new Date(this.focusDay * DAY_MS).getUTCDay();
            else if (event.key === 'PageUp' || event.key === 'PageDown') {
                event.preventDefault();
                this.shiftMonth(event.key === 'PageUp' ? -1 : 1);
                this.focusCell();
                return;
            } else return;
            event.preventDefault();
            const bs = dayToBs(next);
            if (!bs) return;
            this.focusDay = next;
            this.viewYear = bs.year;
            this.viewMonth = bs.month;
            this.focusCell();
        },

        pick(n) {
            this.day = n;
            this.text = this.bsIso(n);
            this.error = '';
            this.$refs.text?.setCustomValidity('');
            this.close();
            this.changed();
        },

        pickToday() {
            this.pick(todayDay());
        },

        clear() {
            this.day = null;
            this.text = '';
            this.error = '';
            this.close();
            this.changed();
        },

        /** Filter bars (cash book, attendance day) reload as soon as a date is chosen. */
        changed() {
            this.$dispatch('date-change', { value: this.value });
            if (submit && this.day !== null) this.$nextTick(() => this.$root.closest('form')?.requestSubmit());
        },
    }));
}
