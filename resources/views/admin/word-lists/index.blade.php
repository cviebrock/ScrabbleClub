<x-layouts.app title="Word lists">
    <x-page-header title="Word Lists" />

    <table class="mb-10 w-full border border-gray-300 text-sm">
        <thead class="bg-gray-100 text-left text-xs uppercase tracking-wide text-gray-600">
            <tr>
                <th class="border-b border-gray-300 px-3 py-2">Word List</th>
                <th class="border-b border-gray-300 px-3 py-2">Takes Effect</th>
                <th class="border-b border-gray-300 px-3 py-2 text-right">Words</th>
            </tr>
        </thead>
        <tbody>
            @php($current = $lists->first(fn ($list) => $list->effective_date !== null && $list->effective_date->lte(today())))
            @foreach ($lists as $list)
                <tr class="odd:bg-white even:bg-gray-50">
                    <td class="px-3 py-1 font-medium">{{ mb_strtoupper($list->id) }} @if ($current?->is($list))<span class="ml-1 rounded bg-green-100 px-1.5 py-0.5 text-xs font-normal text-green-800">in effect now</span>@endif</td>
                    <td class="px-3 py-1">{{ $list->effective_date?->format('d-M-Y') ?? 'Not set' }}@if ($list->effective_date?->isFuture()) <span class="text-gray-500">(upcoming)</span>@endif</td>
                    <td class="px-3 py-1 text-right tabular-nums">{{ number_format($list->words_count) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mx-auto max-w-xl">
        <h2 class="mb-2 text-xl font-semibold">Add a Word List</h2>
        <p class="mb-4 text-sm text-gray-600">
            Upload the complete dictionary as a .txt file with one word per line (letters only, any case). You will see a summary of what will change before anything is saved.
            Use the name of an existing list to replace its words.
        </p>

        <form method="POST" action="{{ route('admin.word-lists.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <x-form.input name="list" label="Word list name" placeholder="wow28" hint="Lower-case letters and numbers, for example wow28." required />
            <x-form.input name="effective_date" label="Takes effect on" type="date" hint="Bingos on or after this date are checked against this list." required />

            <div class="space-y-1">
                <label for="file" class="block text-sm font-medium text-gray-700">Word list file (.txt)</label>
                <input type="file" name="file" id="file" accept=".txt,text/plain" required class="block w-full text-sm">
                @error('file')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-form.button>Check File</x-form.button>
        </form>
    </div>
</x-layouts.app>
