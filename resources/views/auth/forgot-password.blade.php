<x-layouts.app title="Forgot your password?">
    <div class="mx-auto max-w-md">
        <x-page-header title="Forgot your password?" />

        <p class="mb-4 text-sm text-gray-600">
            Enter your email address and we'll send you a link to choose a new password.
        </p>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <x-form.input name="email" label="Email address" type="email" autocomplete="username" required autofocus />

            <div class="flex items-center justify-between">
                <x-form.button>Email Reset Link</x-form.button>
                <a href="{{ route('login') }}" class="text-sm">Back to log in</a>
            </div>
        </form>
    </div>
</x-layouts.app>
