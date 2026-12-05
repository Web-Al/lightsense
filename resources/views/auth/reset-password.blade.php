<x-layouts.auth title="Reset password" badge="Account recovery" heading="Choose a new" accent="password"
    blurb="Create a strong new password to secure your LightSense account.">
    <h2 class="text-xl font-bold">Reset password</h2>
    <p class="mt-1 text-xs text-stone-500">Enter your email and your new password below.</p>

    <form method="POST" action="{{ route('password.update') }}" data-auth-form="reset-password" novalidate class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" placeholder="you@example.com"
                autocomplete="email" required
                @if ($errors->has('email')) aria-invalid="true" @endif
                @class(['field', 'border-ember-dark focus:border-ember-dark' => $errors->has('email')])>
            <p data-error-for="email" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('email')])>@error('email'){{ $message }}@enderror</p>
        </div>

        <x-password-input name="password" label="New password" placeholder="min. 8 characters" minlength="8" autocomplete="new-password" hint="Use at least 8 characters with 1 uppercase (A-Z), 1 lowercase (a-z), 1 number (0-9), and 1 special character (@$!%*?&)." />
        <x-password-input name="password_confirmation" label="Confirm new password" placeholder="repeat password" minlength="8" autocomplete="new-password" />

        <button class="btn btn-brass w-full">Reset password</button>
    </form>

    <p class="mt-5 text-center text-xs text-stone-500"><a href="{{ route('login') }}" class="font-semibold text-brass-dark">Back to log in</a></p>
</x-layouts.auth>
