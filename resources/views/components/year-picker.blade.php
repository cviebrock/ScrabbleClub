@props(['year' => null, 'all' => true, 'label' => 'Show stats for', 'path' => null])

@php
    $years = range(config('scrabble.current_year'), config('scrabble.first_year'));
@endphp

<form method="GET" class="flex items-center justify-end gap-2 text-sm print:hidden">
    @foreach (request()->except(['year', 'page']) as $name => $value)
        @if (is_scalar($value))
            <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
        @endif
    @endforeach
    <label for="year" class="text-gray-600">{{ $label }}</label>
    {{-- With `path` the year goes in the URL (/club/2026) instead of the query string. --}}
    <select
        name="year"
        id="year"
        @if ($path)
            onchange="window.location = '{{ $path }}' + (this.value ? '/' + this.value : '')"
        @else
            onchange="this.form.submit()"
        @endif
        class="rounded border border-gray-300 px-2 py-1"
    >
        @if ($all)
            <option value="">All time</option>
        @endif
        @foreach ($years as $option)
            <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="rounded border border-gray-300 px-2 py-1">Show</button></noscript>
</form>
