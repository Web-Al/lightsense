<x-layouts.auth title="Log in" badge="Dashboard access" heading="Welcome back" accent="to LightSense"
    blurb="Log in to check room status, review energy use and manage schedules from one dashboard.">
    <h2 class="text-xl font-bold">Log in</h2>
    <p class="mt-1 text-xs text-stone-500">Welcome back. Enter your details to continue.</p>

    @if (session('status'))
        <div class="mt-4 rounded-md border border-brass/30 bg-brass/10 px-3 py-2 text-xs text-stone-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-auth-form="login" novalidate class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com"
                autocomplete="email" required autofocus
                @if ($errors->has('email')) aria-invalid="true" @endif
                @class(['field', 'border-ember-dark focus:border-ember-dark' => $errors->has('email')])>
            <p data-error-for="email" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('email')])>@error('email'){{ $message }}@enderror</p>
        </div>

        <x-password-input name="password" label="Password" minlength="8" autocomplete="current-password" />

        <div class="flex items-center justify-between text-xs">
            <label class="flex items-center gap-2 text-stone-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-3.5 rounded border-stone-300 accent-brass"> Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="font-semibold text-brass-dark hover:underline">Forgot password?</a>
        </div>

        <button class="btn btn-brass w-full">Log in</button>
    </form>

    <p class="mt-5 text-center text-xs text-stone-500">Don't have an account? <a href="{{ route('register') }}" class="font-semibold text-brass-dark">Register</a></p>
</x-layouts.auth>
