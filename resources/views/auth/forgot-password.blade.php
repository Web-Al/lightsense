<x-layouts.auth title="Forgot password" badge="Account recovery" heading="Reset your" accent="password"
    blurb="Enter your account email and we will send you a link to choose a new password.">
    <h2 class="text-xl font-bold">Forgot password</h2>
    <p class="mt-1 text-xs text-stone-500">Enter your email address to receive a password reset link.</p>

    @if (session('status'))
        <div class="mt-4 rounded-md border border-brass/30 bg-brass/10 px-3 py-2 text-xs text-stone-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('dev_reset_url'))
        <div class="mt-3 rounded-md border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs text-amber-950" role="note">
            <p class="font-semibold">Local mail preview mode (<code class="font-mono text-[11px]">MAIL_MAILER=log</code>)</p>
            <p class="mt-1 text-[11px] leading-relaxed text-amber-900/90">
                No SMTP server is configured yet, so emails are written to <code class="font-mono text-[10px]">storage/logs/laravel.log</code> instead of arriving in your inbox.
            </p>
            <a href="{{ session('dev_reset_url') }}"
                class="mt-2.5 inline-flex items-center gap-1.5 rounded-md bg-amber-900 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-amber-800 transition">
                Open reset password link
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-auth-form="forgot-password" novalidate class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com"
                autocomplete="email" required autofocus
                @if ($errors->has('email')) aria-invalid="true" @endif
                @class(['field', 'border-ember-dark focus:border-ember-dark' => $errors->has('email')])>
            <p data-error-for="email" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('email')])>@error('email'){{ $message }}@enderror</p>
        </div>

        <button class="btn btn-brass w-full">Send reset link</button>
    </form>

    <p class="mt-5 text-center text-xs text-stone-500">Remembered your password? <a href="{{ route('login') }}" class="font-semibold text-brass-dark">Back to log in</a></p>
</x-layouts.auth>
