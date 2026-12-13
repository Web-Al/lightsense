<x-layouts.auth title="Create account" badge="New account" heading="Start automating" accent="your lights"
    blurb="Register to connect your devices and manage your lighting from any browser.">
    @php
        $initialVerified = !empty($verifiedEmail);
        $initialPending = !$initialVerified && !empty($pendingEmail);
        $emailValue = old('email', $verifiedEmail ?? $pendingEmail ?? '');
        $initialCooldown = (int) ($cooldownRemaining ?? 0);
    @endphp

    <h2 class="text-xl font-bold">Create your account</h2>
    <p class="mt-1 text-xs text-stone-500">Fill in your details and verify your email to get started.</p>

    <form method="POST" action="{{ route('register') }}" data-auth-form="register"
        data-email-verified="{{ $initialVerified ? 'true' : 'false' }}"
        data-send-otp-url="{{ route('register.otp.send') }}"
        data-verify-otp-url="{{ route('register.otp.verify') }}"
        data-reset-otp-url="{{ route('register.otp.reset') }}"
        data-initial-cooldown="{{ $initialCooldown }}"
        novalidate class="mt-6 space-y-4">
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
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="email" class="label !mb-0">Email</label>
                <div id="email-verified-badge" @class(['inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200', 'hidden' => !$initialVerified])>
                    <svg class="size-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>Verified</span>
                </div>
            </div>

            <div class="flex gap-2">
                <input id="email" name="email" type="email" value="{{ $emailValue }}" placeholder="you@example.com"
                    autocomplete="email" required
                    @if ($initialVerified) readonly @endif
                    @if ($errors->has('email')) aria-invalid="true" @endif
                    @class([
                        'field flex-1 transition',
                        'border-ember-dark focus:border-ember-dark' => $errors->has('email'),
                        'bg-stone-50 text-stone-600' => $initialVerified,
                    ])>

                <button type="button" id="send-otp-btn"
                    @class([
                        'btn btn-outline shrink-0 whitespace-nowrap !border-stone-300 !text-stone-800 hover:!bg-stone-100 !text-xs !px-3 !py-2',
                        'hidden' => $initialVerified,
                    ])>
                    {{ $initialPending ? 'Resend OTP' : 'Send OTP' }}
                </button>

                <button type="button" id="change-email-btn"
                    @class([
                        'shrink-0 self-center text-xs font-semibold text-brass-dark hover:underline px-1',
                        'hidden' => !$initialVerified,
                    ])>
                    Change
                </button>
            </div>

            <p data-error-for="email" @class(['mt-1 text-xs text-ember-dark', 'hidden' => !$errors->has('email')])>@error('email'){{ $message }}@enderror</p>

            {{-- Inline OTP verification panel --}}
            <div id="otp-panel" @class([
                'mt-3 rounded-lg border border-stone-200 bg-stone-50/90 p-3 transition-all',
                'hidden' => !$initialPending,
            ])>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="otp" class="text-[11px] font-semibold text-stone-700">Enter 6-digit verification code</label>
                    <span id="otp-timer-note" class="text-[10px] font-mono text-stone-500">Expires in 10 min</span>
                </div>
                <div class="flex gap-2">
                    <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]*"
                        maxlength="6" autocomplete="one-time-code" placeholder="000000"
                        class="field flex-1 text-center font-mono text-base font-bold tracking-[0.3em] placeholder:font-normal placeholder:tracking-[0.2em]">
                    <button type="button" id="verify-otp-btn"
                        class="btn btn-brass shrink-0 whitespace-nowrap !text-xs !px-4 !py-2">
                        Verify
                    </button>
                </div>
                <p id="otp-status" class="mt-1.5 text-[11px] text-stone-500">
                    @if ($initialPending)
                        We sent a 6-digit code to <span class="font-semibold text-stone-700">{{ $pendingEmail }}</span>.
                    @endif
                </p>
                <p id="otp-error" class="mt-1 text-xs text-ember-dark hidden"></p>
            </div>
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

        <button type="submit" id="register-submit-btn" class="btn btn-brass w-full">Create account</button>
    </form>

    <p class="mt-5 text-center text-xs text-stone-500">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brass-dark">Log in</a></p>

    <script>
    (() => {
        const form = document.querySelector('[data-auth-form="register"]');
        if (!form) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]')?.value || '';
        const emailInput = document.getElementById('email');
        const emailError = form.querySelector('[data-error-for="email"]');
        const sendBtn = document.getElementById('send-otp-btn');
        const changeBtn = document.getElementById('change-email-btn');
        const verifiedBadge = document.getElementById('email-verified-badge');
        const otpPanel = document.getElementById('otp-panel');
        const otpInput = document.getElementById('otp');
        const verifyBtn = document.getElementById('verify-otp-btn');
        const otpStatus = document.getElementById('otp-status');
        const otpError = document.getElementById('otp-error');

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        let cooldownTimer = null;
        let cooldownSeconds = Number(form.dataset.initialCooldown || 0);

        const setEmailError = (message) => {
            if (!emailError) return;
            emailError.textContent = message || '';
            emailError.classList.toggle('hidden', !message);
            emailInput.classList.toggle('border-ember-dark', Boolean(message));
            emailInput.classList.toggle('focus:border-ember-dark', Boolean(message));
            if (message) emailInput.setAttribute('aria-invalid', 'true');
            else emailInput.removeAttribute('aria-invalid');
        };

        const setOtpError = (message) => {
            if (!otpError) return;
            otpError.textContent = message || '';
            otpError.classList.toggle('hidden', !message);
            otpInput.classList.toggle('border-ember-dark', Boolean(message));
            otpInput.classList.toggle('focus:border-ember-dark', Boolean(message));
        };

        const stopCooldown = () => {
            if (cooldownTimer) {
                clearInterval(cooldownTimer);
                cooldownTimer = null;
            }
        };

        const startCooldown = (seconds) => {
            stopCooldown();
            cooldownSeconds = Math.max(0, Number(seconds) || 0);

            const render = () => {
                if (cooldownSeconds <= 0) {
                    stopCooldown();
                    sendBtn.disabled = false;
                    sendBtn.textContent = otpPanel.classList.contains('hidden') ? 'Send OTP' : 'Resend OTP';
                    return;
                }
                sendBtn.disabled = true;
                sendBtn.textContent = `Resend (${cooldownSeconds}s)`;
            };

            render();
            if (cooldownSeconds > 0) {
                cooldownTimer = setInterval(() => {
                    cooldownSeconds -= 1;
                    render();
                }, 1000);
            }
        };

        const setVerifiedUI = (verified) => {
            form.dataset.emailVerified = verified ? 'true' : 'false';
            emailInput.readOnly = verified;
            emailInput.classList.toggle('bg-stone-50', verified);
            emailInput.classList.toggle('text-stone-600', verified);
            verifiedBadge.classList.toggle('hidden', !verified);
            sendBtn.classList.toggle('hidden', verified);
            changeBtn.classList.toggle('hidden', !verified);
            if (verified) {
                stopCooldown();
                otpPanel.classList.add('hidden');
                otpInput.value = '';
                setOtpError('');
                setEmailError('');
            }
        };

        if (cooldownSeconds > 0 && form.dataset.emailVerified !== 'true') {
            startCooldown(cooldownSeconds);
        }

        // Only allow digits in the OTP field and allow pressing Enter to verify
        otpInput.addEventListener('input', () => {
            otpInput.value = otpInput.value.replace(/\D/g, '').slice(0, 6);
            if (!otpError.classList.contains('hidden')) setOtpError('');
        });

        otpInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                verifyBtn.click();
            }
        });

        // If the user changes their email while an OTP was pending, reset the OTP panel
        emailInput.addEventListener('input', () => {
            if (form.dataset.emailVerified !== 'true' && !otpPanel.classList.contains('hidden')) {
                setOtpError('');
            }
        });

        sendBtn.addEventListener('click', async () => {
            const email = emailInput.value.trim();
            setEmailError('');
            setOtpError('');

            if (!email) {
                setEmailError('Please enter your email address first.');
                emailInput.focus();
                return;
            }
            if (!emailPattern.test(email)) {
                setEmailError('Please enter a valid email address.');
                emailInput.focus();
                return;
            }

            const originalText = sendBtn.textContent;
            sendBtn.disabled = true;
            sendBtn.textContent = 'Sending...';

            try {
                const res = await fetch(form.dataset.sendOtpUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ email }),
                });

                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const msg = data?.errors?.email?.[0] || data?.message || 'Could not send verification code. Try again.';
                    if (res.status === 429 && data.retry_after) {
                        startCooldown(data.retry_after);
                    } else {
                        sendBtn.disabled = false;
                        sendBtn.textContent = originalText;
                    }
                    setEmailError(msg);
                    return;
                }

                otpPanel.classList.remove('hidden');
                otpStatus.innerHTML = '';
                otpStatus.append('We sent a 6-digit code to ');
                const strong = document.createElement('span');
                strong.className = 'font-semibold text-stone-700';
                strong.textContent = data.email || email;
                otpStatus.append(strong, '.');

                otpInput.value = '';
                otpInput.focus();
                startCooldown(data.cooldown || 60);
            } catch {
                sendBtn.disabled = false;
                sendBtn.textContent = originalText;
                setEmailError('Network error while sending OTP. Please try again.');
            }
        });

        verifyBtn.addEventListener('click', async () => {
            const email = emailInput.value.trim();
            const otp = otpInput.value.trim();
            setOtpError('');

            if (otp.length !== 6) {
                setOtpError('Please enter the 6-digit verification code.');
                otpInput.focus();
                return;
            }

            verifyBtn.disabled = true;
            verifyBtn.textContent = 'Verifying...';

            try {
                const res = await fetch(form.dataset.verifyOtpUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ email, otp }),
                });

                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const msg = data?.errors?.otp?.[0] || data?.errors?.email?.[0] || data?.message || 'Invalid verification code.';
                    setOtpError(msg);
                    otpInput.focus();
                    return;
                }

                setVerifiedUI(true);
            } catch {
                setOtpError('Network error while verifying code. Please try again.');
            } finally {
                verifyBtn.disabled = false;
                verifyBtn.textContent = 'Verify';
            }
        });

        changeBtn.addEventListener('click', async () => {
            changeBtn.disabled = true;
            try {
                await fetch(form.dataset.resetOtpUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                });
            } catch {
                // ignore network issue on reset
            } finally {
                changeBtn.disabled = false;
                setVerifiedUI(false);
                sendBtn.disabled = false;
                sendBtn.textContent = 'Send OTP';
                emailInput.focus();
                emailInput.select();
            }
        });
    })();
    </script>
</x-layouts.auth>
