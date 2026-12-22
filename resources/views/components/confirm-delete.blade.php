@props(['action', 'message', 'label' => 'Delete'])

{{-- A delete link that asks first. The dialog submits a DELETE request to `action`. --}}
<div x-data="{ open: false }" class="inline">
    <button type="button" @click="open = true" class="cursor-pointer text-red-700 hover:underline">{{ $label }}</button>

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
        @keydown.escape.window="open = false"
        role="dialog"
        aria-modal="true"
    >
        <div class="w-full max-w-sm rounded bg-white p-6 text-left shadow-xl" @click.outside="open = false">
            <p class="mb-5 text-gray-900">{{ $message }}</p>

            <form method="POST" action="{{ $action }}" class="flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    @click="open = false"
                    class="cursor-pointer rounded border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="cursor-pointer rounded bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                >
                    Delete
                </button>
            </form>
        </div>
    </div>
</div>
