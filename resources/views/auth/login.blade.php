<x-layouts.app title="Log in">
    <div class="mx-auto max-w-md">
        <x-page-header title="Log in" />

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <x-form.input name="email" label="Email address" type="email" autocomplete="username" required autofocus />
            <x-form.input name="password" label="Password" type="password" autocomplete="current-password" required />
            <x-form.checkbox name="remember" label="Keep me logged in" />

            <div class="flex items-center justify-between">
                <x-form.button>Log in</x-form.button>
                <a href="{{ route('password.request') }}" class="text-sm">Forgot your password?</a>
            </div>
        </form>
    </div>
</x-layouts.app>
