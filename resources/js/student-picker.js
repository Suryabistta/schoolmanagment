// <x-admin.student-picker>: a searchable student combobox (WAI-ARIA combobox + listbox pattern).
// Results come from the admin's student search (JSON); the chosen id goes into a hidden input.

export function registerStudentPicker(Alpine) {
    Alpine.data('studentPicker', ({ url, id, value, required, messages }) => ({
        query: '',
        results: [],
        selected: null,
        open: false,
        active: -1,
        status: '',
        loading: false, // skeleton rows show while a search is on its way
        required,
        request: 0,

        init() {
            // Coming back to the form after a validation error: keep the chosen id, then fetch its name.
            if (value) {
                this.selected = { id: value, name: '…', admission_no: '', class: '' };
                this.fetchResults(`${url}&id=${encodeURIComponent(value)}`).then((rows) => {
                    if (rows === null) return; // offline: keep the id, the server checks it
                    this.selected = rows[0] ?? null;
                });
            }
            this.$watch('query', () => this.$refs.search?.setCustomValidity(''));
        },

        async search() {
            const term = this.query.trim();
            if (term.length < 2) {
                this.results = [];
                this.open = false;
                this.status = term.length ? messages.short : '';
                return;
            }
            this.loading = true;
            const rows = await this.fetchResults(`${url}&q=${encodeURIComponent(term)}`);
            if (rows === null) return;
            this.loading = false;
            this.results = rows;
            this.active = rows.length ? 0 : -1;
            this.open = rows.length > 0;
            this.status = rows.length ? messages.found.replace(':count', rows.length) : messages.none;
        },

        /** Latest request wins, so a slow answer to an older query never replaces a newer one. */
        async fetchResults(address) {
            const ticket = ++this.request;
            try {
                const response = await fetch(address, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!response.ok) throw new Error(String(response.status));
                const data = await response.json();
                return ticket === this.request ? data.results : null;
            } catch {
                if (ticket === this.request) {
                    this.status = messages.failed;
                    this.loading = false;
                }
                return null;
            }
        },

        move(step) {
            if (!this.results.length) return;
            this.open = true;
            this.active = (this.active + step + this.results.length) % this.results.length;
            document.getElementById(`${id}-opt-${this.active}`)?.scrollIntoView({ block: 'nearest' });
        },

        choose(index) {
            const student = this.results[index];
            if (!student) return;
            this.selected = student;
            this.close();
            this.status = `${messages.chosen} ${student.name}`;
        },

        clear() {
            this.selected = null;
            this.query = '';
            this.results = [];
            this.status = '';
            this.$nextTick(() => this.$refs.search?.focus());
        },

        close() {
            this.open = false;
            this.active = -1;
            // Typed something but picked nothing: say so when the form is sent.
            if (this.required && !this.selected && this.query.trim()) {
                this.$refs.search?.setCustomValidity(messages.choose);
            }
        },
    }));
}
