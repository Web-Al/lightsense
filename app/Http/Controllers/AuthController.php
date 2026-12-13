<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationOtpMail;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.exists' => 'No account exists with this email address.',
            'password.required' => 'Please enter your password.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();
            Activity::record('system', "User {$user->name} signed in", userId: $user->id, action: 'login');

            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back.');
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    private const REGISTER_OTP_SESSION_KEY = 'register_email_otp';
    private const REGISTER_OTP_TTL_SECONDS = 600; // 10 minutes
    private const REGISTER_OTP_COOLDOWN_SECONDS = 60;
    private const REGISTER_OTP_MAX_ATTEMPTS = 5;

    public function showRegister(Request $request)
    {
        $otpState = $request->session()->get(self::REGISTER_OTP_SESSION_KEY);
        $verifiedEmail = is_array($otpState) && ! empty($otpState['verified'])
            ? (string) ($otpState['email'] ?? '')
            : null;
        $pendingEmail = is_array($otpState) && empty($otpState['verified']) && now()->timestamp < ($otpState['expires_at'] ?? 0)
            ? (string) ($otpState['email'] ?? '')
            : null;
        $cooldownRemaining = is_array($otpState)
            ? max(0, self::REGISTER_OTP_COOLDOWN_SECONDS - (now()->timestamp - (int) ($otpState['sent_at'] ?? 0)))
            : 0;

        return view('auth.register', compact('verifiedEmail', 'pendingEmail', 'cooldownRemaining'));
    }

    public function sendRegistrationOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255', 'unique:users,email'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid, existing email address.',
            'email.unique' => 'An account with this email address already exists.',
        ]);

        $email = Str::lower(trim($data['email']));
        $existing = $request->session()->get(self::REGISTER_OTP_SESSION_KEY);

        if (is_array($existing) && ($existing['email'] ?? null) === $email) {
            $elapsed = now()->timestamp - (int) ($existing['sent_at'] ?? 0);
            if ($elapsed < self::REGISTER_OTP_COOLDOWN_SECONDS) {
                $retryAfter = self::REGISTER_OTP_COOLDOWN_SECONDS - $elapsed;

                return response()->json([
                    'message' => "Please wait {$retryAfter} seconds before requesting a new code.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Mail::to($email)->send(new RegistrationOtpMail($otp, (int) (self::REGISTER_OTP_TTL_SECONDS / 60)));

        $request->session()->put(self::REGISTER_OTP_SESSION_KEY, [
            'email' => $email,
            'hash' => Hash::make($otp),
            'sent_at' => now()->timestamp,
            'expires_at' => now()->timestamp + self::REGISTER_OTP_TTL_SECONDS,
            'attempts' => 0,
            'verified' => false,
        ]);

        return response()->json([
            'ok' => true,
            'email' => $email,
            'cooldown' => self::REGISTER_OTP_COOLDOWN_SECONDS,
            'expires_in' => self::REGISTER_OTP_TTL_SECONDS,
            'message' => 'A 6-digit verification code has been sent to your email.',
        ]);
    }

    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'otp.required' => 'Please enter the 6-digit verification code.',
            'otp.digits' => 'The verification code must be 6 digits.',
        ]);

        $email = Str::lower(trim($data['email']));
        $state = $request->session()->get(self::REGISTER_OTP_SESSION_KEY);

        if (! is_array($state) || ($state['email'] ?? null) !== $email) {
            return response()->json([
                'message' => 'Please send a verification code to this email first.',
            ], 422);
        }

        if (! empty($state['verified'])) {
            return response()->json([
                'ok' => true,
                'email' => $email,
                'message' => 'Email address verified.',
            ]);
        }

        if (now()->timestamp > (int) ($state['expires_at'] ?? 0)) {
            $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);

            return response()->json([
                'message' => 'This verification code has expired. Please request a new one.',
            ], 422);
        }

        $attempts = (int) ($state['attempts'] ?? 0);
        if ($attempts >= self::REGISTER_OTP_MAX_ATTEMPTS) {
            $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);

            return response()->json([
                'message' => 'Too many invalid attempts. Please request a new code.',
            ], 429);
        }

        if (! Hash::check($data['otp'], (string) ($state['hash'] ?? ''))) {
            $state['attempts'] = $attempts + 1;
            $request->session()->put(self::REGISTER_OTP_SESSION_KEY, $state);
            $remaining = self::REGISTER_OTP_MAX_ATTEMPTS - $state['attempts'];

            return response()->json([
                'message' => $remaining > 0
                    ? "Incorrect verification code. {$remaining} attempt(s) remaining."
                    : 'Too many invalid attempts. Please request a new code.',
            ], 422);
        }

        $state['verified'] = true;
        $state['verified_at'] = now()->timestamp;
        unset($state['hash']);
        $request->session()->put(self::REGISTER_OTP_SESSION_KEY, $state);

        return response()->json([
            'ok' => true,
            'email' => $email,
            'message' => 'Email verified! You can now finish creating your account.',
        ]);
    }

    public function resetRegistrationOtp(Request $request): JsonResponse
    {
        $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);

        return response()->json(['ok' => true]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:20'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'min:8', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).+$/'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Please enter a username.',
            'name.min' => 'Username must be at least 3 characters.',
            'name.max' => 'Username must not exceed 20 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid, existing email address.',
            'email.unique' => 'An account with this email address already exists.',
            'password.required' => 'Please enter a password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.regex' => 'Password must contain at least 1 uppercase letter (A-Z), 1 lowercase letter (a-z), 1 number (0-9), and 1 special character (@$!%*?&).',
            'password.confirmed' => 'Passwords do not match.',
            'terms.accepted' => 'Please agree to the Terms of Service and Privacy Policy.',
        ]);

        $email = Str::lower(trim($data['email']));
        $otpState = $request->session()->get(self::REGISTER_OTP_SESSION_KEY);

        if (
            ! is_array($otpState)
            || empty($otpState['verified'])
            || ($otpState['email'] ?? null) !== $email
        ) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Please verify your email address with the OTP code before creating your account.']);
        }

        // The very first account becomes the administrator. Everyone else starts as a viewer.
        $isFirst = User::count() === 0;

        $user = User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => $data['password'], // hashed by the User model cast
            'role' => $isFirst ? 'admin' : 'viewer',
        ]);

        $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);
        $request->session()->regenerate();

        Activity::record('system', "New user {$user->name} registered as {$user->role_label}", userId: $user->id, action: 'register');

        $message = $isFirst
            ? 'Your administrator account has been created. Please log in to continue.'
            : 'Your account has been created. Please log in to continue.';

        return redirect()->route('login')
            ->with('status', $message)
            ->with('success', $message);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            Activity::record('system', "User {$user->name} signed out", userId: $user->id, action: 'logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have signed out.');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', 'min:8', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).+$/'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter a password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.regex' => 'Password must contain at least 1 uppercase letter (A-Z), 1 lowercase letter (a-z), 1 number (0-9), and 1 special character (@$!%*?&).',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));

                Activity::record('system', "User {$user->name} reset their password", userId: $user->id, action: 'password_reset');
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
