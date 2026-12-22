import './sortable-table';

// Charts are only loaded on pages that have one.
if (document.querySelector('[data-chart]')) {
    import('./charts');
}
