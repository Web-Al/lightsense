<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Reset Your LightSense Password')
                ->greeting('Hello '.$notifiable->name.',')
                ->line('We received a request to reset the password for your LightSense account.')
                ->action('Reset Password', $url)
                ->line("This password reset link will expire in {$expireMinutes} minutes.")
                ->line('If you did not request a password reset, no further action is required.')
                ->salutation('— LightSense');
        });
    }
}
