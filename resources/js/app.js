import './sortable-table';
import './player-picker';

// Charts are only loaded on pages that have one.
if (document.querySelector('[data-chart]')) {
    import('./charts');
}
