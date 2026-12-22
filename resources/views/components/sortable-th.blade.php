@props(['sortable' => true, 'sorted' => null, 'pad' => 'px-3 py-2'])

{{-- A header cell for tables using the `sortableTable` Alpine data (resources/js/sortable-table.js).
     `sorted` is 'ascending' or 'descending' when the rows already arrive in that order. --}}
<th
    {{ $attributes->class(['border-b border-gray-300', $pad, 'sortable' => $sortable]) }}
    @if ($sortable && $sorted) aria-sort="{{ $sorted }}" @endif
    @if ($sortable) @click="sort($el.cellIndex)" @endif
>
    {{ $slot }}
</th>
