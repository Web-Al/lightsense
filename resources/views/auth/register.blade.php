<x-layouts.auth title="Create account" badge="New account" heading="Start automating" accent="your lights"
    blurb="Register to connect your devices and manage your lighting from any browser.">
    <h2 class="text-xl font-bold">Create your account</h2>
    <p class="mt-1 text-xs text-stone-500">Fill in your details to get started.</p>

    <form method="POST" action="{{ route('register') }}" data-auth-form="register" novalidate class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="name" class="label">Username</label>
            <input id="name" name="name" value="{{ old('name') }}" placeholder="Your username"
                autocomplete="username" minlength="3" maxlength="20" required autofocus
                @if ($errors->has('name')) aria-invalid="true" @endif
                @class(['field', 'border-ember-dark focus:border-ember-dark' => $errors->has('name')])>
            <p data-error-for="name" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('name')])>@error('name'){{ $message }}@enderror</p>
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com"
                autocomplete="email" required
                @if ($errors->has('email')) aria-invalid="true" @endif
                @class(['field', 'border-ember-dark focus:border-ember-dark' => $errors->has('email')])>
            <p data-error-for="email" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('email')])>@error('email'){{ $message }}@enderror</p>
        </div>

        <x-password-input name="password" label="Password" placeholder="min. 8 characters" minlength="8" autocomplete="new-password" hint="Use at least 8 characters with 1 uppercase (A-Z), 1 lowercase (a-z), 1 number (0-9), and 1 special character (@$!%*?&)." />
        <x-password-input name="password_confirmation" label="Confirm password" placeholder="repeat password" minlength="8" autocomplete="new-password" />

        <div>
            <label class="flex items-start gap-2 text-xs text-stone-600">
                <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 size-3.5 rounded accent-brass">
                <span>I agree to the <a href="#" class="font-semibold text-brass-dark underline">Terms of Service</a> and <a href="#" class="font-semibold text-brass-dark underline">Privacy Policy</a>.</span>
            </label>
            <p data-error-for="terms" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('terms')])>@error('terms'){{ $message }}@enderror</p>
        </div>

        <button class="btn btn-brass w-full">Create account</button>
    </form>

    <p class="mt-5 text-center text-xs text-stone-500">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brass-dark">Log in</a></p>
</x-layouts.auth>
