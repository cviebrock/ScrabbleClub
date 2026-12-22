<x-layouts.app title="Game Night Summary">
    <x-page-header :title="'Game Night Summary for ' . \App\Support\DisplayDate::format($date)" />

    <p class="mb-6">There were no games on {{ \App\Support\DisplayDate::format($date) }}.</p>

    <a href="{{ route('home') }}">← Back to the home page</a>
</x-layouts.app>
