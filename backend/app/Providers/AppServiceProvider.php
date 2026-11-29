<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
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
        // Keyed by email+IP (not just IP) so one attacker can't lock a victim's
        // account out for everyone else sharing that IP, while still capping
        // how many accounts a single IP can hammer per minute.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Checkout is open to guests and creates customer records, so cap how
        // many orders one IP can submit.
        RateLimiter::for('orders', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        // The reset email needs to link to the static frontend's own page,
        // not a Laravel web route — this app doesn't have any Blade views.
        $resetUrl = function ($notifiable, string $token): string {
            $frontendUrl = rtrim(config('app.frontend_url'), '/');
            $email = urlencode($notifiable->getEmailForPasswordReset());

            return "{$frontendUrl}/reset-password?token={$token}&email={$email}";
        };

        ResetPassword::createUrlUsing($resetUrl);

        ResetPassword::toMailUsing(function ($notifiable, string $token) use ($resetUrl) {
            $expiryMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Reset your Layered password')
                ->view('emails.reset-password', [
                    'user' => $notifiable,
                    'resetUrl' => $resetUrl($notifiable, $token),
                    'expiryMinutes' => $expiryMinutes,
                ]);
        });
    }
}
