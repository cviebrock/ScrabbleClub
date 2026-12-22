@php($name = $pending['list'])
<x-layouts.app title="Review word list">
    <div class="mx-auto max-w-xl">
        <x-page-header title="Review Word List" />

        <p class="mb-4 text-gray-700">
            <strong>{{ $pending['name'] }}</strong> is a valid word list file. If you continue,
            <strong>{{ $name }}</strong>
            {{ $summary['replacesExisting'] ? 'will be replaced with these words' : 'will be created' }} and will take
            effect on <strong>{{ \App\Support\DisplayDate::format($effective) }}</strong>.
        </p>

        <table class="mb-4 w-full max-w-md border border-gray-300 text-sm">
            <tbody class="divide-y divide-gray-200">
                <tr>
                    <th scope="row" class="bg-gray-50 px-3 py-2 text-left font-medium">Total words</th>
                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($summary['total']) }}</td>
                </tr>
                @if ($summary['baseline'])
                    <tr>
                        <th scope="row" class="bg-gray-50 px-3 py-2 text-left font-medium">New words added</th>
                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format($summary['added']) }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="bg-gray-50 px-3 py-2 text-left font-medium">Old words removed</th>
                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format($summary['removed']) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <p class="mb-4 text-sm text-gray-600">
            @if ($summary['baseline'])
                Added and removed words are compared with {{ $summary['baseline'] }}{{ $summary['replacesExisting'] ? ', the list being replaced' : ', the list in effect before it' }}.
            @else
                There is no other word list to compare with, so every word is new.
            @endif
            @if ($read['duplicates'] > 0)
                {{ number_format($read['duplicates']) }} repeated {{ \Illuminate\Support\Str::plural('line', $read['duplicates']) }} in the file {{ $read['duplicates'] === 1 ? 'was' : 'were' }} ignored.
            @endif
        </p>

        @if ($laterBingos > 0)
            <p class="mb-4 rounded border border-yellow-300 bg-yellow-50 px-3 py-2 text-sm text-yellow-900">
                {{ number_format($laterBingos) }} {{ \Illuminate\Support\Str::plural('bingo', $laterBingos) }} already
                entered on or after {{ \App\Support\DisplayDate::format($effective) }} keep their current valid or
                phoney marking. Bingos entered from now on are checked against the list in effect on their date.
            </p>
        @endif

        <div class="flex items-center gap-4">
            <form method="POST" action="{{ route('admin.word-lists.confirm', $token) }}">
                @csrf
                <x-form.button>Load Word List</x-form.button>
            </form>
            <form method="POST" action="{{ route('admin.word-lists.cancel', $token) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="cursor-pointer text-sky-700 hover:underline">Cancel</button>
            </form>
        </div>
    </div>
</x-layouts.app>
