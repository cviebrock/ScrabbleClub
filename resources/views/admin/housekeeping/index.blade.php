<x-layouts.app title="Housekeeping">
    <x-page-header title="Housekeeping" />

    <div class="grid gap-8 md:grid-cols-2">
        <section>
            <h2 class="mb-2 text-xl font-semibold">Site Content</h2>
            <ul class="list-disc space-y-1 pl-6">
                @foreach ($pages as $page)
                    <li>
                        <a href="{{ route('admin.pages.edit', $page) }}">{{ match ($page->uri) { 'home' => 'Home Page', 'about' => 'About Page', default => 'Privacy Policy' } }}</a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section>
            <h2 class="mb-2 text-xl font-semibold">Word Lists</h2>
            <ul class="list-disc space-y-1 pl-6">
                <li><a href="{{ route('admin.word-lists.index') }}">Upload and Manage Word Lists</a></li>
            </ul>
        </section>

        <section>
            <h2 class="mb-2 text-xl font-semibold">Export</h2>
            <ul class="list-disc space-y-1 pl-6">
                <li>
                    <a href="{{ route('admin.housekeeping.bingos') }}">Export Full Bingo Listing (CSV)</a>
                    @if ($years->isNotEmpty())
                        <br
                        /><span class="text-sm text-gray-600"
                            >or just for
                            @foreach ($years as $year)
                                <a href="{{ route('admin.housekeeping.bingos', $year) }}">{{ $year }}</a>
                                @if (! $loop->last) , @endif
                            @endforeach
                        </span>
                    @endif
                </li>
            </ul>
        </section>
    </div>
</x-layouts.app>
