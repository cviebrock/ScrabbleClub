<x-layouts.app title="Your account">
    <div class="mx-auto max-w-md">
        <x-page-header title="Your account" />

        <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="name" label="Name" :value="$user->name" autocomplete="name" required />
            <x-form.input
                name="email"
                label="Email address"
                type="email"
                :value="$user->email"
                autocomplete="username"
                required
            />

            <fieldset class="space-y-4 border-t border-gray-300 pt-4">
                <legend class="text-sm font-semibold text-gray-700">Change password</legend>
                <p class="text-xs text-gray-500">Leave these blank to keep your current password.</p>

                <x-form.input
                    name="current_password"
                    label="Current password"
                    type="password"
                    autocomplete="current-password"
                />
                <x-form.input
                    name="password"
                    label="New password"
                    type="password"
                    autocomplete="new-password"
                    hint="At least 10 characters."
                />
                <x-form.input
                    name="password_confirmation"
                    label="Confirm new password"
                    type="password"
                    autocomplete="new-password"
                />
            </fieldset>

            <x-form.button>Save</x-form.button>
        </form>
    </div>
</x-layouts.app>
