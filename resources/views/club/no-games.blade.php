<x-layouts.app title="Game Night Summary">
    <x-page-header :title="'Game Night Summary for ' . \Illuminate\Support\Carbon::parse($date)->format('d-M-Y')" />

    <p class="mb-6">There were no games on {{ \Illuminate\Support\Carbon::parse($date)->format('d-M-Y') }}.</p>

    <a href="{{ route('home') }}">← Back to the home page</a>
</x-layouts.app>
