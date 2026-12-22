<x-layouts.app :title="$group->exists ? 'Edit group' : 'New group'">
    <div class="mx-auto max-w-md">
        <x-page-header :title="$group->exists ? 'Edit group' : 'New group'" />

        <form
            method="POST"
            action="{{ $group->exists ? route('admin.resource-groups.update', $group) : route('admin.resource-groups.store') }}"
            class="space-y-4"
        >
            @csrf
            @if ($group->exists)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Name" :value="$group->name" required />
            <x-form.checkbox
                name="is_private"
                label="Private (hidden from the public resources page)"
                :checked="$group->is_private"
            />

            <div class="flex items-center gap-4">
                <x-form.button>{{ $group->exists ? 'Save Group' : 'Add Group' }}</x-form.button>
                <a href="{{ route('admin.resource-groups.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
