<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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

    public function showRegister()
    {
        return view('auth.register');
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

        // The very first account becomes the administrator. Everyone else starts as a viewer.
        $isFirst = User::count() === 0;

        $user = User::create([
            'name' => $data['name'],
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'], // hashed by the User model cast
            'role' => $isFirst ? 'admin' : 'viewer',
        ]);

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
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $email = Str::lower(trim($data['email']));

        try {
            // In local development when MAIL_MAILER=log, emails are written to storage/logs/laravel.log
            // rather than delivered over SMTP. Also surface a one-click reset link in the UI so local
            // testing works smoothly without losing visibility into why no email hit an inbox.
            if (app()->isLocal() && config('mail.default') === 'log') {
                $user = User::where('email', $email)->first();

                if (! $user) {
                    return back()->withInput(['email' => $email])->withErrors([
                        'email' => __(Password::INVALID_USER),
                    ]);
                }

                $token = Password::broker()->createToken($user);
                $user->sendPasswordResetNotification($token);

                $resetUrl = url(route('password.reset', [
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ], false));

                return back()
                    ->with('status', __(Password::RESET_LINK_SENT))
                    ->with('dev_reset_url', $resetUrl);
            }

            $status = Password::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            Log::error('Failed to send password reset link email.', [
                'email' => $email,
                'mailer' => config('mail.default'),
                'error' => $e->getMessage(),
            ]);

            return back()->withInput(['email' => $email])->withErrors([
                'email' => 'We could not send the reset email right now. Please check the mail server configuration and try again.',
            ]);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput(['email' => $email])->withErrors(['email' => __($status)]);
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
