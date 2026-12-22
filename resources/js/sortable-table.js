/**
 * Click-to-sort tables: `<table x-data="sortableTable">` with `@click="sort($el.cellIndex)"` on
 * header cells. Only `<tbody data-sortable>` bodies are sorted. A cell's `data-sort` attribute
 * (when present) is used instead of its text, so dates and formatted numbers sort correctly.
 *
 * If the server already renders the rows in order, pass that order so the header shows it:
 * `x-data="sortableTable({ column: 4, descending: true })"`.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('sortableTable', (initial = {}) => ({
        column: initial.column ?? null,
        descending: initial.descending ?? false,

        // Reads the plain `initial` object, not reactive state: when a table arrives through
        // `x-html`, anything read here would become a dependency of the parent's x-html effect,
        // and sorting would re-render (and reset) the whole fragment.
        init() {
            if (initial.column != null) {
                this.markHeaders(initial.column, initial.descending ?? false);
            }
        },

        markHeaders(column, descending) {
            this.$root.querySelectorAll('th').forEach((th, i) => {
                th.setAttribute('aria-sort', i === column ? (descending ? 'descending' : 'ascending') : 'none');
            });
        },

        sort(index) {
            this.descending = this.column === index ? ! this.descending : false;
            this.column = index;

            const value = (row) => {
                const cell = row.cells[index];
                const raw = (cell.dataset.sort ?? cell.textContent).trim();
                const number = parseFloat(raw.replace(/[%,+]/g, ''));

                return { raw, number: Number.isNaN(number) || raw === '' ? null : number };
            };

            this.$root.querySelectorAll('tbody[data-sortable]').forEach((body) => {
                const rows = [...body.rows].sort((a, b) => {
                    const x = value(a);
                    const y = value(b);
                    const order = x.number !== null && y.number !== null
                        ? x.number - y.number
                        : x.raw.localeCompare(y.raw, undefined, { numeric: true });

                    return this.descending ? -order : order;
                });

                rows.forEach((row) => body.appendChild(row));
            });

            this.markHeaders(index, this.descending);
        },
    }));
});
