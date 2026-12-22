<x-layouts.app :title="$resource->exists ? 'Edit resource' : 'New resource'">
    <div class="mx-auto max-w-xl">
        <x-page-header :title="$resource->exists ? 'Edit resource' : 'New resource'" />

        <form
            method="POST"
            enctype="multipart/form-data"
            class="space-y-4"
            action="{{ $resource->exists ? route('admin.resources.update', $resource) : route('admin.resource-groups.resources.store', $resource->resource_group_id) }}"
        >
            @csrf
            @if ($resource->exists)
                @method('PUT')
                <x-form.select
                    name="resource_group_id"
                    label="Group"
                    :options="$groups"
                    :value="$resource->resource_group_id"
                />
            @else
                <p class="text-sm text-gray-600">Group: <strong>{{ $groups[$resource->resource_group_id] }}</strong></p>
            @endif

            <x-form.input name="title" label="Title" :value="$resource->title" required />
            <x-form.textarea name="description" label="Description" :value="$resource->description" hint="Optional." />

            <fieldset class="space-y-4 rounded border border-gray-200 p-4">
                <legend class="px-1 text-sm font-semibold text-gray-700">Link or file</legend>

                @if ($resource->exists && $resource->isFile())
                    <p class="text-sm text-gray-600">
                        Currently the file
                        <a href="{{ route('resources.download', $resource) }}">{{ $resource->fileName() }}</a>. Choose
                        another file or enter a URL to replace it, or leave both blank to keep it.
                    </p>
                @endif

                <x-form.input
                    name="url"
                    label="URL"
                    :value="$resource->isFile() ? null : $resource->url"
                    placeholder="https://"
                    hint="A link to another website."
                />

                <div class="space-y-1">
                    <label for="file" class="block text-sm font-medium text-gray-700">Or upload a file</label>
                    <input type="file" name="file" id="file" class="block w-full text-sm" />
                    <p class="text-xs text-gray-500">Up to 2 MB.</p>
                    @error('file')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <x-form.checkbox name="is_active" label="Active" :checked="$resource->is_active" />

            <div class="flex items-center gap-4">
                <x-form.button>{{ $resource->exists ? 'Save Resource' : 'Add Resource' }}</x-form.button>
                <a href="{{ route('admin.resource-groups.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
