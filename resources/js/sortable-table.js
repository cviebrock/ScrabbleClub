/**
 * Click-to-sort tables: `<table x-data="sortableTable">` with `@click="sort($el.cellIndex)"` on
 * header cells. Only `<tbody data-sortable>` bodies are sorted. A cell's `data-sort` attribute
 * (when present) is used instead of its text, so dates and formatted numbers sort correctly.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('sortableTable', () => ({
        column: null,
        descending: false,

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

            this.$root.querySelectorAll('th').forEach((th, i) => {
                th.setAttribute('aria-sort', i === index ? (this.descending ? 'descending' : 'ascending') : 'none');
            });
        },
    }));
});
