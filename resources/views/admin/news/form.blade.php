<x-layouts.app :title="$news->exists ? 'Edit news item' : 'New news item'">
    <x-page-header :title="$news->exists ? 'Edit news item' : 'New news item'" />

    <form
        method="POST"
        action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}"
        class="space-y-4"
    >
        @csrf
        @if ($news->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.select name="author_id" label="Author" :options="$authors" :value="$news->author_id" />
            <x-form.input name="date" label="Date" type="date" :value="$news->date?->toDateString()" required />
        </div>

        <x-form.input name="title" label="Title" :value="$news->title" required />

        <livewire:markdown-editor
            name="body"
            label="Body"
            :body="old('body', $news->body ?? '')"
            :error="$errors->first('body')"
        />

        <x-form.checkbox name="is_active" label="Published" :checked="$news->is_active" />

        <div class="flex items-center gap-4">
            <x-form.button>{{ $news->exists ? 'Save News Item' : 'Add News Item' }}</x-form.button>
            <a href="{{ route('admin.news.index') }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>
