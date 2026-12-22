<x-layouts.app title="Choose a new password">
    <div class="mx-auto max-w-md">
        <x-page-header title="Choose a new password" />

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />

            <x-form.input
                name="email"
                label="Email address"
                type="email"
                :value="$email"
                autocomplete="username"
                required
            />
            <x-form.input
                name="password"
                label="New password"
                type="password"
                autocomplete="new-password"
                hint="At least 10 characters."
                required
            />
            <x-form.input
                name="password_confirmation"
                label="Confirm new password"
                type="password"
                autocomplete="new-password"
                required
            />

            <x-form.button>Reset Password</x-form.button>
        </form>
    </div>
</x-layouts.app>
