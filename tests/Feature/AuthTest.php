<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_requires_password_of_at_least_8_characters(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => 'secret123',
            'role' => 'viewer',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'existing@example.com',
            'password' => 'short7',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    public function test_login_accepts_only_an_email_that_exists(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_succeeds_for_existing_email_with_valid_password(): void
    {
        $user = User::create([
            'name' => 'Valid User',
            'email' => 'valid@example.com',
            'password' => 'password123',
            'role' => 'viewer',
        ]);

        $response = $this->post('/login', [
            'email' => 'valid@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_requires_password_of_at_least_8_characters(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@gmail.com',
            'password' => 'abc1234',
            'password_confirmation' => 'abc1234',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => 'newuser@gmail.com']);
    }

    public function test_register_rejects_nonexistent_email_domain(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'user@thisdomaindefinitelydoesnotexist12345.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', [
            'email' => 'user@thisdomaindefinitelydoesnotexist12345.com',
        ]);
    }

    public function test_register_validates_username_length(): void
    {
        $shortResponse = $this->from('/register')->post('/register', [
            'name' => 'ab',
            'email' => 'short@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);
        $shortResponse->assertRedirect('/register');
        $shortResponse->assertSessionHasErrors(['name']);

        $longResponse = $this->from('/register')->post('/register', [
            'name' => str_repeat('a', 21),
            'email' => 'long@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);
        $longResponse->assertRedirect('/register');
        $longResponse->assertSessionHasErrors(['name']);
    }

    public function test_register_requires_strong_password(): void
    {
        foreach (['password123!', 'PASSWORD123!', 'Password!!', 'Password123'] as $weakPassword) {
            $response = $this->from('/register')->post('/register', [
                'name' => 'ValidUser',
                'email' => 'weak@gmail.com',
                'password' => $weakPassword,
                'password_confirmation' => $weakPassword,
                'terms' => '1',
            ]);

            $response->assertRedirect('/register');
            $response->assertSessionHasErrors(['password']);
        }
    }

    public function test_register_requires_email_otp_verification(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', ['email' => 'newuser@gmail.com']);
        $this->assertGuest();
    }

    public function test_register_otp_send_verify_and_register_does_not_auto_login(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $sendResponse = $this->postJson(route('register.otp.send'), [
            'email' => 'newuser@gmail.com',
        ]);

        $sendResponse->assertOk()
            ->assertJson([
                'ok' => true,
                'email' => 'newuser@gmail.com',
            ]);

        $sentOtp = null;
        \Illuminate\Support\Facades\Mail::assertSent(
            \App\Mail\RegistrationOtpMail::class,
            function (\App\Mail\RegistrationOtpMail $mail) use (&$sentOtp) {
                $sentOtp = $mail->otp;
                return $mail->hasTo('newuser@gmail.com') && strlen($mail->otp) === 6;
            }
        );

        $this->assertNotNull($sentOtp);

        // Wrong OTP fails
        $this->postJson(route('register.otp.verify'), [
            'email' => 'newuser@gmail.com',
            'otp' => $sentOtp === '000000' ? '111111' : '000000',
        ])->assertStatus(422);

        // Valid OTP succeeds
        $this->postJson(route('register.otp.verify'), [
            'email' => 'newuser@gmail.com',
            'otp' => $sentOtp,
        ])->assertOk()
            ->assertJson(['ok' => true]);

        // Completing registration creates user, does NOT auto-login, redirects to login
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('users', ['email' => 'newuser@gmail.com']);
        $this->assertGuest();
    }

    public function test_login_page_links_to_forgot_password_and_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot password');
    }

    public function test_forgot_password_sends_reset_link_and_user_can_reset_password(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $user = User::create([
            'name' => 'Reset User',
            'email' => 'reset@example.com',
            'password' => 'OldPass123!',
            'role' => 'viewer',
        ]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'reset@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        $token = null;
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user,
            \Illuminate\Auth\Notifications\ResetPassword::class,
            function ($notification) use (&$token) {
                $token = $notification->token;
                return true;
            }
        );

        $this->assertNotNull($token);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'reset@example.com']))
            ->assertOk()
            ->assertSee('Reset password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPass123!', $user->fresh()->password));
    }
}
